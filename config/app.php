<?php
/**
 * إعدادات النظام والثوابت العامة والتصنيفات
 */

declare(strict_types=1);

if (!defined('APP_NAME')) {
    define('APP_NAME', 'نظام تحليل تمويل المشروعات الصغيرة وريادة الأعمال');
    define('APP_SHORT_NAME', 'تمويلك | التحليل المالي');
    define('APP_VERSION', '1.0.0');
    define('APP_CURRENCY', 'ج.م');

    // الافتراض المالي الاسترشادي عند عدم تحديد معدل عائد في جهة التمويل
    define('DEFAULT_ANNUAL_RATE_PERCENT', 12.0);
    define('ANALYTICAL_DISCLAIMER', 'تنويه: جميع مؤشرات التحليل المالي والأقساط المتوقعة وتقييمات المخاطر هي مؤشرات استرشادية وتقديرية لدعم الدراسة فقط، ولا تُعد قرار تمويل رسميًا أو التزامًا تعاقديًا من جهة التمويل.');

    // بيانات الاتصال الافتراضية بقاعدة البيانات (قابلة للتعديل عبر متغيرات البيئة أو Railway MYSQL*)
    define('DB_HOST', getenv('DB_HOST') ?: (getenv('MYSQLHOST') ?: '127.0.0.1'));
    define('DB_PORT', getenv('DB_PORT') ?: (getenv('MYSQLPORT') ?: '3306'));
    define('DB_NAME', getenv('DB_NAME') ?: (getenv('MYSQLDATABASE') ?: 'tamweel_analytics'));
    define('DB_USER', getenv('DB_USER') ?: (getenv('MYSQLUSER') ?: 'root'));
    define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : (getenv('MYSQLPASSWORD') !== false ? getenv('MYSQLPASSWORD') : ''));
    define('DB_CHARSET', 'utf8mb4');
}

function get_role_labels(): array
{
    return [
        'admin'         => 'مدير النظام',
        'project_owner' => 'صاحب مشروع',
        'analyst'       => 'محلل تمويل',
        'entity_rep'    => 'ممثل جهة تمويل',
    ];
}

function get_project_statuses(): array
{
    return [
        'active'      => 'نشط',
        'under_study' => 'قيد الدراسة',
        'funded'      => 'مموّل',
        'archived'    => 'مؤرشف',
    ];
}

function get_request_statuses(): array
{
    return [
        'pending'     => 'جديد / بانتظار المراجعة',
        'under_study' => 'قيد الدراسة والتحليل',
        'analyzed'    => 'تم التحليل المالي',
        'approved'    => 'مقبول',
        'conditional' => 'موافقة مشروطة',
        'rejected'    => 'مرفوض',
        'cancelled'   => 'ملغى',
    ];
}

function get_recommendation_labels(): array
{
    return [
        'strongly_recommend'        => 'يوصى بالتمويل بشدة',
        'recommend_with_conditions' => 'يوصى بالتمويل مع شروط',
        'defer'                     => 'تأجيل لحين استكمال المتطلبات',
        'reject'                    => 'لا يوصى بالتمويل',
    ];
}

function get_risk_labels(): array
{
    return [
        'low'    => 'مخاطر منخفضة',
        'medium' => 'مخاطر متوسطة',
        'high'   => 'مخاطر مرتفعة',
    ];
}

function get_capacity_labels(): array
{
    return [
        'high'   => 'قدرة عالية على السداد',
        'medium' => 'قدرة متوسطة على السداد',
        'low'    => 'قدرة منخفضة على السداد',
    ];
}

function get_decision_labels(): array
{
    return [
        'approved'    => 'موافقة نهائية',
        'conditional' => 'موافقة مشروطة',
        'rejected'    => 'رفض التمويل',
    ];
}

function get_sector_options(): array
{
    return [
        'الصناعة والتصنيع',
        'الأغذية والمشروبات',
        'التكنولوجيا واللوجستيات',
        'التجارة الإلكترونية',
        'الخدمات المهنية',
        'الزراعة والإنتاج الحيواني',
        'التجزئة والمبيعات',
        'التعليم والتدريب',
        'الرعاية الصحية',
    ];
}

function get_expense_types(): array
{
    return [
        'مواد خام ومستلزمات',
        'رواتب وأجور',
        'إيجار ومرافق',
        'تسويق وإعلانات',
        'شحن ولوجستيات',
        'صيانة وتشغيل',
        'رسوم وتراخيص',
        'أخرى',
    ];
}

function get_revenue_sources(): array
{
    return [
        'مبيعات التجزئة والمتاجر',
        'مبيعات الجملة والتعاقدات',
        'خدمات واشتراكات',
        'عمولات المنصة والتوصيل',
        'مبيعات الفروع والكافيهات',
        'تصدير ومبيعات خارجية',
        'أخرى',
    ];
}

function get_kyc_status_labels(): array
{
    return [
        'pending'    => 'بانتظار المراجعة',
        'verified'   => 'تم التحقق والاعتماد',
        'incomplete' => 'مستندات غير مكتملة',
        'rejected'   => 'مرفوض',
    ];
}

function get_legal_form_options(): array
{
    return [
        'منشأة فردية',
        'شركة ذات مسؤولية محدودة',
        'شركة تضامن',
        'شركة توصية بسيطة',
        'شركة مساهمة',
        'عمل حر / نشاط متناهي الصغر',
    ];
}

function get_guarantee_types(): array
{
    return [
        'كشف حساب بنكي وتدفقات نقدية',
        'ضمان شخصي / كفيل مقتدر',
        'رهن أصول أو معدات المشروع',
        'شيكات أو أوراق تجارية مؤجلة',
        'ودائع أو شهادات ادخار بنكية',
        'تمويل بضمان النشاط التجاري فقط',
    ];
}

function get_repayment_statuses(): array
{
    return [
        'pending' => 'مستحق / قادم',
        'paid'    => 'تم السداد بالكامل',
        'partial' => 'سداد جزئي',
        'overdue' => 'متأخر عن السداد',
    ];
}
