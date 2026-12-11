<?php
require_once __DIR__ . '/functions.php';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>غير مصرح بالوصول | <?= e(APP_SHORT_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-body">
    <div class="auth-card" style="max-width: 520px; text-align: center;">
        <div class="badge badge-danger" style="margin-bottom: 14px;">خطأ 403 — صلاحية غير كافية</div>
        <h1 style="margin-bottom: 10px; color: var(--navy-900);">عذرًا، لا تملك صلاحية الوصول لهذه الصفحة</h1>
        <p style="color: var(--text-muted); margin-bottom: 24px;">
            تم التحقق من صلاحيات حسابك على الخادم وتبين أن هذا القسم مخصص لأدوار أخرى داخل النظام.
        </p>
        <a href="dashboard.php" class="btn btn-primary">العودة إلى لوحة التحكم</a>
    </div>
</body>
</html>
