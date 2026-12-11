<?php
/**
 * API الإشعارات الداخلية للمستخدم
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
require_api_csrf();

$user = require_api_auth();
$pdo = get_db();

if ($method === 'GET') {
    $stmt = $pdo->prepare(
        'SELECT id, title, message, link, is_read, created_at
         FROM notifications
         WHERE user_id = ?
         ORDER BY id DESC
         LIMIT 20'
    );
    $stmt->execute([(int)$user['id']]);
    $items = $stmt->fetchAll();

    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $countStmt->execute([(int)$user['id']]);
    $unreadCount = (int)$countStmt->fetchColumn();

    json_response([
        'success'       => true,
        'notifications' => $items,
        'unread_count'  => $unreadCount,
    ]);
}

if ($method === 'PUT') {
    $input = get_json_input();
    if (!empty($input['mark_all'])) {
        $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([(int)$user['id']]);
        json_response(['success' => true, 'message' => 'تم تحديد جميع الإشعارات كمقروءة.']);
    }
    $id = (int)($input['id'] ?? 0);
    $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([$id, (int)$user['id']]);
    json_response(['success' => true, 'message' => 'تم تحديث حالة الإشعار.']);
}

json_response(['success' => false, 'message' => 'طريقة الطلب غير مدعومة.'], 405);
