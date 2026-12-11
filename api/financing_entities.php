<?php
/**
 * API إدارة جهات التمويل
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
require_api_csrf();

$user = require_api_auth();
$pdo = get_db();
$role = $user['role'];

if ($method === 'GET') {
    $where = ($role === 'admin') ? '1=1' : "fe.status = 'active'";
    $stmt = $pdo->query(
        "SELECT fe.*,
                (SELECT COUNT(*) FROM funding_requests fr WHERE fr.financing_entity_id = fe.id) AS requests_count
         FROM financing_entities fe
         WHERE $where
         ORDER BY fe.id DESC"
    );
    json_response([
        'success'  => true,
        'entities' => $stmt->fetchAll(),
    ]);
}

if ($role !== 'admin') {
    json_response(['success' => false, 'message' => 'إدارة جهات التمويل مقتصرة على مدير النظام فقط.'], 403);
}

$input = get_json_input();

if ($method === 'POST' || $method === 'PUT') {
    $id = (int)($input['id'] ?? 0);
    $name = clean_string($input['name'] ?? '', 180);
    $entityType = clean_string($input['entity_type'] ?? 'مؤسسة تمويل', 100);
    $contactPerson = clean_string($input['contact_person'] ?? '', 150);
    $email = mb_strtolower(clean_string($input['email'] ?? '', 180), 'UTF-8');
    $phone = clean_string($input['phone'] ?? '', 40);
    $address = clean_string($input['address'] ?? '', 255);
    $financingTypes = clean_string($input['financing_types'] ?? '', 255);
    $minAmount = parse_decimal($input['min_amount'] ?? 0);
    $maxAmount = parse_decimal($input['max_amount'] ?? 0);
    $annualRate = parse_decimal($input['annual_rate_percent'] ?? DEFAULT_ANNUAL_RATE_PERCENT);
    $maxTerm = max(1, (int)($input['max_term_months'] ?? 36));
    $conditions = clean_string($input['conditions'] ?? '', 2000);
    $status = ($input['status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';

    if ($name === '' || $contactPerson === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || $financingTypes === '') {
        json_response(['success' => false, 'message' => 'يرجى استيفاء اسم الجهة وبيانات التواصل وأنواع التمويل.'], 422);
    }
    if ($minAmount < 0 || $maxAmount < $minAmount) {
        json_response(['success' => false, 'message' => 'يجب أن يكون الحد الأقصى للتمويل أكبر من أو يساوي الحد الأدنى.'], 422);
    }

    if ($method === 'POST') {
        $stmt = $pdo->prepare(
            'INSERT INTO financing_entities (name, entity_type, contact_person, email, phone, address, financing_types, min_amount, max_amount, annual_rate_percent, max_term_months, conditions, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$name, $entityType, $contactPerson, $email, $phone, $address ?: null, $financingTypes, $minAmount, $maxAmount, $annualRate, $maxTerm, $conditions ?: null, $status]);
        $newId = (int)$pdo->lastInsertId();
        log_activity($pdo, (int)$user['id'], 'إضافة_جهة_تمويل', 'financing_entities', $newId, "إضافة جهة التمويل: {$name}");
        json_response(['success' => true, 'message' => 'تمت إضافة جهة التمويل بنجاح.', 'id' => $newId], 201);
    }

    $upd = $pdo->prepare(
        'UPDATE financing_entities
         SET name=?, entity_type=?, contact_person=?, email=?, phone=?, address=?, financing_types=?, min_amount=?, max_amount=?, annual_rate_percent=?, max_term_months=?, conditions=?, status=?
         WHERE id=?'
    );
    $upd->execute([$name, $entityType, $contactPerson, $email, $phone, $address ?: null, $financingTypes, $minAmount, $maxAmount, $annualRate, $maxTerm, $conditions ?: null, $status, $id]);
    log_activity($pdo, (int)$user['id'], 'تعديل_جهة_تمويل', 'financing_entities', $id, "تحديث بيانات جهة التمويل: {$name}");
    json_response(['success' => true, 'message' => 'تم تحديث بيانات جهة التمويل بنجاح.']);
}

if ($method === 'DELETE') {
    $id = (int)($input['id'] ?? ($_GET['id'] ?? 0));
    if ($id <= 0) {
        json_response(['success' => false, 'message' => 'معرف الجهة غير صالح.'], 422);
    }
    try {
        $stmt = $pdo->prepare('DELETE FROM financing_entities WHERE id = ?');
        $stmt->execute([$id]);
        if ($stmt->rowCount() === 0) {
            json_response(['success' => false, 'message' => 'جهة التمويل غير موجودة.'], 404);
        }
        log_activity($pdo, (int)$user['id'], 'حذف_جهة_تمويل', 'financing_entities', $id, "حذف جهة التمويل #{$id}");
        json_response(['success' => true, 'message' => 'تم حذف جهة التمويل بنجاح.']);
    } catch (PDOException $e) {
        json_response(['success' => false, 'message' => 'لا يمكن حذف جهة تمويل مرتبطة بطلبات أو قرارات تمويل؛ يمكنك تعطيل حالتها بدلًا من ذلك.'], 409);
    }
}

json_response(['success' => false, 'message' => 'طريقة الطلب غير مدعومة.'], 405);
