<?php
require_once '../includes/config.php';
require_role('superadmin', 'admin');

$pageTitle = 'الأقسام';
$errors    = [];

// ── Handle POST ───────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_abort();
    $postAction = clean_input($_POST['post_action'] ?? '');

    // Add / Edit department
    if ($postAction === 'save') {
        $deptId = (int)($_POST['dept_id'] ?? 0);
        $name   = clean_input($_POST['name']        ?? '');
        $desc   = clean_input($_POST['description'] ?? '');

        if (empty($name)) $errors[] = 'اسم القسم مطلوب';

        // Duplicate name check
        if (empty($errors)) {
            $dup = Database::fetchOne(
                "SELECT id FROM departments WHERE name = ? AND id != ?",
                [$name, $deptId]
            );
            if ($dup) $errors[] = 'يوجد قسم بهذا الاسم مسبقاً';
        }

        if (empty($errors)) {
            if ($deptId) {
                Database::execute(
                    "UPDATE departments SET name=?, description=? WHERE id=?",
                    [$name, $desc ?: null, $deptId]
                );
                log_activity('dept_updated', "تحديث القسم: {$name}", 'department', $deptId);
                flash_set('success', 'تم تحديث القسم بنجاح');
            } else {
                $newId = Database::insert(
                    "INSERT INTO departments (name, description) VALUES (?,?)",
                    [$name, $desc ?: null]
                );
                log_activity('dept_created', "إنشاء قسم: {$name}", 'department', (int)$newId);
                flash_set('success', 'تم إنشاء القسم بنجاح');
            }
            redirect(ADMIN_URL . '/departments.php');
        }
    }

    // Toggle active/inactive
    if ($postAction === 'toggle') {
        $deptId    = (int)($_POST['dept_id']    ?? 0);
        $newActive = (int)($_POST['new_active'] ?? 0);
        Database::execute("UPDATE departments SET is_active=? WHERE id=?", [$newActive, $deptId]);
        flash_set('success', $newActive ? 'تم تفعيل القسم' : 'تم تعطيل القسم');
        log_activity($newActive ? 'dept_activated' : 'dept_deactivated',
                     "تغيير حالة القسم #{$deptId}", 'department', $deptId);
        redirect(ADMIN_URL . '/departments.php');
    }

    // Delete department
    if ($postAction === 'delete') {
        $deptId   = (int)($_POST['dept_id'] ?? 0);
        $empCount = Database::count("SELECT COUNT(*) FROM admins WHERE department_id=?", [$deptId]);
        $cmpCount = Database::count("SELECT COUNT(*) FROM complaints WHERE assigned_department_id=?", [$deptId]);

        if ($empCount > 0 || $cmpCount > 0) {
            flash_set('error', 'لا يمكن حذف القسم لأنه يحتوي على موظفين أو شكاوى مرتبطة');
        } else {
            Database::execute("DELETE FROM departments WHERE id=?", [$deptId]);
            flash_set('success', 'تم حذف القسم');
            log_activity('dept_deleted', "حذف القسم #{$deptId}");
        }
        redirect(ADMIN_URL . '/departments.php');
    }

    // Assign employee to department
    if ($postAction === 'assign_employee') {
        $deptId  = (int)($_POST['dept_id']  ?? 0);
        $empId   = (int)($_POST['employee_id'] ?? 0);
        if ($deptId && $empId) {
            Database::execute("UPDATE admins SET department_id=? WHERE id=?", [$deptId, $empId]);
            flash_set('success', 'تم تحديث قسم الموظف');
            log_activity('employee_assigned', "تعيين موظف #{$empId} للقسم #{$deptId}", 'department', $deptId);
        }
        redirect(ADMIN_URL . '/departments.php?view=' . $deptId);
    }
}

// Load departments with stats
$departments = Database::fetchAll(
    "SELECT d.*,
       (SELECT COUNT(*) FROM admins    a WHERE a.department_id = d.id AND a.is_active = 1) AS employee_count,
       (SELECT COUNT(*) FROM complaints c WHERE c.assigned_department_id = d.id)            AS complaint_count,
       (SELECT COUNT(*) FROM complaints c WHERE c.assigned_department_id = d.id AND c.status NOT IN ('resolved','rejected')) AS open_count
     FROM departments d
     ORDER BY d.is_active DESC, d.name ASC"
);

$totalDepts    = count($departments);
$totalEmployees = Database::count("SELECT COUNT(*) FROM admins WHERE is_active=1 AND department_id IS NOT NULL");

// Department detail view
$viewDeptId = (int)($_GET['view'] ?? 0);
$viewDept   = null;
$deptMembers   = [];
$unassignedEmps = [];
if ($viewDeptId) {
    $viewDept = Database::fetchOne("SELECT * FROM departments WHERE id=?", [$viewDeptId]);
    $deptMembers = Database::fetchAll(
        "SELECT id, name, username, role, phone, is_active FROM admins WHERE department_id=? ORDER BY name",
        [$viewDeptId]
    );
    $unassignedEmps = Database::fetchAll(
        "SELECT id, name, username, role FROM admins WHERE (department_id IS NULL OR department_id != ?) AND is_active=1 ORDER BY name",
        [$viewDeptId]
    );
}

// Edit prefill
$editDept = null;
if (!empty($_GET['edit'])) {
    $editDept = Database::fetchOne("SELECT * FROM departments WHERE id=?", [(int)$_GET['edit']]);
}

include '../includes/tpl/header.php';
include '../includes/tpl/sidebar.php';
?>
<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">الأقسام</h1>
      <p class="page-subtitle"><?= $totalDepts ?> قسم – <?= $totalEmployees ?> موظف مُعيَّن</p>
    </div>
    <div class="page-actions">
      <button class="btn btn-primary" onclick="openModal('deptModal')">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/>
          <line x1="8" y1="12" x2="16" y2="12"/>
        </svg>
        قسم جديد
      </button>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
  <div class="alert alert-danger">
    <ul style="margin:0;padding-right:18px"><?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?></ul>
  </div>
  <?php endif; ?>

  <?php if ($viewDept): ?>
  <!-- ── Department detail ───────────────────────────────────── -->
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">
        <?= e($viewDept['name']) ?>
        <?= $viewDept['is_active'] ? '<span class="badge badge-resolved">نشط</span>' : '<span class="badge badge-rejected">معطّل</span>' ?>
      </h3>
      <a href="<?= ADMIN_URL ?>/departments.php" class="btn btn-outline btn-sm">← رجوع</a>
    </div>
    <div class="card-body">
      <?php if ($viewDept['description']): ?>
      <p class="text-muted" style="margin-bottom:16px"><?= e($viewDept['description']) ?></p>
      <?php endif; ?>

      <h4 style="font-size:13px;font-weight:700;margin-bottom:12px">الموظفون (<?= count($deptMembers) ?>)</h4>
      <?php if (empty($deptMembers)): ?>
      <p class="text-muted small">لا يوجد موظفون في هذا القسم بعد</p>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table">
          <thead><tr><th>الاسم</th><th>اسم المستخدم</th><th>الدور</th><th>الهاتف</th><th>الحالة</th><th>إجراء</th></tr></thead>
          <tbody>
            <?php
            $roleMap = ['superadmin'=>'مدير عام','admin'=>'مدير','manager'=>'مشرف','employee'=>'موظف','viewer'=>'مشاهد'];
            foreach ($deptMembers as $m):
            ?>
            <tr>
              <td><?= e($m['name']) ?></td>
              <td class="text-muted"><?= e($m['username']) ?></td>
              <td><span class="role-badge role-<?= e($m['role']) ?>"><?= e($roleMap[$m['role']] ?? $m['role']) ?></span></td>
              <td dir="ltr" class="text-muted small"><?= e($m['phone'] ?: '—') ?></td>
              <td><?= $m['is_active'] ? '<span class="badge badge-resolved">نشط</span>' : '<span class="badge badge-rejected">معطّل</span>' ?></td>
              <td>
                <form method="POST" style="display:inline">
                  <?= csrf_field() ?>
                  <input type="hidden" name="post_action"  value="assign_employee">
                  <input type="hidden" name="dept_id"      value="0">
                  <input type="hidden" name="employee_id"  value="<?= $m['id'] ?>">
                  <button type="submit" class="action-btn action-delete" title="إزالة من القسم"
                          onclick="return confirm('إزالة الموظف من هذا القسم؟')">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                  </button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php endif; ?>

      <?php if (!empty($unassignedEmps)): ?>
      <div style="margin-top:20px">
        <h4 style="font-size:13px;font-weight:700;margin-bottom:10px">إضافة موظف لهذا القسم</h4>
        <form method="POST" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
          <?= csrf_field() ?>
          <input type="hidden" name="post_action" value="assign_employee">
          <input type="hidden" name="dept_id" value="<?= $viewDeptId ?>">
          <select name="employee_id" class="form-control" style="max-width:260px" required>
            <option value="">اختر موظفاً...</option>
            <?php foreach ($unassignedEmps as $e): ?>
            <option value="<?= $e['id'] ?>"><?= e($e['name']) ?> (<?= e($e['username']) ?>)</option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-primary btn-sm">إضافة</button>
        </form>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <?php else: ?>
  <!-- ── Departments list ────────────────────────────────────── -->
  <div class="card">
    <div class="card-body p-0">
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>#</th>
              <th>اسم القسم</th>
              <th>الوصف</th>
              <th>الموظفون</th>
              <th>الشكاوى</th>
              <th>قيد المعالجة</th>
              <th>الحالة</th>
              <th>إجراءات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($departments as $dept): ?>
            <tr>
              <td class="text-muted small"><?= $dept['id'] ?></td>
              <td>
                <a href="?view=<?= $dept['id'] ?>" style="font-weight:700;color:var(--text)">
                  <?= e($dept['name']) ?>
                </a>
              </td>
              <td class="text-muted small"><?= e(mb_substr($dept['description'] ?? '', 0, 60)) ?><?= mb_strlen($dept['description'] ?? '') > 60 ? '…' : '' ?></td>
              <td>
                <a href="?view=<?= $dept['id'] ?>" style="font-weight:700;color:var(--primary)">
                  <?= $dept['employee_count'] ?>
                </a>
              </td>
              <td><?= $dept['complaint_count'] ?></td>
              <td>
                <?php if ($dept['open_count'] > 0): ?>
                <span class="badge badge-progress"><?= $dept['open_count'] ?></span>
                <?php else: ?>
                <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?= $dept['is_active']
                    ? '<span class="badge badge-resolved">نشط</span>'
                    : '<span class="badge badge-rejected">معطّل</span>' ?>
              </td>
              <td>
                <div class="action-btns">
                  <a href="?view=<?= $dept['id'] ?>" class="action-btn" title="عرض الموظفين">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                      <circle cx="9" cy="7" r="4"/>
                    </svg>
                  </a>
                  <button class="action-btn action-edit"
                          onclick='editDept(<?= json_encode($dept) ?>)' title="تعديل">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                  </button>
                  <form method="POST" style="display:inline">
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_action" value="toggle">
                    <input type="hidden" name="dept_id"     value="<?= $dept['id'] ?>">
                    <input type="hidden" name="new_active"  value="<?= $dept['is_active'] ? 0 : 1 ?>">
                    <button type="submit" class="action-btn" title="<?= $dept['is_active'] ? 'تعطيل' : 'تفعيل' ?>">
                      <?= $dept['is_active'] ? '&#9679;' : '&#9675;' ?>
                    </button>
                  </form>
                  <?php if ($dept['employee_count'] == 0 && $dept['complaint_count'] == 0): ?>
                  <form method="POST" style="display:inline"
                        onsubmit="return confirm('حذف هذا القسم نهائياً؟')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="post_action" value="delete">
                    <input type="hidden" name="dept_id"     value="<?= $dept['id'] ?>">
                    <button type="submit" class="action-btn action-delete" title="حذف">
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <polyline points="3 6 5 6 21 6"/>
                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                      </svg>
                    </button>
                  </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
            <?php if (empty($departments)): ?>
            <tr><td colspan="8" class="text-center text-muted py-4">لا توجد أقسام بعد</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php endif; ?>
</main>

<!-- Department Modal -->
<div class="modal-overlay" id="deptModal">
  <div class="modal">
    <div class="modal-header">
      <h3 id="deptModalTitle">قسم جديد</h3>
      <button class="modal-close" onclick="closeModal('deptModal')">&times;</button>
    </div>
    <div class="modal-body">
      <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="post_action" value="save">
        <input type="hidden" name="dept_id"     id="deptId" value="0">
        <div class="form-group">
          <label class="form-label required">اسم القسم</label>
          <input type="text" name="name" id="deptName" class="form-control" required>
        </div>
        <div class="form-group">
          <label class="form-label">الوصف</label>
          <textarea name="description" id="deptDesc" class="form-control" rows="3"></textarea>
        </div>
        <button type="submit" class="btn btn-primary btn-block">حفظ</button>
      </form>
    </div>
  </div>
</div>

<script>
function editDept(d) {
  document.getElementById('deptModalTitle').textContent = 'تعديل القسم';
  document.getElementById('deptId').value   = d.id;
  document.getElementById('deptName').value = d.name;
  document.getElementById('deptDesc').value = d.description || '';
  openModal('deptModal');
}
</script>
<?php include '../includes/tpl/footer.php'; ?>
