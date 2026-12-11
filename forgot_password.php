<?php
/**
 * صفحة استعادة كلمة المرور عبر رمز أمان مؤقت (Token)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    header('Location: dashboard.php');
    exit;
}

$csrf = get_csrf_token();
$error = null;
$success = null;
$devResetLink = null;
$token = clean_string($_GET['token'] ?? ($_POST['token'] ?? ''), 128);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        $error = 'انتهت صلاحية الجلسة، يرجى تحديث الصفحة.';
    } else {
        try {
            $pdo = get_db();
            if ($token !== '') {
                $newPass = (string)($_POST['new_password'] ?? '');
                $confirm = (string)($_POST['confirm_password'] ?? '');
                if (mb_strlen($newPass) < 6) {
                    $error = 'كلمة المرور يجب أن لا تقل عن 6 أحرف.';
                } elseif ($newPass !== $confirm) {
                    $error = 'كلمتا المرور غير متطابقتين.';
                } else {
                    $tokenHash = hash('sha256', $token);
                    $stmt = $pdo->prepare(
                        'SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() LIMIT 1'
                    );
                    $stmt->execute([$tokenHash]);
                    $reset = $stmt->fetch();
                    if (!$reset) {
                        $error = 'رابط إعادة التعيين غير صالح أو منتهي الصلاحية.';
                    } else {
                        $hash = password_hash($newPass, PASSWORD_DEFAULT);
                        $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([$hash, (int)$reset['user_id']]);
                        $pdo->prepare('UPDATE password_resets SET used_at = NOW() WHERE id = ?')->execute([(int)$reset['id']]);
                        log_activity($pdo, (int)$reset['user_id'], 'إعادة_تعيين_كلمة_المرور', 'users', (int)$reset['user_id'], 'إعادة تعيين كلمة المرور عبر رمز الاستعادة');
                        $success = 'تم تحديث كلمة المرور بنجاح! يمكنك الآن تسجيل الدخول بكلمة المرور الجديدة.';
                        $token = '';
                    }
                }
            } else {
                $email = mb_strtolower(clean_string($_POST['email'] ?? '', 180), 'UTF-8');
                if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $error = 'يرجى إدخال بريد إلكتروني صحيح.';
                } else {
                    $stmt = $pdo->prepare("SELECT id, full_name FROM users WHERE email = ? AND status = 'active' LIMIT 1");
                    $stmt->execute([$email]);
                    $u = $stmt->fetch();
                    if ($u) {
                        $rawToken = bin2hex(random_bytes(24));
                        $tokenHash = hash('sha256', $rawToken);
                        $expires = date('Y-m-d H:i:s', time() + 900);
                        $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at) VALUES (?, ?, ?)')
                            ->execute([(int)$u['id'], $tokenHash, $expires]);
                        $devResetLink = 'forgot_password.php?token=' . urlencode($rawToken);
                    }
                    $success = 'إذا كان البريد الإلكتروني مسجلًا ونشطًا، فقد تم إنشاء رابط إعادة التعيين (صالح لمدة 15 دقيقة).';
                }
            }
        } catch (PDOException $e) {
            $error = 'تعذر تنفيذ الطلب؛ تأكد من تهيئة قاعدة البيانات.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>استعادة كلمة المرور | <?= e(APP_SHORT_NAME) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
</head>
<body class="auth-body">
    <div class="auth-card" style="max-width:540px;width:100%;border-radius:18px;">
        <h1 style="color:var(--navy-900);font-size:24px;margin-bottom:6px;">استعادة كلمة المرور</h1>
        <p style="color:var(--text-muted);font-size:14px;margin-bottom:20px;">
            <?= $token !== '' ? 'أدخل كلمة المرور الجديدة لحسابك.' : 'أدخل بريدك الإلكتروني المسجل للحصول على رابط إعادة تعيين كلمة المرور.' ?>
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?= e($success) ?></div>
        <?php endif; ?>
        <?php if ($devResetLink): ?>
            <div class="alert alert-info">
                <strong>وضع التشغيل المحلي (بدون خادم بريد SMTP):</strong><br>
                يمكنك استخدام رابط إعادة التعيين مباشرة:
                <div style="margin-top:8px;">
                    <a href="<?= e($devResetLink) ?>" class="btn btn-sm btn-primary">فتح رابط إعادة تعيين كلمة المرور</a>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($token !== ''): ?>
            <form method="post" style="display:flex;flex-direction:column;gap:14px;">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="form-group">
                    <label class="form-label">كلمة المرور الجديدة (6 أحرف فأكثر) *</label>
                    <input type="password" name="new_password" class="form-control" required minlength="6">
                </div>
                <div class="form-group">
                    <label class="form-label">تأكيد كلمة المرور الجديدة *</label>
                    <input type="password" name="confirm_password" class="form-control" required minlength="6">
                </div>
                <button type="submit" class="btn btn-primary">حفظ كلمة المرور الجديدة</button>
            </form>
        <?php else: ?>
            <form method="post" style="display:flex;flex-direction:column;gap:14px;">
                <input type="hidden" name="csrf_token" value="<?= e($csrf) ?>">
                <div class="form-group">
                    <label class="form-label">البريد الإلكتروني المسجل *</label>
                    <input type="email" name="email" class="form-control" required placeholder="example@tamweel.local">
                </div>
                <button type="submit" class="btn btn-primary">إنشاء رابط الاستعادة</button>
            </form>
        <?php endif; ?>

        <div style="margin-top:18px;text-align:center;font-size:13.5px;">
            <a href="login.php" style="color:var(--blue-600);font-weight:700;">العودة لتسجيل الدخول</a>
        </div>
    </div>
</body>
</html>
