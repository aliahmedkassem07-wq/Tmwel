<?php
/**
 * API المراسلات والتعليقات داخل طلب التمويل
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
require_api_csrf();

$user = require_api_auth();
$pdo = get_db();
$role = $user['role'];

if ($method === 'GET') {
    $requestId = (int)($_GET['request_id'] ?? 0);
    if ($requestId <= 0 || !fetch_authorized_request($pdo, $requestId, $user)) {
        json_response(['success' => false, 'message' => 'طلب التمويل غير موجود أو غير مصرح لك بعرض مراسلاته.'], 403);
    }

    $extraFilter = ($role === 'project_owner') ? ' AND rc.is_internal = 0' : '';
    $stmt = $pdo->prepare(
        "SELECT rc.id, rc.funding_request_id, rc.user_id, rc.message, rc.is_internal, rc.created_at,
                u.full_name AS author_name, u.role AS author_role
         FROM request_comments rc
         INNER JOIN users u ON u.id = rc.user_id
         WHERE rc.funding_request_id = ? $extraFilter
         ORDER BY rc.id ASC"
    );
    $stmt->execute([$requestId]);

    json_response([
        'success'  => true,
        'comments' => $stmt->fetchAll(),
    ]);
}

if ($method === 'POST') {
    $input = get_json_input();
    $requestId = (int)($input['funding_request_id'] ?? 0);
    $req = fetch_authorized_request($pdo, $requestId, $user);
    if (!$req) {
        json_response(['success' => false, 'message' => 'طلب التمويل غير موجود أو غير مصرح لك بالمراسلة عليه.'], 403);
    }

    $message = clean_string($input['message'] ?? '', 2500);
    if ($message === '') {
        json_response(['success' => false, 'message' => 'يرجى كتابة نص الرسالة أو الاستفسار.'], 422);
    }

    $isInternal = ($role !== 'project_owner' && !empty($input['is_internal'])) ? 1 : 0;

    $ins = $pdo->prepare(
        'INSERT INTO request_comments (funding_request_id, user_id, message, is_internal) VALUES (?, ?, ?, ?)'
    );
    $ins->execute([$requestId, (int)$user['id'], $message, $isInternal]);
    $commentId = (int)$pdo->lastInsertId();

    log_activity($pdo, (int)$user['id'], 'إضافة_تعليق_طلب', 'request_comments', $commentId, "رسالة على الطلب {$req['request_code']}");

    if ($role === 'project_owner') {
        if (!empty($req['assigned_analyst_id'])) {
            create_notification($pdo, (int)$req['assigned_analyst_id'], "رد جديد من صاحب المشروع ({$req['request_code']})", mb_substr($message, 0, 120, 'UTF-8'), 'requests.php');
        }
        notify_role($pdo, 'entity_rep', "رسالة جديدة على الطلب {$req['request_code']}", mb_substr($message, 0, 120, 'UTF-8'), 'requests.php', (int)$req['financing_entity_id']);
    } elseif ($isInternal === 0) {
        create_notification($pdo, (int)$req['user_id'], "رسالة جديدة بخصوص طلبك {$req['request_code']}", mb_substr($message, 0, 120, 'UTF-8'), 'requests.php');
    } else {
        notify_role($pdo, 'entity_rep', "ملاحظة داخلية على الطلب {$req['request_code']}", mb_substr($message, 0, 120, 'UTF-8'), 'requests.php', (int)$req['financing_entity_id']);
    }

    json_response(['success' => true, 'message' => 'تم إرسال الرسالة بنجاح.', 'id' => $commentId], 201);
}

json_response(['success' => false, 'message' => 'طريقة الطلب غير مدعومة.'], 405);
