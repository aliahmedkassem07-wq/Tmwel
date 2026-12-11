<?php
/**
 * API سجل النشاطات والتدقيق (لمدير النظام فقط)
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

require_api_auth(['admin']);
$pdo = get_db();

$stmt = $pdo->query(
    "SELECT al.*, COALESCE(u.full_name, 'النظام') AS user_name, u.role AS user_role
     FROM activity_logs al
     LEFT JOIN users u ON u.id = al.user_id
     ORDER BY al.id DESC
     LIMIT 100"
);

json_response([
    'success' => true,
    'logs'    => $stmt->fetchAll(),
]);
