<?php
require_once '../includes/config.php';

// Already logged in → go to dashboard
if (is_logged_in()) {
    redirect(ADMIN_URL . '/dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_abort();

    $username = clean_input($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'يرجى إدخال اسم المستخدم وكلمة المرور';
    } elseif (attempt_login($username, $password)) {
        flash_set('success', 'مرحباً، ' . $_SESSION['admin_name'] . '!');
        redirect(ADMIN_URL . '/dashboard.php');
    } else {
        $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
        log_activity('login_failed', 'محاولة دخول فاشلة للمستخدم: ' . $username);
    }
}

$flash = flash_get();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>تسجيل الدخول – <?= e(SITE_NAME) ?></title>
  <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/style.css">
  <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="login-body">

<?php if (!empty($flash)): ?>
<div id="flash-message" class="flash flash-<?= e($flash['type']) ?>">
  <span><?= e($flash['message']) ?></span>
  <button onclick="this.parentElement.remove()" class="flash-close">&times;</button>
</div>
<?php endif; ?>

<div class="login-bg">
  <div class="login-shapes">
    <div class="shape shape-1"></div>
    <div class="shape shape-2"></div>
    <div class="shape shape-3"></div>
  </div>
</div>

<div class="login-container">
  <div class="login-card">
    <div class="login-header">
      <div class="login-logo">&#127963;</div>
      <h1 class="login-title">بلدية يطا</h1>
      <p class="login-subtitle">نظام إدارة الشكاوى</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/>
        <line x1="12" y1="16" x2="12.01" y2="16"/>
      </svg>
      <?= e($error) ?>
    </div>
    <?php endif; ?>

    <form method="POST" action="" class="login-form" autocomplete="off">
      <?= csrf_field() ?>

      <div class="form-group">
        <label class="form-label" for="username">اسم المستخدم</label>
        <div class="input-wrap">
          <span class="input-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
              <circle cx="12" cy="7" r="4"/>
            </svg>
          </span>
          <input type="text" id="username" name="username" class="form-control"
                 placeholder="أدخل اسم المستخدم"
                 value="<?= e($_POST['username'] ?? '') ?>"
                 required autofocus>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">كلمة المرور</label>
        <div class="input-wrap">
          <span class="input-icon">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
              <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
            </svg>
          </span>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="أدخل كلمة المرور" required>
          <button type="button" class="input-toggle-pass" onclick="togglePassword()" title="إظهار/إخفاء كلمة المرور">
            <svg id="eyeIcon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
              <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
              <circle cx="12" cy="12" r="3"/>
            </svg>
          </button>
        </div>
      </div>

      <button type="submit" class="btn btn-primary btn-block">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/>
          <polyline points="10 17 15 12 10 7"/><line x1="15" y1="12" x2="3" y2="12"/>
        </svg>
        تسجيل الدخول
      </button>
    </form>

    <div class="login-footer">
      <p><?= e(SITE_NAME) ?></p>
      <p class="text-muted">جميع الحقوق محفوظة &copy; <?= date('Y') ?></p>
    </div>
  </div>
</div>

<script>
function togglePassword() {
  var p = document.getElementById('password');
  p.type = p.type === 'password' ? 'text' : 'password';
}
// Auto-dismiss flash
var f = document.getElementById('flash-message');
if (f) setTimeout(function(){ f.style.opacity='0'; setTimeout(function(){ f.remove(); },300); }, 4000);
</script>
</body>
</html>
