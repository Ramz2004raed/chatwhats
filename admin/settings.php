<?php
require_once '../includes/config.php';
require_role('superadmin', 'admin');

$pageTitle = 'الإعدادات';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_abort();
    $section = clean_input($_POST['section'] ?? '');

    if ($section === 'general') {
        $keys = ['site_name','site_email','site_phone','items_per_page','auto_classify','maintenance_mode'];
        foreach ($keys as $k) {
            $val = clean_input($_POST[$k] ?? '');
            set_setting($k, $val);
        }
        log_activity('settings_updated','تحديث الإعدادات العامة');
        flash_set('success','تم حفظ الإعدادات العامة');
        redirect(ADMIN_URL . '/settings.php?tab=general');
    }

    if ($section === 'whatsapp') {
        $keys = ['whatsapp_enabled','whatsapp_token','whatsapp_phone_id','whatsapp_verify_token'];
        foreach ($keys as $k) {
            $val = clean_input($_POST[$k] ?? '');
            set_setting($k, $val);
        }
        log_activity('settings_updated','تحديث إعدادات واتساب');
        flash_set('success','تم حفظ إعدادات واتساب');
        redirect(ADMIN_URL . '/settings.php?tab=whatsapp');
    }

    if ($section === 'categories') {
        $catAction = clean_input($_POST['cat_action'] ?? '');
        if ($catAction === 'add') {
            $name = clean_input($_POST['cat_name'] ?? '');
            $desc = clean_input($_POST['cat_desc'] ?? '');
            if ($name) {
                Database::insert("INSERT INTO categories (name, description) VALUES (?,?)", [$name, $desc]);
                flash_set('success','تم إضافة التصنيف');
            }
        } elseif ($catAction === 'toggle') {
            $catId     = (int)($_POST['cat_id'] ?? 0);
            $newActive = (int)($_POST['new_active'] ?? 0);
            Database::execute("UPDATE categories SET is_active=? WHERE id=?", [$newActive, $catId]);
            flash_set('success','تم تحديث حالة التصنيف');
        } elseif ($catAction === 'delete') {
            $catId = (int)($_POST['cat_id'] ?? 0);
            Database::execute("DELETE FROM categories WHERE id=?", [$catId]);
            flash_set('success','تم حذف التصنيف');
        }
        redirect(ADMIN_URL . '/settings.php?tab=categories');
    }
}

// Load settings
$siteName        = get_setting('site_name',        SITE_NAME);
$siteEmail       = get_setting('site_email',       '');
$sitePhone       = get_setting('site_phone',       '');
$itemsPerPage    = get_setting('items_per_page',   '20');
$autoClassify    = get_setting('auto_classify',    '1');
$maintenance     = get_setting('maintenance_mode', '0');
$waEnabled       = get_setting('whatsapp_enabled', '0');
$waToken         = get_setting('whatsapp_token',   '');
$waPhoneId       = get_setting('whatsapp_phone_id','');
$waVerifyToken   = get_setting('whatsapp_verify_token','');

$categories = Database::fetchAll("SELECT * FROM categories ORDER BY id");
$activeTab  = clean_input($_GET['tab'] ?? 'general');

include '../includes/tpl/header.php';
include '../includes/tpl/sidebar.php';
?>
<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">الإعدادات</h1>
      <p class="page-subtitle">إعدادات النظام والتكاملات</p>
    </div>
  </div>

  <!-- Tabs -->
  <div class="tab-nav">
    <a href="?tab=general"    class="tab-link <?= $activeTab==='general'    ?'active':'' ?>">عام</a>
    <a href="?tab=whatsapp"   class="tab-link <?= $activeTab==='whatsapp'   ?'active':'' ?>">واتساب</a>
    <a href="?tab=categories" class="tab-link <?= $activeTab==='categories' ?'active':'' ?>">التصنيفات</a>
  </div>

  <!-- General -->
  <?php if ($activeTab === 'general'): ?>
  <div class="card" style="max-width:640px">
    <div class="card-header"><h3 class="card-title">الإعدادات العامة</h3></div>
    <div class="card-body">
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="general">

        <div class="form-group">
          <label class="form-label">اسم النظام</label>
          <input type="text" name="site_name" class="form-control" value="<?= e($siteName) ?>">
        </div>
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label">البريد الإلكتروني</label>
            <input type="email" name="site_email" class="form-control" dir="ltr" value="<?= e($siteEmail) ?>">
          </div>
          <div class="form-group">
            <label class="form-label">الهاتف</label>
            <input type="text" name="site_phone" class="form-control" dir="ltr" value="<?= e($sitePhone) ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">عدد النتائج في الصفحة</label>
          <input type="number" name="items_per_page" class="form-control"
                 value="<?= e($itemsPerPage) ?>" min="5" max="100" style="max-width:120px">
        </div>
        <div class="form-group">
          <label class="form-label">التصنيف التلقائي للشكاوى</label>
          <div class="toggle-wrap">
            <label class="toggle">
              <input type="hidden"   name="auto_classify" value="0">
              <input type="checkbox" name="auto_classify" value="1" <?= $autoClassify==='1'?'checked':'' ?> onchange="this.previousElementSibling.disabled=this.checked">
              <span class="toggle-slider"></span>
            </label>
            <span>تصنيف الشكاوى تلقائياً عند الاستلام</span>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">وضع الصيانة</label>
          <div class="toggle-wrap">
            <label class="toggle">
              <input type="hidden"   name="maintenance_mode" value="0">
              <input type="checkbox" name="maintenance_mode" value="1" <?= $maintenance==='1'?'checked':'' ?>>
              <span class="toggle-slider"></span>
            </label>
            <span class="text-danger">تعطيل الوصول للمستخدمين العاديين</span>
          </div>
        </div>
        <button type="submit" class="btn btn-primary">حفظ الإعدادات</button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- WhatsApp -->
  <?php if ($activeTab === 'whatsapp'): ?>
  <div class="card" style="max-width:640px">
    <div class="card-header">
      <h3 class="card-title">إعدادات واتساب</h3>
    </div>
    <div class="card-body">
      <div class="info-banner">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/>
          <line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
        <span>
          هذا الإعداد يُهيئ التكامل مع WhatsApp Cloud API.
          رابط الـ webhook للتسجيل في Meta: <br>
          <code dir="ltr"><?= SITE_URL ?>/api/webhook.php</code>
        </span>
      </div>

      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="section" value="whatsapp">

        <div class="form-group">
          <label class="form-label">تفعيل واتساب</label>
          <div class="toggle-wrap">
            <label class="toggle">
              <input type="hidden"   name="whatsapp_enabled" value="0">
              <input type="checkbox" name="whatsapp_enabled" value="1" <?= $waEnabled==='1'?'checked':'' ?>>
              <span class="toggle-slider"></span>
            </label>
            <span>تفعيل استقبال وإرسال الرسائل عبر واتساب</span>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label">رمز التحقق (Verify Token)</label>
          <input type="text" name="whatsapp_verify_token" class="form-control" dir="ltr"
                 value="<?= e($waVerifyToken) ?>" placeholder="اختر رمزاً سرياً وضعه في Meta">
          <small class="form-hint">يُستخدم عند تسجيل الـ webhook في Meta Developer Console</small>
        </div>
        <div class="form-group">
          <label class="form-label">Access Token</label>
          <input type="text" name="whatsapp_token" class="form-control" dir="ltr"
                 value="<?= e($waToken) ?>" placeholder="EAAxxxxx...">
        </div>
        <div class="form-group">
          <label class="form-label">Phone Number ID</label>
          <input type="text" name="whatsapp_phone_id" class="form-control" dir="ltr"
                 value="<?= e($waPhoneId) ?>" placeholder="123456789012345">
        </div>
        <button type="submit" class="btn btn-primary">حفظ إعدادات واتساب</button>
      </form>
    </div>
  </div>
  <?php endif; ?>

  <!-- Categories -->
  <?php if ($activeTab === 'categories'): ?>
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">تصنيفات الشكاوى (<?= count($categories) ?>)</h3>
    </div>
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr><th>#</th><th>الاسم</th><th>الوصف</th><th>الشكاوى</th><th>الحالة</th><th>إجراءات</th></tr>
          </thead>
          <tbody>
            <?php foreach ($categories as $cat): ?>
            <?php $cnt = Database::count("SELECT COUNT(*) FROM complaints WHERE category_id=?",[$cat['id']]); ?>
            <tr>
              <td><?= $cat['id'] ?></td>
              <td><?= e($cat['name']) ?></td>
              <td class="text-muted small"><?= e($cat['description'] ?: '—') ?></td>
              <td><?= $cnt ?></td>
              <td><?= $cat['is_active'] ? '<span class="badge badge-resolved">نشط</span>' : '<span class="badge badge-rejected">معطّل</span>' ?></td>
              <td>
                <div class="action-btns">
                  <form method="POST" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section"    value="categories">
                    <input type="hidden" name="cat_action" value="toggle">
                    <input type="hidden" name="cat_id"     value="<?= $cat['id'] ?>">
                    <input type="hidden" name="new_active" value="<?= $cat['is_active'] ? 0 : 1 ?>">
                    <button type="submit" class="action-btn" title="<?= $cat['is_active']?'تعطيل':'تفعيل' ?>">
                      <?= $cat['is_active'] ? '&#9679;' : '&#9675;' ?>
                    </button>
                  </form>
                  <?php if ($cnt === 0): ?>
                  <form method="POST" style="display:inline" onsubmit="return confirm('حذف التصنيف؟')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="section"    value="categories">
                    <input type="hidden" name="cat_action" value="delete">
                    <input type="hidden" name="cat_id"     value="<?= $cat['id'] ?>">
                    <button type="submit" class="action-btn action-delete" title="حذف">×</button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Add Category -->
  <div class="card" style="max-width:480px">
    <div class="card-header"><h3 class="card-title">إضافة تصنيف جديد</h3></div>
    <div class="card-body">
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="section"    value="categories">
        <input type="hidden" name="cat_action" value="add">
        <div class="form-group">
          <label class="form-label">اسم التصنيف</label>
          <input type="text" name="cat_name" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">وصف</label>
          <textarea name="cat_desc" class="form-control" rows="2"></textarea>
        </div>
        <button type="submit" class="btn btn-primary">إضافة</button>
      </form>
    </div>
  </div>
  <?php endif; ?>
</main>
<?php include '../includes/tpl/footer.php'; ?>
