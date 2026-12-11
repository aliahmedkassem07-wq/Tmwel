<?php
/**
 * API إدارة إيرادات المشروعات التفصيلية
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
require_api_csrf();

$user = require_api_auth(['admin', 'project_owner', 'analyst']);
$pdo = get_db();
$role = $user['role'];

if ($method === 'GET') {
    $where = '1=1';
    $params = [];

    if ($role === 'project_owner') {
        $where = 'p.user_id = ?';
        $params[] = (int)$user['id'];
    } elseif ($role === 'analyst') {
        $where = 'p.id IN (SELECT fr.project_id FROM funding_requests fr WHERE fr.assigned_analyst_id = ? OR fr.assigned_analyst_id IS NULL)';
        $params[] = (int)$user['id'];
    }

    if (!empty($_GET['project_id'])) {
        $where .= ' AND r.project_id = ?';
        $params[] = (int)$_GET['project_id'];
    }

    $stmt = $pdo->prepare(
        "SELECT r.*, p.name AS project_name, p.user_id AS project_owner_id, u.full_name AS recorded_by_name
         FROM revenues r
         INNER JOIN projects p ON p.id = r.project_id
         INNER JOIN users u ON u.id = r.recorded_by
         WHERE $where
         ORDER BY r.revenue_date DESC, r.id DESC"
    );
    $stmt->execute($params);
    $revenues = $stmt->fetchAll();

    $projWhere = '1=1';
    $projParams = [];
    if ($role === 'project_owner') {
        $projWhere = 'user_id = ?';
        $projParams[] = (int)$user['id'];
    } elseif ($role === 'analyst') {
        $projWhere = 'id IN (SELECT fr.project_id FROM funding_requests fr WHERE fr.assigned_analyst_id = ? OR fr.assigned_analyst_id IS NULL)';
        $projParams[] = (int)$user['id'];
    }
    $projStmt = $pdo->prepare("SELECT id, name FROM projects WHERE $projWhere ORDER BY name ASC");
    $projStmt->execute($projParams);

    json_response([
        'success'  => true,
        'revenues' => $revenues,
        'projects' => $projStmt->fetchAll(),
    ]);
}

if (!in_array($role, ['admin', 'project_owner'], true)) {
    json_response(['success' => false, 'message' => 'تسجيل وتعديل الإيرادات متاح لصاحب المشروع أو مدير النظام فقط.'], 403);
}

$input = get_json_input();

if ($method === 'POST') {
    $projectId = (int)($input['project_id'] ?? 0);
    $source = clean_string($input['revenue_source'] ?? '', 140);
    $amount = parse_decimal($input['amount'] ?? 0);
    $revDate = validate_date($input['revenue_date'] ?? null);
    $description = clean_string($input['description'] ?? '', 1000);

    if ($projectId <= 0 || $source === '' || $amount <= 0 || !$revDate) {
        json_response(['success' => false, 'message' => 'يرجى تحديد المشروع ومصدر الإيراد وقيمة موجبة وتاريخ صحيح.'], 422);
    }

    if ($role === 'project_owner' && !can_access_project($pdo, $projectId, $user)) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بتسجيل إيراد لمشروع لا تملكه.'], 403);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO revenues (project_id, recorded_by, revenue_source, amount, revenue_date, description)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$projectId, (int)$user['id'], $source, $amount, $revDate, $description ?: null]);
    $newId = (int)$pdo->lastInsertId();

    log_activity($pdo, (int)$user['id'], 'تسجيل_إيراد', 'revenues', $newId, "إيراد {$source} بقيمة {$amount} للمشروع #{$projectId}");
    json_response(['success' => true, 'message' => 'تم تسجيل الإيراد بنجاح.', 'id' => $newId], 201);
}

if ($method === 'PUT') {
    $id = (int)($input['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT r.*, p.user_id AS owner_id FROM revenues r INNER JOIN projects p ON p.id = r.project_id WHERE r.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        json_response(['success' => false, 'message' => 'سجل الإيراد غير موجود.'], 404);
    }
    if ($role === 'project_owner' && (int)$existing['owner_id'] !== (int)$user['id']) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بتعديل هذا الإيراد.'], 403);
    }

    $projectId = (int)($input['project_id'] ?? $existing['project_id']);
    $source = clean_string($input['revenue_source'] ?? '', 140);
    $amount = parse_decimal($input['amount'] ?? 0);
    $revDate = validate_date($input['revenue_date'] ?? null);
    $description = clean_string($input['description'] ?? '', 1000);

    if ($projectId <= 0 || $source === '' || $amount <= 0 || !$revDate) {
        json_response(['success' => false, 'message' => 'يرجى التحقق من جميع بيانات الإيراد.'], 422);
    }
    if ($role === 'project_owner' && !can_access_project($pdo, $projectId, $user)) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بربط الإيراد بمشروع لا تملكه.'], 403);
    }

    $upd = $pdo->prepare('UPDATE revenues SET project_id=?, revenue_source=?, amount=?, revenue_date=?, description=? WHERE id=?');
    $upd->execute([$projectId, $source, $amount, $revDate, $description ?: null, $id]);

    log_activity($pdo, (int)$user['id'], 'تعديل_إيراد', 'revenues', $id, "تعديل إيراد #{$id}");
    json_response(['success' => true, 'message' => 'تم تحديث الإيراد بنجاح.']);
}

if ($method === 'DELETE') {
    $id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
    $stmt = $pdo->prepare('SELECT r.*, p.user_id AS owner_id FROM revenues r INNER JOIN projects p ON p.id = r.project_id WHERE r.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        json_response(['success' => false, 'message' => 'سجل الإيراد غير موجود.'], 404);
    }
    if ($role === 'project_owner' && (int)$existing['owner_id'] !== (int)$user['id']) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بحذف هذا الإيراد.'], 403);
    }

    $pdo->prepare('DELETE FROM revenues WHERE id = ?')->execute([$id]);
    log_activity($pdo, (int)$user['id'], 'حذف_إيراد', 'revenues', $id, "حذف إيراد #{$id}");
    json_response(['success' => true, 'message' => 'تم حذف الإيراد بنجاح.']);
}

json_response(['success' => false, 'message' => 'طريقة الطلب غير مدعومة.'], 405);
