<?php
require_once '../includes/config.php';
require_auth();

$pageTitle = 'الشكاوى';

// ── Filters ───────────────────────────────────────────────────────────────────
$search   = clean_input($_GET['search']   ?? '');
$status   = clean_input($_GET['status']   ?? '');
$priority = clean_input($_GET['priority'] ?? '');
$category = (int)    ($_GET['category']   ?? 0);
$dateFrom = clean_input($_GET['date_from'] ?? '');
$dateTo   = clean_input($_GET['date_to']   ?? '');
$source   = clean_input($_GET['source']   ?? '');
$page     = max(1, (int)($_GET['page']    ?? 1));

// ── Build Query ───────────────────────────────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($search) {
    $like = "%{$search}%";
    $where[]  = "(co.complaint_number LIKE ? OR co.citizen_name LIKE ? OR co.phone LIKE ?)";
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($status)   { $where[] = 'co.status = ?';      $params[] = $status; }
if ($priority) { $where[] = 'co.priority = ?';    $params[] = $priority; }
if ($category) { $where[] = 'co.category_id = ?'; $params[] = $category; }
if ($source)   { $where[] = 'co.source = ?';      $params[] = $source; }
if ($dateFrom) { $where[] = 'DATE(co.created_at) >= ?'; $params[] = $dateFrom; }
if ($dateTo)   { $where[] = 'DATE(co.created_at) <= ?'; $params[] = $dateTo; }

// Role-based complaint visibility: employees only see their dept or assigned complaints
if (!can_view_all_complaints()) {
    $myDeptId = (int)($_SESSION['admin_department_id'] ?? 0);
    if ($myDeptId) {
        $where[]  = '(co.assigned_department_id = ? OR co.assigned_to = ?)';
        $params[] = $myDeptId;
        $params[] = auth_user()['id'];
    } else {
        $where[] = 'co.assigned_to = ?';
        $params[] = auth_user()['id'];
    }
}

$whereStr = implode(' AND ', $where);

$total = Database::count("SELECT COUNT(*) FROM complaints co WHERE {$whereStr}", $params);
$pag   = paginate($total, $page);

$complaints = Database::fetchAll(
    "SELECT co.*, c.name AS category_name, a.name AS assigned_name
     FROM complaints co
     LEFT JOIN categories c ON c.id = co.category_id
     LEFT JOIN admins      a ON a.id = co.assigned_to
     WHERE {$whereStr}
     ORDER BY co.created_at DESC
     LIMIT {$pag['per_page']} OFFSET {$pag['offset']}",
    $params
);

$categories = Database::fetchAll("SELECT * FROM categories WHERE is_active = 1 ORDER BY name");

// Build base URL for pagination
$baseQuery = http_build_query(array_filter([
    'search'    => $search,
    'status'    => $status,
    'priority'  => $priority,
    'category'  => $category ?: null,
    'date_from' => $dateFrom,
    'date_to'   => $dateTo,
    'source'    => $source,
]));
$baseUrl = '?' . $baseQuery;

// ── CSV Export ────────────────────────────────────────────────────────────────
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $all = Database::fetchAll(
        "SELECT co.complaint_number, co.citizen_name, co.phone, co.whatsapp_number,
                co.complaint_text, c.name AS category, co.priority, co.status,
                co.assigned_department, co.source, co.created_at
         FROM complaints co
         LEFT JOIN categories c ON c.id = co.category_id
         WHERE {$whereStr}
         ORDER BY co.created_at DESC",
        $params
    );
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="complaints_' . date('Ymd_His') . '.csv"');
    echo "\xEF\xBB\xBF"; // UTF-8 BOM for Excel
    $fp = fopen('php://output', 'w');
    fputcsv($fp, ['رقم الشكوى','اسم المواطن','الهاتف','واتساب','النص','التصنيف','الأولوية','الحالة','الجهة','المصدر','التاريخ']);
    foreach ($all as $row) fputcsv($fp, array_values($row));
    fclose($fp);
    exit;
}

include '../includes/tpl/header.php';
include '../includes/tpl/sidebar.php';
?>

<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">الشكاوى</h1>
      <p class="page-subtitle"><?= number_format($total) ?> شكوى <?= $search || $status || $priority || $category ? '(نتائج مصفّاة)' : 'إجمالاً' ?></p>
    </div>
    <div class="page-actions">
      <a href="?<?= e($baseQuery) ?>&export=csv" class="btn btn-outline">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
          <polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/>
        </svg>
        تصدير CSV
      </a>
      <a href="<?= ADMIN_URL ?>/complaint.php?action=new" class="btn btn-primary">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/>
          <line x1="8" y1="12" x2="16" y2="12"/>
        </svg>
        شكوى جديدة
      </a>
    </div>
  </div>

  <!-- Filters Card -->
  <div class="card filter-card">
    <form method="GET" action="" class="filter-form">
      <div class="filter-row">
        <div class="filter-group flex-2">
          <label class="filter-label">بحث</label>
          <div class="input-wrap">
            <span class="input-icon">
              <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>
              </svg>
            </span>
            <input type="text" name="search" class="form-control"
                   placeholder="رقم الشكوى، الاسم، الهاتف..."
                   value="<?= e($search) ?>">
          </div>
        </div>

        <div class="filter-group">
          <label class="filter-label">الحالة</label>
          <select name="status" class="form-control">
            <option value="">الكل</option>
            <option value="new"         <?= $status==='new'         ? 'selected':'' ?>>جديد</option>
            <option value="in_progress" <?= $status==='in_progress' ? 'selected':'' ?>>قيد المعالجة</option>
            <option value="resolved"    <?= $status==='resolved'    ? 'selected':'' ?>>محلول</option>
            <option value="rejected"    <?= $status==='rejected'    ? 'selected':'' ?>>مرفوض</option>
          </select>
        </div>

        <div class="filter-group">
          <label class="filter-label">الأولوية</label>
          <select name="priority" class="form-control">
            <option value="">الكل</option>
            <option value="urgent" <?= $priority==='urgent' ? 'selected':'' ?>>عاجل</option>
            <option value="high"   <?= $priority==='high'   ? 'selected':'' ?>>عالي</option>
            <option value="medium" <?= $priority==='medium' ? 'selected':'' ?>>متوسط</option>
            <option value="low"    <?= $priority==='low'    ? 'selected':'' ?>>منخفض</option>
          </select>
        </div>

        <div class="filter-group">
          <label class="filter-label">التصنيف</label>
          <select name="category" class="form-control">
            <option value="">الكل</option>
            <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat['id'] ?>" <?= $category===$cat['id'] ? 'selected':'' ?>><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="filter-row">
        <div class="filter-group">
          <label class="filter-label">المصدر</label>
          <select name="source" class="form-control">
            <option value="">الكل</option>
            <option value="whatsapp" <?= $source==='whatsapp' ? 'selected':'' ?>>واتساب</option>
            <option value="web"      <?= $source==='web'      ? 'selected':'' ?>>موقع</option>
            <option value="phone"    <?= $source==='phone'    ? 'selected':'' ?>>هاتف</option>
            <option value="walk-in"  <?= $source==='walk-in'  ? 'selected':'' ?>>حضور شخصي</option>
          </select>
        </div>

        <div class="filter-group">
          <label class="filter-label">من تاريخ</label>
          <input type="date" name="date_from" class="form-control" value="<?= e($dateFrom) ?>">
        </div>

        <div class="filter-group">
          <label class="filter-label">إلى تاريخ</label>
          <input type="date" name="date_to" class="form-control" value="<?= e($dateTo) ?>">
        </div>

        <div class="filter-group filter-actions">
          <button type="submit" class="btn btn-primary">بحث</button>
          <a href="<?= ADMIN_URL ?>/complaints.php" class="btn btn-outline">إعادة تعيين</a>
        </div>
      </div>
    </form>
  </div>

  <!-- Results Table -->
  <div class="card">
    <div class="card-body p-0">
      <?php if (empty($complaints)): ?>
      <div class="empty-state">
        <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="1.5">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/>
        </svg>
        <p>لا توجد شكاوى تطابق بحثك</p>
        <a href="<?= ADMIN_URL ?>/complaints.php" class="btn btn-outline btn-sm">إزالة الفلاتر</a>
      </div>
      <?php else: ?>
      <div class="table-responsive">
        <table class="table table-hover">
          <thead>
            <tr>
              <th>رقم الشكوى</th>
              <th>المواطن</th>
              <th>الهاتف</th>
              <th>التصنيف</th>
              <th>الأولوية</th>
              <th>الحالة</th>
              <th>المصدر</th>
              <th>التاريخ</th>
              <th>إجراءات</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($complaints as $c): ?>
            <tr>
              <td>
                <a href="<?= ADMIN_URL ?>/complaint.php?id=<?= $c['id'] ?>" class="complaint-num">
                  <?= e($c['complaint_number']) ?>
                </a>
              </td>
              <td><?= e($c['citizen_name']) ?></td>
              <td dir="ltr"><?= e($c['phone']) ?></td>
              <td><span class="cat-badge"><?= e($c['category_name'] ?? 'أخرى') ?></span></td>
              <td><?= priority_label($c['priority']) ?></td>
              <td><?= status_label($c['status']) ?></td>
              <td><?= source_label($c['source']) ?></td>
              <td class="text-muted small"><?= format_date($c['created_at']) ?></td>
              <td>
                <div class="action-btns">
                  <a href="<?= ADMIN_URL ?>/complaint.php?id=<?= $c['id'] ?>" class="action-btn" title="عرض">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                      <circle cx="12" cy="12" r="3"/>
                    </svg>
                  </a>
                  <?php if (is_admin_or_above()): ?>
                  <a href="<?= ADMIN_URL ?>/complaint.php?id=<?= $c['id'] ?>&edit=1" class="action-btn action-edit" title="تعديل">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                      <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                      <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                    </svg>
                  </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div class="table-footer">
        <div class="table-info">
          عرض <?= $pag['from'] ?> – <?= $pag['to'] ?> من <?= number_format($pag['total']) ?> نتيجة
        </div>
        <?= pagination_links($pag, $baseUrl) ?>
      </div>
      <?php endif; ?>
    </div>
  </div>
</main>

<?php include '../includes/tpl/footer.php'; ?>
