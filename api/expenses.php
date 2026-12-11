<?php
/**
 * API إدارة مصروفات المشروعات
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
        $where .= ' AND e.project_id = ?';
        $params[] = (int)$_GET['project_id'];
    }

    $stmt = $pdo->prepare(
        "SELECT e.*, p.name AS project_name, p.user_id AS project_owner_id, u.full_name AS recorded_by_name
         FROM expenses e
         INNER JOIN projects p ON p.id = e.project_id
         INNER JOIN users u ON u.id = e.recorded_by
         WHERE $where
         ORDER BY e.expense_date DESC, e.id DESC"
    );
    $stmt->execute($params);
    $expenses = $stmt->fetchAll();

    // قائمة المشروعات المتاحة حسب الدور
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
        'expenses' => $expenses,
        'projects' => $projStmt->fetchAll(),
    ]);
}

if (!in_array($role, ['admin', 'project_owner'], true)) {
    json_response(['success' => false, 'message' => 'التعديل على المصروفات متاح لصاحب المشروع أو مدير النظام فقط.'], 403);
}

$input = get_json_input();

if ($method === 'POST') {
    $projectId = (int)($input['project_id'] ?? 0);
    $expenseType = clean_string($input['expense_type'] ?? '', 120);
    $amount = parse_decimal($input['amount'] ?? 0);
    $expenseDate = validate_date($input['expense_date'] ?? null);
    $description = clean_string($input['description'] ?? '', 1000);

    if ($projectId <= 0 || $expenseType === '' || $amount <= 0 || !$expenseDate) {
        json_response(['success' => false, 'message' => 'يرجى تحديد المشروع ونوع المصروف وقيمة موجبة وتاريخ صحيح.'], 422);
    }

    if ($role === 'project_owner' && !can_access_project($pdo, $projectId, $user)) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بتسجيل مصروف لمشروع لا تملكه.'], 403);
    }

    $stmt = $pdo->prepare(
        'INSERT INTO expenses (project_id, recorded_by, expense_type, amount, expense_date, description)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$projectId, (int)$user['id'], $expenseType, $amount, $expenseDate, $description ?: null]);
    $newId = (int)$pdo->lastInsertId();

    log_activity($pdo, (int)$user['id'], 'تسجيل_مصروف', 'expenses', $newId, "مصروف {$expenseType} بقيمة {$amount} للمشروع #{$projectId}");
    json_response(['success' => true, 'message' => 'تم تسجيل المصروف بنجاح.', 'id' => $newId], 201);
}

if ($method === 'PUT') {
    $id = (int)($input['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT e.*, p.user_id AS owner_id FROM expenses e INNER JOIN projects p ON p.id = e.project_id WHERE e.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        json_response(['success' => false, 'message' => 'سجل المصروف غير موجود.'], 404);
    }
    if ($role === 'project_owner' && (int)$existing['owner_id'] !== (int)$user['id']) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بتعديل هذا المصروف.'], 403);
    }

    $projectId = (int)($input['project_id'] ?? $existing['project_id']);
    $expenseType = clean_string($input['expense_type'] ?? '', 120);
    $amount = parse_decimal($input['amount'] ?? 0);
    $expenseDate = validate_date($input['expense_date'] ?? null);
    $description = clean_string($input['description'] ?? '', 1000);

    if ($projectId <= 0 || $expenseType === '' || $amount <= 0 || !$expenseDate) {
        json_response(['success' => false, 'message' => 'يرجى التحقق من جميع بيانات المصروف.'], 422);
    }
    if ($role === 'project_owner' && !can_access_project($pdo, $projectId, $user)) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بربط المصروف بمشروع لا تملكه.'], 403);
    }

    $upd = $pdo->prepare('UPDATE expenses SET project_id=?, expense_type=?, amount=?, expense_date=?, description=? WHERE id=?');
    $upd->execute([$projectId, $expenseType, $amount, $expenseDate, $description ?: null, $id]);

    log_activity($pdo, (int)$user['id'], 'تعديل_مصروف', 'expenses', $id, "تعديل مصروف #{$id}");
    json_response(['success' => true, 'message' => 'تم تحديث المصروف بنجاح.']);
}

if ($method === 'DELETE') {
    $id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
    $stmt = $pdo->prepare('SELECT e.*, p.user_id AS owner_id FROM expenses e INNER JOIN projects p ON p.id = e.project_id WHERE e.id = ? LIMIT 1');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        json_response(['success' => false, 'message' => 'سجل المصروف غير موجود.'], 404);
    }
    if ($role === 'project_owner' && (int)$existing['owner_id'] !== (int)$user['id']) {
        json_response(['success' => false, 'message' => 'غير مصرح لك بحذف هذا المصروف.'], 403);
    }

    $del = $pdo->prepare('DELETE FROM expenses WHERE id = ?');
    $del->execute([$id]);
    log_activity($pdo, (int)$user['id'], 'حذف_مصروف', 'expenses', $id, "حذف مصروف #{$id}");
    json_response(['success' => true, 'message' => 'تم حذف المصروف بنجاح.']);
}

json_response(['success' => false, 'message' => 'طريقة الطلب غير مدعومة.'], 405);
