<?php
$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));
$user        = auth_user();
?>
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>
<aside class="sidebar" id="sidebar">
  <div class="sidebar-brand">
    <div class="brand-icon">&#127963;</div>
    <div class="brand-text">
      <span class="brand-name">بلدية يطا</span>
      <span class="brand-sub">نظام إدارة الشكاوى</span>
    </div>
  </div>

  <nav class="sidebar-nav">
    <div class="nav-section-title">القائمة الرئيسية</div>

    <a href="<?= ADMIN_URL ?>/dashboard.php"
       class="nav-item <?= $currentFile === 'dashboard.php' ? 'active' : '' ?>">
      <span class="nav-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/>
          <rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>
        </svg>
      </span>
      <span class="nav-label">لوحة التحكم</span>
    </a>

    <a href="<?= ADMIN_URL ?>/complaints.php"
       class="nav-item <?= $currentFile === 'complaints.php' ? 'active' : '' ?>">
      <span class="nav-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/>
          <line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/>
        </svg>
      </span>
      <span class="nav-label">الشكاوى</span>
      <?php
      $newCount = Database::count("SELECT COUNT(*) FROM complaints WHERE status='new'");
      if ($newCount > 0):
      ?>
      <span class="nav-badge"><?= $newCount ?></span>
      <?php endif; ?>
    </a>

    <?php if (!is_viewer()): ?>
    <a href="<?= ADMIN_URL ?>/complaint.php?action=new"
       class="nav-item <?= ($currentFile === 'complaint.php' && ($_GET['action'] ?? '') === 'new') ? 'active' : '' ?>">
      <span class="nav-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/>
          <line x1="8" y1="12" x2="16" y2="12"/>
        </svg>
      </span>
      <span class="nav-label">شكوى جديدة</span>
    </a>
    <?php endif; ?>

    <?php if (is_admin_or_above()): ?>
    <div class="nav-section-title">الإدارة</div>

    <a href="<?= ADMIN_URL ?>/users.php"
       class="nav-item <?= $currentFile === 'users.php' ? 'active' : '' ?>">
      <span class="nav-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
      </span>
      <span class="nav-label">المستخدمون</span>
    </a>

    <a href="<?= ADMIN_URL ?>/departments.php"
       class="nav-item <?= $currentFile === 'departments.php' ? 'active' : '' ?>">
      <span class="nav-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/>
          <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
        </svg>
      </span>
      <span class="nav-label">الأقسام</span>
    </a>

    <a href="<?= ADMIN_URL ?>/settings.php"
       class="nav-item <?= $currentFile === 'settings.php' ? 'active' : '' ?>">
      <span class="nav-icon">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="3"/>
          <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
        </svg>
      </span>
      <span class="nav-label">الإعدادات</span>
    </a>
    <?php endif; ?>
  </nav>

  <div class="sidebar-user">
    <div class="user-avatar"><?= mb_substr($user['name'], 0, 1) ?></div>
    <div class="user-info">
      <div class="user-name"><?= e($user['name']) ?></div>
      <div class="user-role">
        <?php
        $roles = ['superadmin'=>'مدير عام','admin'=>'مدير','manager'=>'مشرف','employee'=>'موظف','viewer'=>'مشاهد'];
        echo e($roles[$user['role']] ?? $user['role']);
        ?>
      </div>
    </div>
    <a href="<?= ADMIN_URL ?>/logout.php" class="logout-btn" title="تسجيل الخروج">
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
    </a>
  </div>
</aside>

<div class="topbar">
  <button class="topbar-toggle" onclick="toggleSidebar()" aria-label="فتح القائمة">
    <span></span><span></span><span></span>
  </button>
  <div class="topbar-title"><?= e($pageTitle ?? SITE_NAME) ?></div>
  <div class="topbar-actions">
    <a href="<?= ADMIN_URL ?>/complaints.php?status=new" class="topbar-badge" title="شكاوى جديدة">
      <?php $nc = Database::count("SELECT COUNT(*) FROM complaints WHERE status='new'"); ?>
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
        <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
      </svg>
      <?php if ($nc > 0): ?><span class="badge-dot"><?= $nc ?></span><?php endif; ?>
    </a>
  </div>
</div>
