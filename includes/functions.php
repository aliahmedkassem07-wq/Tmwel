<?php
/**
 * دوال مساعدة عامة: التحقق من المدخلات، التنسيق، الحسابات المالية، وتسجيل النشاطات
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function json_response(array $data, int $statusCode = 200): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function get_json_input(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return $_POST;
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : $_POST;
}

function clean_string(?string $value, int $maxLength = 5000): string
{
    $cleaned = trim((string)$value);
    if (mb_strlen($cleaned, 'UTF-8') > $maxLength) {
        $cleaned = mb_substr($cleaned, 0, $maxLength, 'UTF-8');
    }
    return $cleaned;
}

function parse_decimal($value, float $default = 0.0): float
{
    if ($value === null || $value === '') {
        return $default;
    }
    $normalized = str_replace([',', ' '], '', (string)$value);
    return is_numeric($normalized) ? round((float)$normalized, 2) : $default;
}

function validate_date(?string $date): ?string
{
    $date = trim((string)$date);
    if ($date === '') {
        return null;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    if ($dt && $dt->format('Y-m-d') === $date) {
        return $date;
    }
    return null;
}

function format_money(float $amount): string
{
    return number_format($amount, 2, '.', ',') . ' ' . APP_CURRENCY;
}

/**
 * إخفاء جزئي للبيانات الحساسة (IBAN / الحساب البنكي / الرقم القومي)
 */
function mask_sensitive_value(?string $value, int $visibleTail = 4): string
{
    $clean = trim((string)$value);
    if ($clean === '') {
        return '—';
    }
    $len = mb_strlen($clean, 'UTF-8');
    if ($len <= $visibleTail) {
        return str_repeat('•', $len);
    }
    $prefix = $len > 10 ? mb_substr($clean, 0, 4, 'UTF-8') : '';
    $tail = mb_substr($clean, -$visibleTail, null, 'UTF-8');
    $maskedLen = max(4, $len - mb_strlen($prefix, 'UTF-8') - $visibleTail);
    return $prefix . str_repeat('•', $maskedLen) . $tail;
}

function generate_request_code(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM funding_requests WHERE YEAR(created_at) = ?');
    $stmt->execute([$year]);
    $seq = (int)$stmt->fetchColumn() + 1;

    do {
        $code = sprintf('FR-%s-%04d', $year, $seq);
        $check = $pdo->prepare('SELECT id FROM funding_requests WHERE request_code = ?');
        $check->execute([$code]);
        $exists = $check->fetchColumn();
        $seq++;
    } while ($exists);

    return $code;
}

/**
 * حساب المؤشرات المالية التقديرية لطلب التمويل بناءً على معادلات موثقة وواضحة
 *
 * الافتراضات:
 * 1. القسط الشهري المتوقع يحسب بصيغة الاستهلاك الثابت (PMT) على أساس معدل العائد السنوي المحدد (أو الافتراضي 12%).
 * 2. نسبة الالتزامات = ((القسط الشهري المتوقع + الالتزامات الشهرية القائمة) / إجمالي الإيرادات الشهرية) * 100.
 * 3. درجة القدرة على السداد (0-100) وتقدير المخاطر هما مؤشران استرشاديان للمحلل وليسا قرارًا نهائيًا.
 */
function calculate_financial_metrics(
    float $totalRevenues,
    float $totalExpenses,
    float $requestedAmount,
    int $repaymentMonths,
    float $annualRatePercent,
    float $existingObligations = 0.0
): array {
    $netProfit = round($totalRevenues - $totalExpenses, 2);
    $profitMargin = $totalRevenues > 0
        ? round(($netProfit / $totalRevenues) * 100, 2)
        : 0.0;

    $months = max(1, $repaymentMonths);
    if ($annualRatePercent > 0) {
        $monthlyRate = $annualRatePercent / 1200.0;
        $factor = pow(1 + $monthlyRate, $months);
        $expectedInstallment = $factor > 1
            ? round($requestedAmount * (($monthlyRate * $factor) / ($factor - 1)), 2)
            : round($requestedAmount / $months, 2);
    } else {
        $expectedInstallment = round($requestedAmount / $months, 2);
    }

    $totalMonthlyDebt = $expectedInstallment + max(0.0, $existingObligations);
    $debtToIncomeRatio = $totalRevenues > 0
        ? round(($totalMonthlyDebt / $totalRevenues) * 100, 2)
        : 100.0;

    // نسبة تغطية صافي الربح للقسط المتوقع
    $installmentCoverage = $expectedInstallment > 0
        ? ($netProfit / $expectedInstallment)
        : 0.0;

    // تقييم استرشادي من 100 نقطة
    $score = 50;
    if ($netProfit <= 0) {
        $score -= 30;
    } elseif ($profitMargin >= 25) {
        $score += 20;
    } elseif ($profitMargin >= 12) {
        $score += 10;
    }

    if ($installmentCoverage >= 2.5) {
        $score += 25;
    } elseif ($installmentCoverage >= 1.5) {
        $score += 15;
    } elseif ($installmentCoverage >= 1.0) {
        $score += 5;
    } else {
        $score -= 20;
    }

    if ($debtToIncomeRatio <= 25) {
        $score += 10;
    } elseif ($debtToIncomeRatio <= 40) {
        $score += 0;
    } elseif ($debtToIncomeRatio <= 55) {
        $score -= 10;
    } else {
        $score -= 20;
    }

    $score = max(5, min(98, (int)round($score)));

    if ($score >= 75) {
        $capacityLevel = 'high';
        $riskLevel = 'low';
        $recommendation = 'strongly_recommend';
    } elseif ($score >= 55) {
        $capacityLevel = 'medium';
        $riskLevel = 'medium';
        $recommendation = 'recommend_with_conditions';
    } elseif ($score >= 38) {
        $capacityLevel = 'low';
        $riskLevel = 'medium';
        $recommendation = 'defer';
    } else {
        $capacityLevel = 'low';
        $riskLevel = 'high';
        $recommendation = 'reject';
    }

    return [
        'total_revenues'               => round($totalRevenues, 2),
        'total_expenses'               => round($totalExpenses, 2),
        'net_profit'                   => $netProfit,
        'profit_margin'                => $profitMargin,
        'existing_obligations'         => round($existingObligations, 2),
        'expected_monthly_installment' => $expectedInstallment,
        'assumed_annual_rate'          => round($annualRatePercent, 2),
        'debt_to_income_ratio'         => $debtToIncomeRatio,
        'installment_coverage_ratio'   => round($installmentCoverage, 2),
        'repayment_capacity_score'     => $score,
        'repayment_capacity_level'     => $capacityLevel,
        'risk_level'                   => $riskLevel,
        'suggested_recommendation'     => $recommendation,
        'amortization_schedule'        => calculate_amortization_schedule($requestedAmount, $annualRatePercent, $months),
    ];
}

/**
 * جدول الأقساط الشهري التقديري (Amortization Schedule)
 */
function calculate_amortization_schedule(float $principal, float $annualRatePercent, int $months): array
{
    if ($principal <= 0 || $months <= 0) {
        return [];
    }
    $monthlyRate = $annualRatePercent > 0 ? ($annualRatePercent / 1200.0) : 0.0;
    if ($monthlyRate > 0) {
        $factor = pow(1 + $monthlyRate, $months);
        $payment = $factor > 1 ? $principal * (($monthlyRate * $factor) / ($factor - 1)) : ($principal / $months);
    } else {
        $payment = $principal / $months;
    }

    $balance = $principal;
    $schedule = [];
    for ($m = 1; $m <= $months; $m++) {
        $interest = round($balance * $monthlyRate, 2);
        $principalPart = $m === $months ? round($balance, 2) : round($payment - $interest, 2);
        $installment = round($principalPart + $interest, 2);
        $balance = max(0.0, round($balance - $principalPart, 2));
        $schedule[] = [
            'month'       => $m,
            'installment' => $installment,
            'principal'   => $principalPart,
            'interest'    => $interest,
            'balance'     => $balance,
        ];
    }
    return $schedule;
}

function create_notification(PDO $pdo, int $userId, string $title, string $message, ?string $link = null): void
{
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, title, message, link) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $title, $message, $link]);
    } catch (Throwable $e) {
    }
}

function notify_role(PDO $pdo, string $role, string $title, string $message, ?string $link = null, ?int $entityId = null): void
{
    try {
        if ($entityId !== null) {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ? AND status = 'active' AND financing_entity_id = ?");
            $stmt->execute([$role, $entityId]);
        } else {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE role = ? AND status = 'active'");
            $stmt->execute([$role]);
        }
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $uid) {
            create_notification($pdo, (int)$uid, $title, $message, $link);
        }
    } catch (Throwable $e) {
    }
}

function log_activity(
    PDO $pdo,
    ?int $userId,
    string $action,
    string $entityType,
    ?int $entityId = null,
    ?string $details = null
): void {
    try {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $stmt = $pdo->prepare(
            'INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $action, $entityType, $entityId, $details, $ip]);
    } catch (Throwable $e) {
        // عدم تعطيل العملية الأساسية في حال فشل سجل النشاط
    }
}
