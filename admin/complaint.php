<?php
require_once '../includes/config.php';
require_auth();

$id     = (int)($_GET['id']     ?? 0);
$action = clean_input($_GET['action'] ?? 'view');
$edit   = isset($_GET['edit'])  && is_admin_or_above();

$categories = Database::fetchAll("SELECT * FROM categories WHERE is_active=1 ORDER BY name");
$admins     = Database::fetchAll("SELECT id, name, department FROM admins WHERE is_active=1 ORDER BY name");

// ────────────────────────────────────────────────────────────────────────────
// NEW COMPLAINT
// ────────────────────────────────────────────────────────────────────────────
if ($action === 'new') {
    // Viewers cannot create complaints
    if (is_viewer()) {
        flash_set('error', 'ليس لديك صلاحية إنشاء شكاوى');
        redirect(ADMIN_URL . '/complaints.php');
    }

    $pageTitle = 'شكوى جديدة';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_abort();

        $citizenName   = clean_input($_POST['citizen_name']   ?? '');
        $phone         = clean_input($_POST['phone']          ?? '');
        $whatsapp      = clean_input($_POST['whatsapp_number']?? '');
        $text          = clean_input($_POST['complaint_text'] ?? '');
        $categoryId    = (int)($_POST['category_id']          ?? 0);
        $priority      = clean_input($_POST['priority']       ?? 'medium');
        $department    = clean_input($_POST['assigned_department'] ?? '');
        $source        = clean_input($_POST['source']         ?? 'web');

        $errors = [];
        if (empty($citizenName)) $errors[] = 'اسم المواطن مطلوب';
        if (empty($phone))       $errors[] = 'رقم الهاتف مطلوب';
        if (empty($text))        $errors[] = 'نص الشكوى مطلوب';

        if (empty($errors)) {
            require_once ROOT_PATH . '/api/classify.php';
            if (get_setting('auto_classify','1') === '1') {
                $cls = classifyComplaint($text);
                if (empty($categoryId)) {
                    $categoryId = $cls['category_id'];
                }
                // Only override priority when the user left it at the default 'medium'
                // and the classifier found something more specific
                if ($priority === 'medium' && $cls['priority'] !== 'medium') {
                    $priority = $cls['priority'];
                }
            }

            $num = generate_complaint_number();
            $newId = Database::insert(
                "INSERT INTO complaints
                   (complaint_number, citizen_name, phone, whatsapp_number,
                    complaint_text, category_id, priority, status,
                    assigned_department, source)
                 VALUES (?,?,?,?,?,?,?,'new',?,?)",
                [$num, $citizenName, $phone, $whatsapp ?: null,
                 $text, $categoryId ?: null, $priority, $department ?: null, $source]
            );

            log_activity('complaint_created', "شكوى جديدة: {$num}", 'complaint', (int)$newId);
            flash_set('success', "تم إنشاء الشكوى بنجاح – رقمها: {$num}");
            redirect(ADMIN_URL . '/complaint.php?id=' . $newId);
        }

    }

    include '../includes/tpl/header.php';
    include '../includes/tpl/sidebar.php';
    ?>
    <main class="main-content">
      <div class="page-header">
        <div>
          <a href="<?= ADMIN_URL ?>/complaints.php" class="breadcrumb-back">← الشكاوى</a>
          <h1 class="page-title">شكوى جديدة</h1>
        </div>
      </div>

      <?php if (!empty($errors)): ?>
      <div class="alert alert-danger">
        <ul style="margin:0;padding-right:18px">
          <?php foreach ($errors as $e): ?><li><?= e($e) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <form method="POST" class="card">
        <?= csrf_field() ?>
        <div class="card-header"><h3 class="card-title">بيانات الشكوى</h3></div>
        <div class="card-body">
          <div class="form-grid-2">
            <div class="form-group">
              <label class="form-label required">اسم المواطن</label>
              <input type="text" name="citizen_name" class="form-control"
                     value="<?= e($_POST['citizen_name'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label required">رقم الهاتف</label>
              <input type="text" name="phone" class="form-control" dir="ltr"
                     value="<?= e($_POST['phone'] ?? '') ?>" required>
            </div>
            <div class="form-group">
              <label class="form-label">رقم واتساب</label>
              <input type="text" name="whatsapp_number" class="form-control" dir="ltr"
                     value="<?= e($_POST['whatsapp_number'] ?? '') ?>">
            </div>
            <div class="form-group">
              <label class="form-label">المصدر</label>
              <select name="source" class="form-control">
                <option value="web"      <?= ($_POST['source']??'web')==='web'      ?'selected':'' ?>>الموقع</option>
                <option value="whatsapp" <?= ($_POST['source']??'')==='whatsapp'    ?'selected':'' ?>>واتساب</option>
                <option value="phone"    <?= ($_POST['source']??'')==='phone'       ?'selected':'' ?>>هاتف</option>
                <option value="walk-in"  <?= ($_POST['source']??'')==='walk-in'     ?'selected':'' ?>>حضور شخصي</option>
              </select>
            </div>
          </div>

          <div class="form-group">
            <label class="form-label required">
              نص الشكوى
              <button type="button" class="btn btn-xs btn-outline" id="classifyBtn"
                      onclick="autoClassify()">تصنيف تلقائي</button>
            </label>
            <textarea name="complaint_text" id="complaintText" class="form-control" rows="5"
                      required><?= e($_POST['complaint_text'] ?? '') ?></textarea>
          </div>

          <div class="form-grid-3">
            <div class="form-group">
              <label class="form-label">التصنيف</label>
              <select name="category_id" id="categorySelect" class="form-control">
                <option value="">تلقائي</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= ($_POST['category_id']??0)==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">الأولوية</label>
              <select name="priority" id="prioritySelect" class="form-control">
                <option value="low"    <?= ($_POST['priority']??'')==='low'   ?'selected':'' ?>>منخفض</option>
                <option value="medium" <?= ($_POST['priority']??'medium')==='medium'?'selected':'' ?>>متوسط</option>
                <option value="high"   <?= ($_POST['priority']??'')==='high'  ?'selected':'' ?>>عالي</option>
                <option value="urgent" <?= ($_POST['priority']??'')==='urgent'?'selected':'' ?>>عاجل</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">الجهة المسؤولة</label>
              <input type="text" name="assigned_department" class="form-control"
                     value="<?= e($_POST['assigned_department'] ?? '') ?>">
            </div>
          </div>
        </div>
        <div class="card-footer">
          <button type="submit" class="btn btn-primary">حفظ الشكوى</button>
          <a href="<?= ADMIN_URL ?>/complaints.php" class="btn btn-outline">إلغاء</a>
        </div>
      </form>
    </main>
    <script>
    function autoClassify() {
      var text = document.getElementById('complaintText').value.trim();
      if (!text) { alert('أدخل نص الشكوى أولاً'); return; }
      var btn = document.getElementById('classifyBtn');
      btn.textContent = 'جارٍ التصنيف...';
      btn.disabled = true;
      fetch('<?= SITE_URL ?>/api/classify.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({text: text})
      }).then(r=>r.json()).then(d=>{
        if (d.category_id) {
          document.getElementById('categorySelect').value = d.category_id;
          document.getElementById('prioritySelect').value = d.priority;
        }
      }).catch(()=>{}).finally(()=>{ btn.textContent='تصنيف تلقائي'; btn.disabled=false; });
    }
    </script>
    <?php
    include '../includes/tpl/footer.php';
    exit;
}

// ────────────────────────────────────────────────────────────────────────────
// VIEW / EDIT EXISTING COMPLAINT
// ────────────────────────────────────────────────────────────────────────────
if (!$id) { redirect(ADMIN_URL . '/complaints.php'); }

$complaint = Database::fetchOne(
    "SELECT co.*, c.name AS category_name
     FROM complaints co LEFT JOIN categories c ON c.id = co.category_id
     WHERE co.id = ?", [$id]
);
if (!$complaint) { flash_set('error','الشكوى غير موجودة'); redirect(ADMIN_URL.'/complaints.php'); }

// Role-based visibility: employees can only view their dept or assigned complaints
if (!can_view_all_complaints()) {
    $myDeptId = (int)($_SESSION['admin_department_id'] ?? 0);
    $myId     = auth_user()['id'];
    $visible  = ($complaint['assigned_to'] == $myId)
             || ($myDeptId && $complaint['assigned_department_id'] == $myDeptId);
    if (!$visible) {
        flash_set('error', 'ليس لديك صلاحية عرض هذه الشكوى');
        redirect(ADMIN_URL . '/complaints.php');
    }
}

$pageTitle   = 'شكوى ' . $complaint['complaint_number'];
$departments = Database::fetchAll("SELECT id, name FROM departments WHERE is_active=1 ORDER BY name");

// ── Handle POST (status update / reply) ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_abort();
    $postAction = clean_input($_POST['post_action'] ?? '');

    if ($postAction === 'update' && can_manage_complaints()) {
        $newStatus  = clean_input($_POST['status']              ?? $complaint['status']);
        $newPri     = clean_input($_POST['priority']            ?? $complaint['priority']);
        $newCat     = (int)($_POST['category_id']               ?? $complaint['category_id']);
        $deptId     = (int)($_POST['assigned_department_id']    ?? 0);
        $assignedTo = (int)($_POST['assigned_to']               ?? $complaint['assigned_to']);
        $notes      = clean_input($_POST['employee_notes']      ?? $complaint['employee_notes']);

        // Resolve department name from ID for the legacy text column
        $deptName = '';
        if ($deptId) {
            $dRow = Database::fetchOne("SELECT name FROM departments WHERE id=?", [$deptId]);
            $deptName = $dRow['name'] ?? '';
        }

        Database::execute(
            "UPDATE complaints SET status=?, priority=?, category_id=?,
             assigned_department=?, assigned_department_id=?, assigned_to=?, employee_notes=?, updated_at=NOW()
             WHERE id=?",
            [$newStatus, $newPri, $newCat ?: null, $deptName ?: null, $deptId ?: null,
             $assignedTo ?: null, $notes ?: null, $id]
        );
        log_activity('complaint_updated', "تحديث الشكوى #{$id}", 'complaint', $id);
        flash_set('success', 'تم تحديث الشكوى بنجاح');
        redirect(ADMIN_URL . '/complaint.php?id=' . $id);
    }

    if ($postAction === 'reply' && can_reply_complaint()) {
        $msg = clean_input($_POST['reply_message'] ?? '');
        if (!empty($msg)) {
            Database::execute(
                "INSERT INTO replies (complaint_id, admin_id, message, sent_via) VALUES (?,?,?,'internal')",
                [$id, auth_user()['id'], $msg]
            );
            if ($complaint['status'] === 'new') {
                Database::execute("UPDATE complaints SET status='in_progress',updated_at=NOW() WHERE id=?", [$id]);
            }
            log_activity('reply_added', "رد على الشكوى #{$id}", 'complaint', $id);
            flash_set('success', 'تم إضافة الرد');
        }
        redirect(ADMIN_URL . '/complaint.php?id=' . $id . '#replies');
    }
}

$replies = Database::fetchAll(
    "SELECT r.*, a.name AS admin_name FROM replies r
     LEFT JOIN admins a ON a.id = r.admin_id
     WHERE r.complaint_id = ? ORDER BY r.created_at ASC", [$id]
);
$logs = Database::fetchAll(
    "SELECT al.*, a.name AS admin_name FROM activity_logs al
     LEFT JOIN admins a ON a.id = al.admin_id
     WHERE al.entity_type='complaint' AND al.entity_id=?
     ORDER BY al.created_at DESC LIMIT 20", [$id]
);

include '../includes/tpl/header.php';
include '../includes/tpl/sidebar.php';
?>
<main class="main-content">
  <div class="page-header">
    <div>
      <a href="<?= ADMIN_URL ?>/complaints.php" class="breadcrumb-back">← الشكاوى</a>
      <h1 class="page-title"><?= e($complaint['complaint_number']) ?></h1>
      <div style="display:flex;gap:8px;margin-top:4px">
        <?= status_label($complaint['status']) ?>
        <?= priority_label($complaint['priority']) ?>
      </div>
    </div>
    <?php if (is_admin_or_above()): ?>
    <div class="page-actions">
      <a href="?id=<?= $id ?>&edit=1" class="btn btn-outline">
        تعديل
      </a>
    </div>
    <?php endif; ?>
  </div>

  <div class="detail-grid">
    <!-- Main Column -->
    <div class="detail-main">
      <!-- Complaint Info -->
      <div class="card">
        <div class="card-header"><h3 class="card-title">بيانات الشكوى</h3></div>
        <div class="card-body">
          <dl class="info-grid">
            <dt>المواطن</dt>        <dd><?= e($complaint['citizen_name']) ?></dd>
            <dt>الهاتف</dt>         <dd dir="ltr"><?= e($complaint['phone']) ?></dd>
            <dt>واتساب</dt>         <dd dir="ltr"><?= e($complaint['whatsapp_number'] ?: '—') ?></dd>
            <dt>التصنيف</dt>        <dd><?= e($complaint['category_name'] ?? 'أخرى') ?></dd>
            <dt>الأولوية</dt>       <dd><?= priority_label($complaint['priority']) ?></dd>
            <dt>الحالة</dt>         <dd><?= status_label($complaint['status']) ?></dd>
            <dt>المصدر</dt>         <dd><?= source_label($complaint['source']) ?></dd>
            <dt>الجهة</dt>          <dd><?= e($complaint['assigned_department'] ?: '—') ?></dd>
            <dt>تاريخ الإنشاء</dt>  <dd><?= format_datetime($complaint['created_at']) ?></dd>
            <dt>آخر تحديث</dt>      <dd><?= format_datetime($complaint['updated_at']) ?></dd>
          </dl>
          <div class="complaint-text-box">
            <div class="ctb-label">نص الشكوى</div>
            <div class="ctb-body"><?= nl2br(e($complaint['complaint_text'])) ?></div>
          </div>
          <?php if ($complaint['employee_notes']): ?>
          <div class="complaint-text-box mt-16">
            <div class="ctb-label">ملاحظات الموظف</div>
            <div class="ctb-body"><?= nl2br(e($complaint['employee_notes'])) ?></div>
          </div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Replies -->
      <div class="card" id="replies">
        <div class="card-header">
          <h3 class="card-title">الردود (<?= count($replies) ?>)</h3>
        </div>
        <div class="card-body">
          <?php if (empty($replies)): ?>
          <p class="text-muted text-center py-2">لا توجد ردود بعد</p>
          <?php else: ?>
          <div class="replies-list">
            <?php foreach ($replies as $r): ?>
            <div class="reply-item">
              <div class="reply-header">
                <strong><?= e($r['admin_name'] ?? 'النظام') ?></strong>
                <span class="reply-channel reply-<?= e($r['sent_via']) ?>">
                  <?= $r['sent_via'] === 'whatsapp' ? 'واتساب' : ($r['sent_via'] === 'sms' ? 'SMS' : 'داخلي') ?>
                </span>
                <span class="reply-time"><?= format_datetime($r['created_at']) ?></span>
              </div>
              <div class="reply-body"><?= nl2br(e($r['message'])) ?></div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>

          <?php if (can_reply_complaint()): ?>
          <form method="POST" class="reply-form" style="margin-top:20px">
            <?= csrf_field() ?>
            <input type="hidden" name="post_action" value="reply">
            <div class="form-group">
              <label class="form-label">إضافة رد داخلي</label>
              <textarea name="reply_message" class="form-control" rows="3" placeholder="اكتب ردك هنا..." required></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-sm">إرسال الرد</button>
          </form>
          <?php else: ?>
          <p class="text-muted small" style="margin-top:16px">صلاحية القراءة فقط — لا يمكنك إضافة ردود.</p>
          <?php endif; ?>

        </div>
      </div>
    </div>

    <!-- Side Column -->
    <div class="detail-side">
      <?php if ($edit || can_manage_complaints()): ?>
      <!-- Update Form -->
      <div class="card">
        <div class="card-header"><h3 class="card-title">تحديث الشكوى</h3></div>
        <div class="card-body">
          <form method="POST">
            <?= csrf_field() ?>
            <input type="hidden" name="post_action" value="update">

            <div class="form-group">
              <label class="form-label">الحالة</label>
              <select name="status" class="form-control">
                <option value="new"         <?= $complaint['status']==='new'         ?'selected':'' ?>>جديد</option>
                <option value="in_progress" <?= $complaint['status']==='in_progress' ?'selected':'' ?>>قيد المعالجة</option>
                <option value="resolved"    <?= $complaint['status']==='resolved'    ?'selected':'' ?>>محلول</option>
                <option value="rejected"    <?= $complaint['status']==='rejected'    ?'selected':'' ?>>مرفوض</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">الأولوية</label>
              <select name="priority" class="form-control">
                <option value="low"    <?= $complaint['priority']==='low'    ?'selected':'' ?>>منخفض</option>
                <option value="medium" <?= $complaint['priority']==='medium' ?'selected':'' ?>>متوسط</option>
                <option value="high"   <?= $complaint['priority']==='high'   ?'selected':'' ?>>عالي</option>
                <option value="urgent" <?= $complaint['priority']==='urgent' ?'selected':'' ?>>عاجل</option>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">التصنيف</label>
              <select name="category_id" class="form-control">
                <option value="">—</option>
                <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $complaint['category_id']==$cat['id']?'selected':'' ?>><?= e($cat['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">الجهة المسؤولة</label>
              <select name="assigned_department_id" class="form-control">
                <option value="">— بدون قسم —</option>
                <?php foreach ($departments as $dpt): ?>
                <option value="<?= $dpt['id'] ?>"
                  <?= ($complaint['assigned_department_id'] ?? 0) == $dpt['id'] ? 'selected' : '' ?>>
                  <?= e($dpt['name']) ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">إسناد إلى موظف</label>
              <select name="assigned_to" class="form-control">
                <option value="">—</option>
                <?php foreach ($admins as $a): ?>
                <option value="<?= $a['id'] ?>" <?= $complaint['assigned_to']==$a['id']?'selected':'' ?>>
                  <?= e($a['name']) ?> <?= $a['department'] ? '('.e($a['department']).')' : '' ?>
                </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">ملاحظات الموظف</label>
              <textarea name="employee_notes" class="form-control" rows="3"><?= e($complaint['employee_notes'] ?? '') ?></textarea>
            </div>
            <button type="submit" class="btn btn-primary btn-block">حفظ التغييرات</button>
          </form>
        </div>
      </div>
      <?php endif; ?>

      <!-- Activity Log -->
      <div class="card">
        <div class="card-header"><h3 class="card-title">سجل النشاط</h3></div>
        <div class="card-body p-0">
          <ul class="activity-list compact">
            <?php foreach ($logs as $log): ?>
            <li class="activity-item">
              <div class="activity-dot"></div>
              <div class="activity-body">
                <div class="activity-text small"><?= e($log['description'] ?: $log['action']) ?></div>
                <div class="activity-time"><?= format_datetime($log['created_at']) ?> – <?= e($log['admin_name'] ?? 'النظام') ?></div>
              </div>
            </li>
            <?php endforeach; ?>
            <?php if (empty($logs)): ?><li class="activity-item"><div class="activity-body"><div class="text-muted small">لا توجد سجلات</div></div></li><?php endif; ?>
          </ul>
        </div>
      </div>
    </div>
  </div>
</main>
<?php include '../includes/tpl/footer.php'; ?>
