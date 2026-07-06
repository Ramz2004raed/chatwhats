<?php
require_once '../includes/config.php';
require_role('superadmin', 'admin');

$pageTitle = 'إدارة المستخدمين';
$errors    = [];

// ── Handle POST ───────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_abort();
    $postAction = clean_input($_POST['post_action'] ?? '');

    // Create / Edit user
    if ($postAction === 'save') {
        $userId   = (int)($_POST['user_id']      ?? 0);
        $name     = clean_input($_POST['name']        ?? '');
        $username = clean_input($_POST['username']    ?? '');
        $email    = clean_input($_POST['email']       ?? '');
        $phone    = clean_input($_POST['phone']       ?? '');
        $role     = clean_input($_POST['role']        ?? 'employee');
        $deptId   = (int)($_POST['department_id']     ?? 0);
        $password = $_POST['password']                ?? '';

        if (empty($name))     $errors[] = 'الاسم مطلوب';
        if (empty($username)) $errors[] = 'اسم المستخدم مطلوب';
        if (empty($email))    $errors[] = 'البريد الإلكتروني مطلوب';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'البريد الإلكتروني غير صحيح';
        if (!$userId && empty($password))  $errors[] = 'كلمة المرور مطلوبة للمستخدم الجديد';
        if ($password && strlen($password) < 8) $errors[] = 'كلمة المرور: 8 أحرف على الأقل';
        if (!in_array($role, ['superadmin','admin','manager','employee','viewer'])) $errors[] = 'دور غير صالح';
        if ($role === 'superadmin' && !is_superadmin()) $errors[] = 'لا يمكنك تعيين دور مدير عام';

        // Non-superadmin admins cannot edit superadmin accounts
        if ($userId && !is_superadmin()) {
            $target = Database::fetchOne("SELECT role FROM admins WHERE id=?", [$userId]);
            if ($target && $target['role'] === 'superadmin') $errors[] = 'لا يمكنك تعديل حساب المدير العام';
        }

        if (empty($errors)) {
            $dup = Database::fetchOne(
                "SELECT id FROM admins WHERE (username=? OR email=?) AND id!=?",
                [$username, $email, $userId]
            );
            if ($dup) $errors[] = 'اسم المستخدم أو البريد الإلكتروني مستخدم مسبقاً';
        }

        if (empty($errors)) {
            if ($userId) {
                $sql    = "UPDATE admins SET name=?,username=?,email=?,phone=?,role=?,department_id=?";
                $params = [$name, $username, $email, $phone ?: null, $role, $deptId ?: null];
                if ($password) { $sql .= ',password=?'; $params[] = password_hash($password, PASSWORD_DEFAULT); }
                $sql .= ' WHERE id=?'; $params[] = $userId;
                Database::execute($sql, $params);
                log_activity('user_updated', "تحديث المستخدم: {$username}", 'admin', $userId);
                flash_set('success', 'تم تحديث المستخدم بنجاح');
            } else {
                $newId = Database::insert(
                    "INSERT INTO admins (name,username,password,email,phone,role,department_id) VALUES (?,?,?,?,?,?,?)",
                    [$name, $username, password_hash($password, PASSWORD_DEFAULT),
                     $email, $phone ?: null, $role, $deptId ?: null]
                );
                log_activity('user_created', "إنشاء مستخدم: {$username}", 'admin', (int)$newId);
                flash_set('success', 'تم إنشاء المستخدم بنجاح');
            }
            redirect(ADMIN_URL . '/users.php');
        }
    }

    // Toggle active status
    if ($postAction === 'toggle') {
        $userId    = (int)($_POST['user_id']    ?? 0);
        $newActive = (int)($_POST['new_active'] ?? 0);
        $target    = Database::fetchOne("SELECT role FROM admins WHERE id=?", [$userId]);
        if ($userId === auth_user()['id']) {
            flash_set('error', 'لا يمكنك تعطيل حسابك الخاص');
        } elseif ($target && $target['role'] === 'superadmin' && !is_superadmin()) {
            flash_set('error', 'لا يمكنك تعطيل حساب المدير العام');
        } else {
            Database::execute("UPDATE admins SET is_active=? WHERE id=?", [$newActive, $userId]);
            flash_set('success', $newActive ? 'تم تفعيل المستخدم' : 'تم تعطيل المستخدم');
            log_activity($newActive ? 'user_activated' : 'user_deactivated',
                         "تغيير حالة المستخدم #{$userId}", 'admin', $userId);
        }
        redirect(ADMIN_URL . '/users.php');
    }

    // Delete user (superadmin only)
    if ($postAction === 'delete' && is_superadmin()) {
        $userId = (int)($_POST['user_id'] ?? 0);
        if ($userId === auth_user()['id']) {
            flash_set('error', 'لا يمكنك حذف حسابك الخاص');
        } else {
            Database::execute("DELETE FROM admins WHERE id=?", [$userId]);
            flash_set('success', 'تم حذف المستخدم');
            log_activity('user_deleted', "حذف المستخدم #{$userId}");
        }
        redirect(ADMIN_URL . '/users.php');
    }

    // Reset password (admin resets another user's password)
    if ($postAction === 'reset_password' && is_admin_or_above()) {
        $userId  = (int)($_POST['user_id'] ?? 0);
        $newPass = $_POST['new_password'] ?? '';
        $target  = Database::fetchOne("SELECT role FROM admins WHERE id=?", [$userId]);
        if ($userId === auth_user()['id']) {
            flash_set('error', 'استخدم "تغيير كلمة مروري" لحسابك الخاص');
        } elseif ($target && $target['role'] === 'superadmin' && !is_superadmin()) {
            flash_set('error', 'لا يمكنك إعادة تعيين كلمة مرور المدير العام');
        } elseif (strlen($newPass) < 8) {
            flash_set('error', 'كلمة المرور قصيرة جداً (8 أحرف على الأقل)');
        } else {
            Database::execute(
                "UPDATE admins SET password=? WHERE id=?",
                [password_hash($newPass, PASSWORD_DEFAULT), $userId]
            );
            flash_set('success', 'تم إعادة تعيين كلمة المرور بنجاح');
            log_activity('password_reset', "إعادة تعيين كلمة مرور المستخدم #{$userId}", 'admin', $userId);
        }
        redirect(ADMIN_URL . '/users.php');
    }

    // Change own password
    if ($postAction === 'change_password') {
        $old = $_POST['old_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $me  = Database::fetchOne("SELECT * FROM admins WHERE id=?", [auth_user()['id']]);
        if (!password_verify($old, $me['password'])) {
            flash_set('error', 'كلمة المرور الحالية غير صحيحة');
        } elseif (strlen($new) < 8) {
            flash_set('error', 'كلمة المرور الجديدة قصيرة جداً (8 أحرف على الأقل)');
        } else {
            Database::execute(
                "UPDATE admins SET password=? WHERE id=?",
                [password_hash($new, PASSWORD_DEFAULT), auth_user()['id']]
            );
            flash_set('success', 'تم تغيير كلمة المرور بنجاح');
            log_activity('password_changed', 'تغيير كلمة مرور');
        }
        redirect(ADMIN_URL . '/users.php');
    }
}

// ── Load data ─────────────────────────────────────────────────────────────────
$users = Database::fetchAll(
    "SELECT a.*,
            d.name AS dept_name,
            (SELECT COUNT(*) FROM complaints WHERE assigned_to = a.id) AS assigned_count
     FROM admins a
     LEFT JOIN departments d ON d.id = a.department_id
     ORDER BY a.created_at DESC"
);

$departments = Database::fetchAll("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name");

$roleMap = [
    'superadmin' => ['label' => 'مدير عام', 'class' => 'role-superadmin'],
    'admin'      => ['label' => 'مدير',     'class' => 'role-admin'],
    'manager'    => ['label' => 'مشرف',     'class' => 'role-manager'],
    'employee'   => ['label' => 'موظف',     'class' => 'role-employee'],
    'viewer'     => ['label' => 'مشاهد',    'class' => 'role-viewer'],
];

include '../includes/tpl/header.php';
include '../includes/tpl/sidebar.php';
?>
<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">إدارة المستخدمين</h1>
      <p class="page-subtitle"><?= count($users) ?> مستخدم في النظام</p>
    </div>
    <div class="page-actions">
      <a href="<?= ADMIN_URL ?>/departments.php" class="btn btn-outline">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
          <polyline points="9 22 9 12 15 12 15 22"/>
        </svg>
        الأقسام
      </a>
      <button class="btn btn-primary" onclick="openModal('userModal')">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/>
          <line x1="8" y1="12" x2="16" y2="12"/>
        </svg>
        مستخدم جديد
      </button>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul style="margin:0;padding-right:18px"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
  </div>
  <?php endif; ?>

  <!-- Users Table -->
  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>الاسم</th>
              <th>اسم المستخدم</th>
              <th>البريد / الهاتف</th>
              <th>الدور</th>
              <th>القسم</th>
              <th>الشكاوى</th>
              <th>آخر دخول</th>
              <th>الحالة</th>
              <th>إجراءات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
              <td>
                <div class="user-cell">
                  <div class="mini-avatar"><?= mb_substr($u['name'], 0, 1) ?></div>
                  <span><?= e($u['name']) ?></span>
                </div>
              </td>
              <td class="text-muted small"><?= e($u['username']) ?></td>
              <td>
                <div class="text-muted small" dir="ltr"><?= e($u['email']) ?></div>
                <?php if ($u['phone']): ?><div class="text-muted small" dir="ltr"><?= e($u['phone']) ?></div><?php endif; ?>
              </td>
              <td>
                <?php $r = $roleMap[$u['role']] ?? ['label'=>$u['role'],'class'=>'role-employee']; ?>
                <span class="role-badge <?= $r['class'] ?>"><?= $r['label'] ?></span>
              </td>
              <td><?= e($u['dept_name'] ?: '—') ?></td>
              <td><?= number_format($u['assigned_count']) ?></td>
              <td class="text-muted small"><?= $u['last_login'] ? format_datetime($u['last_login']) : '—' ?></td>
              <td>
                <?= $u['is_active']
                    ? '<span class="badge badge-resolved">نشط</span>'
                    : '<span class="badge badge-rejected">معطّل</span>' ?>
              </td>
              <td>
                <div class="action-btns">
                  <button class="action-btn action-edit"
                          onclick="editUser(<?= htmlspecialchars(json_encode($u), ENT_QUOTES) ?>)"
                          title="تعديل">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                  </button>
                  <?php if ($u['id'] !== auth_user()['id']): ?>
                  <!-- Reset password button -->
                  <button class="action-btn"
                          onclick="resetPass(<?= $u['id'] ?>, '<?= e($u['name']) ?>')"
                          title="إعادة تعيين كلمة المرور">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                      <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                  </button>
                  <!-- Toggle active -->
                  <form method="POST" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_action" value="toggle">
                    <input type="hidden" name="user_id"    value="<?= $u['id'] ?>">
                    <input type="hidden" name="new_active" value="<?= $u['is_active'] ? 0 : 1 ?>">
                    <button type="submit"
                            class="action-btn <?= $u['is_active'] ? 'action-deactivate' : 'action-activate' ?>"
                            title="<?= $u['is_active'] ? 'تعطيل' : 'تفعيل' ?>">
                      <?= $u['is_active']
                          ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg>'
                          : '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>' ?>
                    </button>
                  </form>
                  <?php if (is_superadmin()): ?>
                  <form method="POST" style="display:inline"
                        onsubmit="return confirm('هل أنت متأكد من حذف هذا المستخدم نهائياً؟')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_action" value="delete">
                    <input type="hidden" name="user_id"    value="<?= $u['id'] ?>">
                    <button type="submit" class="action-btn action-delete" title="حذف">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                        <path d="M10 11v6"/><path d="M14 11v6"/>
                      </svg>
                    </button>
                  </form>
                  <?php endif; ?>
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

  <!-- Change My Password -->
  <div class="card" style="max-width:480px">
    <div class="card-header"><h3 class="card-title">تغيير كلمة مروري</h3></div>
    <div class="card-body">
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="post_action" value="change_password">
        <div class="form-group">
          <label class="form-label">كلمة المرور الحالية</label>
          <input type="password" name="old_password" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">كلمة المرور الجديدة (8 أحرف على الأقل)</label>
          <input type="password" name="new_password" class="form-control" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-primary">تغيير كلمة المرور</button>
      </form>
    </div>
  </div>
</main>

<!-- Create / Edit User Modal -->
<div class="modal-overlay" id="userModal">
  <div class="modal">
    <div class="modal-header">
      <h3 id="modalTitle">مستخدم جديد</h3>
      <button class="modal-close" onclick="closeModal('userModal')">&times;</button>
    </div>
    <div class="modal-body">
      <form method="POST" id="userForm">
        <?= csrf_field() ?>
        <input type="hidden" name="post_action" value="save">
        <input type="hidden" name="user_id"     id="modalUserId" value="0">
        <div class="form-grid-2">
          <div class="form-group">
            <label class="form-label required">الاسم الكامل</label>
            <input type="text" name="name" id="modalName" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label required">اسم المستخدم</label>
            <input type="text" name="username" id="modalUsername" class="form-control" required>
          </div>
          <div class="form-group">
            <label class="form-label required">البريد الإلكتروني</label>
            <input type="email" name="email" id="modalEmail" class="form-control" required dir="ltr">
          </div>
          <div class="form-group">
            <label class="form-label">رقم الهاتف</label>
            <input type="text" name="phone" id="modalPhone" class="form-control" dir="ltr">
          </div>
          <div class="form-group">
            <label class="form-label required">الدور</label>
            <select name="role" id="modalRole" class="form-control">
              <option value="employee">موظف</option>
              <option value="viewer">مشاهد</option>
              <option value="manager">مشرف</option>
              <option value="admin">مدير</option>
              <?php if (is_superadmin()): ?>
              <option value="superadmin">مدير عام</option>
              <?php endif; ?>
            </select>
          </div>
          <div class="form-group">
            <label class="form-label">القسم</label>
            <select name="department_id" id="modalDept" class="form-control">
              <option value="">— بدون قسم —</option>
              <?php foreach ($departments as $d): ?>
              <option value="<?= $d['id'] ?>"><?= e($d['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="form-group" style="grid-column:1/-1">
            <label class="form-label" id="passwordLabel">كلمة المرور</label>
            <input type="password" name="password" id="modalPassword" class="form-control" minlength="8">
            <small class="form-hint" id="passwordHint" style="display:none">اتركها فارغة للإبقاء على كلمة المرور الحالية</small>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block">حفظ المستخدم</button>
      </form>
    </div>
  </div>
</div>

<!-- Reset Password Modal -->
<div class="modal-overlay" id="resetPassModal">
  <div class="modal">
    <div class="modal-header">
      <h3>إعادة تعيين كلمة المرور</h3>
      <button class="modal-close" onclick="closeModal('resetPassModal')">&times;</button>
    </div>
    <div class="modal-body">
      <p class="text-muted" style="margin-bottom:16px">تعيين كلمة مرور جديدة للمستخدم: <strong id="resetUserName"></strong></p>
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="post_action" value="reset_password">
        <input type="hidden" name="user_id"     id="resetUserId" value="">
        <div class="form-group">
          <label class="form-label">كلمة المرور الجديدة (8 أحرف على الأقل)</label>
          <input type="password" name="new_password" class="form-control" minlength="8" required>
        </div>
        <button type="submit" class="btn btn-danger btn-block">تعيين كلمة المرور</button>
      </form>
    </div>
  </div>
</div>

<script>
function editUser(u) {
  document.getElementById('modalTitle').textContent      = 'تعديل المستخدم';
  document.getElementById('modalUserId').value           = u.id;
  document.getElementById('modalName').value             = u.name;
  document.getElementById('modalUsername').value         = u.username;
  document.getElementById('modalEmail').value            = u.email;
  document.getElementById('modalPhone').value            = u.phone || '';
  document.getElementById('modalRole').value             = u.role;
  document.getElementById('modalDept').value             = u.department_id || '';
  document.getElementById('modalPassword').required      = false;
  document.getElementById('passwordLabel').textContent   = 'كلمة المرور الجديدة (اختياري)';
  document.getElementById('passwordHint').style.display  = '';
  openModal('userModal');
}
function resetPass(id, name) {
  document.getElementById('resetUserId').value   = id;
  document.getElementById('resetUserName').textContent = name;
  openModal('resetPassModal');
}
</script>
<?php include '../includes/tpl/footer.php'; ?>
