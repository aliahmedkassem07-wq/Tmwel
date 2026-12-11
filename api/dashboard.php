<?php
/**
 * API لوحة التحكم: إحصائيات ورسوم بيانية مخصصة حسب دور المستخدم
 */

declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$user = require_api_auth();
$pdo = get_db();
$role = $user['role'];

$whereProjects = '1=1';
$paramsProjects = [];
$whereRequests = '1=1';
$paramsRequests = [];

if ($role === 'project_owner') {
    $whereProjects = 'p.user_id = ?';
    $paramsProjects = [(int)$user['id']];
    $whereRequests = 'fr.user_id = ?';
    $paramsRequests = [(int)$user['id']];
} elseif ($role === 'analyst') {
    $whereRequests = '(fr.assigned_analyst_id = ? OR fr.assigned_analyst_id IS NULL)';
    $paramsRequests = [(int)$user['id']];
    $whereProjects = 'p.id IN (SELECT fr2.project_id FROM funding_requests fr2 WHERE fr2.assigned_analyst_id = ? OR fr2.assigned_analyst_id IS NULL)';
    $paramsProjects = [(int)$user['id']];
} elseif ($role === 'entity_rep') {
    $entityId = (int)($user['financing_entity_id'] ?? 0);
    $whereRequests = 'fr.financing_entity_id = ?';
    $paramsRequests = [$entityId];
    $whereProjects = 'p.id IN (SELECT fr2.project_id FROM funding_requests fr2 WHERE fr2.financing_entity_id = ?)';
    $paramsProjects = [$entityId];
}

// 1. إجمالي المشروعات
$stmt = $pdo->prepare("SELECT COUNT(*) FROM projects p WHERE $whereProjects");
$stmt->execute($paramsProjects);
$totalProjects = (int)$stmt->fetchColumn();

// 2. إجمالي الطلبات والمبالغ والحالات
$stmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS total_requests,
        SUM(CASE WHEN fr.status IN ('pending','under_study','analyzed') THEN 1 ELSE 0 END) AS in_review_count,
        SUM(CASE WHEN fr.status IN ('approved','conditional') THEN 1 ELSE 0 END) AS approved_count,
        SUM(CASE WHEN fr.status = 'rejected' THEN 1 ELSE 0 END) AS rejected_count,
        COALESCE(SUM(fr.requested_amount), 0) AS total_requested_amount
     FROM funding_requests fr
     WHERE $whereRequests"
);
$stmt->execute($paramsRequests);
$reqStats = $stmt->fetch() ?: [];

// 3. توزيع الطلبات حسب الحالة (للرسم البياني)
$stmt = $pdo->prepare(
    "SELECT fr.status, COUNT(*) AS cnt, COALESCE(SUM(fr.requested_amount), 0) AS sum_amount
     FROM funding_requests fr
     WHERE $whereRequests
     GROUP BY fr.status"
);
$stmt->execute($paramsRequests);
$statusBreakdown = $stmt->fetchAll();

// 4. توزيع المشروعات حسب القطاع
$stmt = $pdo->prepare(
    "SELECT p.sector, COUNT(*) AS cnt, COALESCE(SUM(p.revenues), 0) AS sum_revenues,
            COALESCE(SUM(p.costs), 0) AS sum_costs
     FROM projects p
     WHERE $whereProjects
     GROUP BY p.sector
     ORDER BY cnt DESC"
);
$stmt->execute($paramsProjects);
$sectorBreakdown = $stmt->fetchAll();

// 5. مقارنة الإيرادات والمصروفات وصافي الربح لأحدث المشروعات
$stmt = $pdo->prepare(
    "SELECT p.id, p.name, p.revenues, p.costs, p.net_profit
     FROM projects p
     WHERE $whereProjects
     ORDER BY p.id DESC
     LIMIT 6"
);
$stmt->execute($paramsProjects);
$projectsFinancials = $stmt->fetchAll();

// 6. أحدث طلبات التمويل
$stmt = $pdo->prepare(
    "SELECT fr.id, fr.request_code, fr.requested_amount, fr.repayment_months,
            fr.request_date, fr.status, p.name AS project_name,
            fe.name AS entity_name, u.full_name AS owner_name
     FROM funding_requests fr
     INNER JOIN projects p ON p.id = fr.project_id
     INNER JOIN financing_entities fe ON fe.id = fr.financing_entity_id
     INNER JOIN users u ON u.id = fr.user_id
     WHERE $whereRequests
     ORDER BY fr.id DESC
     LIMIT 6"
);
$stmt->execute($paramsRequests);
$recentRequests = $stmt->fetchAll();

// 7. إجماليات إضافية للنظام (خاصة بالمدير أو المحلل)
$extra = [];
if ($role === 'admin') {
    $extra['total_users'] = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $extra['total_entities'] = (int)$pdo->query("SELECT COUNT(*) FROM financing_entities WHERE status = 'active'")->fetchColumn();
}

json_response([
    'success' => true,
    'kpis' => [
        'total_projects'         => $totalProjects,
        'total_requests'         => (int)($reqStats['total_requests'] ?? 0),
        'in_review_count'        => (int)($reqStats['in_review_count'] ?? 0),
        'approved_count'         => (int)($reqStats['approved_count'] ?? 0),
        'rejected_count'         => (int)($reqStats['rejected_count'] ?? 0),
        'total_requested_amount' => (float)($reqStats['total_requested_amount'] ?? 0),
        'extra'                  => $extra,
    ],
    'charts' => [
        'status_breakdown'    => $statusBreakdown,
        'sector_breakdown'    => $sectorBreakdown,
        'projects_financials' => $projectsFinancials,
    ],
    'recent_requests' => $recentRequests,
]);
