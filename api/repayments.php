<?php
/**
 * API متابعة سداد الأقساط الفعلية والتحصيل بعد اعتماد التمويل
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
require_api_csrf();

$user = require_api_auth();
$pdo = get_db();
$role = $user['role'];

if ($method === 'GET') {
    $where = '1=1';
    $params = [];

    if ($role === 'project_owner') {
        $where = 'fr.user_id = ?';
        $params[] = (int)$user['id'];
    } elseif ($role === 'analyst') {
        $where = '(fr.assigned_analyst_id = ? OR fr.assigned_analyst_id IS NULL)';
        $params[] = (int)$user['id'];
    } elseif ($role === 'entity_rep') {
        $where = 'fr.financing_entity_id = ?';
        $params[] = (int)($user['financing_entity_id'] ?? 0);
    }

    if (!empty($_GET['request_id'])) {
        $where .= ' AND lr.funding_request_id = ?';
        $params[] = (int)$_GET['request_id'];
    }

    $stmt = $pdo->prepare(
        "SELECT lr.*, fr.request_code, p.name AS project_name, fe.name AS entity_name,
                u_owner.full_name AS owner_name, COALESCE(u_rec.full_name, '—') AS recorded_by_name
         FROM loan_repayments lr
         INNER JOIN funding_requests fr ON fr.id = lr.funding_request_id
         INNER JOIN projects p ON p.id = fr.project_id
         INNER JOIN financing_entities fe ON fe.id = fr.financing_entity_id
         INNER JOIN users u_owner ON u_owner.id = fr.user_id
         LEFT JOIN users u_rec ON u_rec.id = lr.recorded_by
         WHERE $where
         ORDER BY lr.funding_request_id DESC, lr.installment_number ASC"
    );
    $stmt->execute($params);
    $repayments = $stmt->fetchAll();

    // العقود المعتمدة المتاحة
    $reqWhere = "fr.status IN ('approved', 'conditional')";
    $reqParams = [];
    if ($role === 'project_owner') {
        $reqWhere .= ' AND fr.user_id = ?';
        $reqParams[] = (int)$user['id'];
    } elseif ($role === 'analyst') {
        $reqWhere .= ' AND (fr.assigned_analyst_id = ? OR fr.assigned_analyst_id IS NULL)';
        $reqParams[] = (int)$user['id'];
    } elseif ($role === 'entity_rep') {
        $reqWhere .= ' AND fr.financing_entity_id = ?';
        $reqParams[] = (int)($user['financing_entity_id'] ?? 0);
    }

    $rStmt = $pdo->prepare(
        "SELECT fr.id, fr.request_code, p.name AS project_name, fe.name AS entity_name,
                fd.approved_amount, fd.approved_months, fd.annual_rate_percent, fd.decision_date
         FROM funding_requests fr
         INNER JOIN projects p ON p.id = fr.project_id
         INNER JOIN financing_entities fe ON fe.id = fr.financing_entity_id
         INNER JOIN financing_decisions fd ON fd.funding_request_id = fr.id
         WHERE $reqWhere
         ORDER BY fr.id DESC"
    );
    $rStmt->execute($reqParams);

    json_response([
        'success'           => true,
        'repayments'        => $repayments,
        'approved_requests' => $rStmt->fetchAll(),
    ]);
}

if (!in_array($role, ['admin', 'entity_rep'], true)) {
    json_response(['success' => false, 'message' => 'تسجيل وتوليد الأقساط الفعلية مقتصر على ممثل جهة التمويل أو مدير النظام فقط.'], 403);
}

$input = get_json_input();

if ($method === 'POST' && ($input['action'] ?? '') === 'generate') {
    $reqId = (int)($input['funding_request_id'] ?? 0);
    $req = fetch_authorized_request($pdo, $reqId, $user);
    if (!$req) {
        json_response(['success' => false, 'message' => 'طلب التمويل غير موجود أو غير تابع لجهتك.'], 404);
    }
    if ($role === 'entity_rep' && (int)$req['financing_entity_id'] !== (int)($user['financing_entity_id'] ?? 0)) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بتوليد أقساط لجهة تمويل أخرى.'], 403);
    }

    $decStmt = $pdo->prepare("SELECT * FROM financing_decisions WHERE funding_request_id = ? AND decision IN ('approved', 'conditional') LIMIT 1");
    $decStmt->execute([$reqId]);
    $dec = $decStmt->fetch();
    if (!$dec) {
        json_response(['success' => false, 'message' => 'يجب إصدار قرار موافقة على التمويل أولًا قبل توليد جدول السداد.'], 422);
    }

    $schedule = calculate_amortization_schedule(
        (float)$dec['approved_amount'],
        (float)$dec['annual_rate_percent'],
        (int)$dec['approved_months']
    );
    $baseDate = new DateTime($dec['decision_date'] ?: date('Y-m-d'));
    $ins = $pdo->prepare(
        "INSERT IGNORE INTO loan_repayments
         (funding_request_id, installment_number, due_date, due_amount, paid_amount, status, recorded_by)
         VALUES (?, ?, ?, ?, 0.00, 'pending', ?)"
    );
    $added = 0;
    foreach ($schedule as $row) {
        $due = (clone $baseDate)->modify('+' . (int)$row['month'] . ' month')->format('Y-m-d');
        $ins->execute([$reqId, (int)$row['month'], $due, $row['installment'], (int)$user['id']]);
        if ($ins->rowCount() > 0) {
            $added++;
        }
    }

    log_activity($pdo, (int)$user['id'], 'توليد_جدول_سداد', 'loan_repayments', $reqId, "توليد {$added} قسطًا للطلب {$req['request_code']}");
    create_notification($pdo, (int)$req['user_id'], "جدول الأقساط الفعلي للطلب {$req['request_code']}", "تم اعتماد وتجهيز جدول مواعيد سداد الأقساط لتمويلك.", 'repayments.php');
    json_response(['success' => true, 'message' => "تم توليد/استكمال جدول الأقساط بنجاح ({$added} قسط جديد)."]);
}

if ($method === 'PUT') {
    $id = (int)($input['id'] ?? 0);
    $stmt = $pdo->prepare(
        'SELECT lr.*, fr.request_code, fr.user_id AS owner_id, fr.financing_entity_id
         FROM loan_repayments lr
         INNER JOIN funding_requests fr ON fr.id = lr.funding_request_id
         WHERE lr.id = ? LIMIT 1'
    );
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        json_response(['success' => false, 'message' => 'سجل القسط غير موجود.'], 404);
    }
    if ($role === 'entity_rep' && (int)$existing['financing_entity_id'] !== (int)($user['financing_entity_id'] ?? 0)) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بتعديل قسط لجهة تمويل أخرى.'], 403);
    }

    $paidAmount = parse_decimal($input['paid_amount'] ?? 0);
    $paidDate = validate_date($input['paid_date'] ?? null);
    $paymentMethod = clean_string($input['payment_method'] ?? '', 80);
    $referenceNo = clean_string($input['reference_no'] ?? '', 80);
    $status = clean_string($input['status'] ?? 'pending', 20);
    $notes = clean_string($input['notes'] ?? '', 1000);

    if ($paidAmount < 0 || !in_array($status, array_keys(get_repayment_statuses()), true)) {
        json_response(['success' => false, 'message' => 'يرجى التحقق من المبلغ المدفوع وحالة القسط.'], 422);
    }
    if ($paidAmount >= (float)$existing['due_amount'] && $status === 'pending') {
        $status = 'paid';
    }

    $upd = $pdo->prepare(
        'UPDATE loan_repayments
         SET paid_amount=?, paid_date=?, payment_method=?, reference_no=?, status=?, notes=?, recorded_by=?
         WHERE id=?'
    );
    $upd->execute([$paidAmount, $paidDate, $paymentMethod ?: null, $referenceNo ?: null, $status, $notes ?: null, (int)$user['id'], $id]);

    log_activity($pdo, (int)$user['id'], 'تسجيل_سداد_قسط', 'loan_repayments', $id, "تحديث القسط #{$existing['installment_number']} للطلب {$existing['request_code']} ({$status})");
    create_notification($pdo, (int)$existing['owner_id'], "تحديث حالة القسط #{$existing['installment_number']} ({$existing['request_code']})", "الحالة الحالية: " . (get_repayment_statuses()[$status] ?? $status), 'repayments.php');
    json_response(['success' => true, 'message' => 'تم تسجيل بيانات السداد وتحديث القسط بنجاح.']);
}

json_response(['success' => false, 'message' => 'طريقة الطلب غير مدعومة.'], 405);
