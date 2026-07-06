<?php
require_once '../includes/config.php';
require_auth();

$pageTitle = 'لوحة التحكم';

// ── Stats ─────────────────────────────────────────────────────────────────────
$totalComplaints   = Database::count("SELECT COUNT(*) FROM complaints");
$todayComplaints   = Database::count("SELECT COUNT(*) FROM complaints WHERE DATE(created_at) = CURDATE()");
$newComplaints     = Database::count("SELECT COUNT(*) FROM complaints WHERE status = 'new'");
$inProgressCount   = Database::count("SELECT COUNT(*) FROM complaints WHERE status = 'in_progress'");
$resolvedCount     = Database::count("SELECT COUNT(*) FROM complaints WHERE status = 'resolved'");
$rejectedCount     = Database::count("SELECT COUNT(*) FROM complaints WHERE status = 'rejected'");
$urgentCount       = Database::count("SELECT COUNT(*) FROM complaints WHERE priority = 'urgent' AND status NOT IN ('resolved','rejected')");
$whatsappCount     = Database::count("SELECT COUNT(*) FROM complaints WHERE source = 'whatsapp'");

// ── Charts data ───────────────────────────────────────────────────────────────
// Last 6 months complaints
$monthlyData = Database::fetchAll(
    "SELECT DATE_FORMAT(created_at, '%Y-%m') AS month,
            DATE_FORMAT(created_at, '%M %Y')  AS label,
            COUNT(*) AS total
     FROM complaints
     WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
     GROUP BY DATE_FORMAT(created_at, '%Y-%m')
     ORDER BY month ASC"
);

// Complaints by category
$categoryData = Database::fetchAll(
    "SELECT c.name, COUNT(co.id) AS total
     FROM categories c
     LEFT JOIN complaints co ON co.category_id = c.id
     GROUP BY c.id, c.name
     ORDER BY total DESC
     LIMIT 8"
);

// Complaints by status for doughnut
$statusData = [
    ['label' => 'جديد',        'value' => $newComplaints,   'color' => '#4361ee'],
    ['label' => 'قيد المعالجة','value' => $inProgressCount, 'color' => '#f4a261'],
    ['label' => 'محلول',       'value' => $resolvedCount,   'color' => '#2d936c'],
    ['label' => 'مرفوض',       'value' => $rejectedCount,   'color' => '#e63946'],
];

// Recent complaints (last 10)
$recentComplaints = Database::fetchAll(
    "SELECT co.*, c.name AS category_name
     FROM complaints co
     LEFT JOIN categories c ON c.id = co.category_id
     ORDER BY co.created_at DESC
     LIMIT 10"
);

// Recent activity logs
$recentLogs = Database::fetchAll(
    "SELECT al.*, a.name AS admin_name
     FROM activity_logs al
     LEFT JOIN admins a ON a.id = al.admin_id
     ORDER BY al.created_at DESC
     LIMIT 8"
);

// ── New: users / departments / online ─────────────────────────────────────────
$totalUsers      = Database::count("SELECT COUNT(*) FROM admins WHERE is_active = 1");
$totalDepts      = Database::count("SELECT COUNT(*) FROM departments WHERE is_active = 1");
$onlineEmployees = Database::count(
    "SELECT COUNT(*) FROM admins WHERE last_login >= DATE_SUB(NOW(), INTERVAL 30 MINUTE) AND is_active = 1"
);

// Complaints per department (for chart)
$deptComplaintsData = Database::fetchAll(
    "SELECT d.name, COUNT(co.id) AS total
     FROM departments d
     LEFT JOIN complaints co ON co.assigned_department_id = d.id
     WHERE d.is_active = 1
     GROUP BY d.id, d.name
     ORDER BY total DESC
     LIMIT 9"
);

$extraHead = '<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>';
include '../includes/tpl/header.php';
include '../includes/tpl/sidebar.php';
?>

<main class="main-content">
  <div class="page-header">
    <div>
      <h1 class="page-title">لوحة التحكم</h1>
      <p class="page-subtitle">مرحباً <?= e(auth_user()['name']) ?>، هذا ملخص النظام اليوم</p>
    </div>
    <div class="page-actions">
      <a href="<?= ADMIN_URL ?>/complaint.php?action=new" class="btn btn-primary">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/>
          <line x1="8" y1="12" x2="16" y2="12"/>
        </svg>
        شكوى جديدة
      </a>
    </div>
  </div>

  <!-- Stats Cards -->
  <div class="stats-grid">
    <div class="stat-card stat-blue">
      <div class="stat-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
          <polyline points="14 2 14 8 20 8"/>
        </svg>
      </div>
      <div class="stat-content">
        <div class="stat-value"><?= number_format($totalComplaints) ?></div>
        <div class="stat-label">إجمالي الشكاوى</div>
      </div>
      <a href="<?= ADMIN_URL ?>/complaints.php" class="stat-link">عرض الكل</a>
    </div>

    <div class="stat-card stat-green">
      <div class="stat-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
          <line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/>
          <line x1="3" y1="10" x2="21" y2="10"/>
        </svg>
      </div>
      <div class="stat-content">
        <div class="stat-value"><?= number_format($todayComplaints) ?></div>
        <div class="stat-label">شكاوى اليوم</div>
      </div>
      <a href="<?= ADMIN_URL ?>/complaints.php?date_from=<?= date('Y-m-d') ?>" class="stat-link">عرض</a>
    </div>

    <div class="stat-card stat-orange">
      <div class="stat-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/>
          <polyline points="12 6 12 12 16 14"/>
        </svg>
      </div>
      <div class="stat-content">
        <div class="stat-value"><?= number_format($newComplaints + $inProgressCount) ?></div>
        <div class="stat-label">قيد الانتظار</div>
      </div>
      <a href="<?= ADMIN_URL ?>/complaints.php" class="stat-link">عرض</a>
    </div>

    <div class="stat-card stat-success">
      <div class="stat-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <polyline points="20 6 9 17 4 12"/>
        </svg>
      </div>
      <div class="stat-content">
        <div class="stat-value"><?= number_format($resolvedCount) ?></div>
        <div class="stat-label">شكاوى محلولة</div>
      </div>
      <a href="<?= ADMIN_URL ?>/complaints.php?status=resolved" class="stat-link">عرض</a>
    </div>

    <div class="stat-card stat-red">
      <div class="stat-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
          <line x1="12" y1="9" x2="12" y2="13"/>
          <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>
      </div>
      <div class="stat-content">
        <div class="stat-value"><?= number_format($urgentCount) ?></div>
        <div class="stat-label">شكاوى عاجلة</div>
      </div>
      <a href="<?= ADMIN_URL ?>/complaints.php?priority=urgent" class="stat-link">عرض</a>
    </div>

    <div class="stat-card stat-whatsapp">
      <div class="stat-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
        </svg>
      </div>
      <div class="stat-content">
        <div class="stat-value"><?= number_format($whatsappCount) ?></div>
        <div class="stat-label">من واتساب</div>
      </div>
      <a href="<?= ADMIN_URL ?>/complaints.php?source=whatsapp" class="stat-link">عرض</a>
    </div>

    <div class="stat-card stat-indigo">
      <div class="stat-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
          <path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
        </svg>
      </div>
      <div class="stat-content">
        <div class="stat-value"><?= number_format($totalUsers) ?></div>
        <div class="stat-label">المستخدمون النشطون</div>
      </div>
      <a href="<?= ADMIN_URL ?>/users.php" class="stat-link">إدارة</a>
    </div>

    <div class="stat-card stat-teal">
      <div class="stat-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="2" y="7" width="20" height="14" rx="2" ry="2"/>
          <path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>
        </svg>
      </div>
      <div class="stat-content">
        <div class="stat-value"><?= number_format($totalDepts) ?></div>
        <div class="stat-label">الأقسام</div>
      </div>
      <a href="<?= ADMIN_URL ?>/departments.php" class="stat-link">إدارة</a>
    </div>

    <div class="stat-card stat-cyan">
      <div class="stat-icon">
        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
        </svg>
      </div>
      <div class="stat-content">
        <div class="stat-value"><?= number_format($onlineEmployees) ?></div>
        <div class="stat-label">نشطون (آخر 30 دقيقة)</div>
      </div>
      <span class="stat-link" style="cursor:default">مباشر</span>
    </div>
  </div>

  <!-- Charts Row -->
  <div class="charts-grid">
    <div class="card chart-card">
      <div class="card-header">
        <h3 class="card-title">الشكاوى خلال 6 أشهر</h3>
      </div>
      <div class="card-body">
        <canvas id="monthlyChart" height="280"></canvas>
      </div>
    </div>

    <div class="card chart-card chart-sm">
      <div class="card-header">
        <h3 class="card-title">توزيع الشكاوى حسب الحالة</h3>
      </div>
      <div class="card-body chart-doughnut-wrap">
        <canvas id="statusChart"></canvas>
        <div class="doughnut-legend">
          <?php foreach ($statusData as $s): ?>
          <div class="legend-item">
            <span class="legend-dot" style="background:<?= e($s['color']) ?>"></span>
            <span><?= e($s['label']) ?></span>
            <strong><?= $s['value'] ?></strong>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- Category Chart -->
  <div class="card" style="margin-bottom:24px;">
    <div class="card-header">
      <h3 class="card-title">الشكاوى حسب التصنيف</h3>
    </div>
    <div class="card-body">
      <canvas id="categoryChart" height="200"></canvas>
    </div>
  </div>

  <!-- Department Chart -->
  <div class="card" style="margin-bottom:24px;">
    <div class="card-header">
      <h3 class="card-title">الشكاوى حسب القسم</h3>
      <a href="<?= ADMIN_URL ?>/departments.php" class="card-action">عرض الأقسام</a>
    </div>
    <div class="card-body">
      <canvas id="deptChart" height="200"></canvas>
    </div>
  </div>

  <!-- Bottom Grid: Recent Complaints + Activity -->
  <div class="bottom-grid">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">آخر الشكاوى</h3>
        <a href="<?= ADMIN_URL ?>/complaints.php" class="card-action">عرض الكل</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover">
            <thead>
              <tr>
                <th>رقم الشكوى</th>
                <th>المواطن</th>
                <th>التصنيف</th>
                <th>الأولوية</th>
                <th>الحالة</th>
                <th>التاريخ</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentComplaints as $c): ?>
              <tr onclick="window.location='<?= ADMIN_URL ?>/complaint.php?id=<?= $c['id'] ?>'" style="cursor:pointer">
                <td><span class="complaint-num"><?= e($c['complaint_number']) ?></span></td>
                <td><?= e($c['citizen_name']) ?></td>
                <td><span class="cat-badge"><?= e($c['category_name'] ?? 'أخرى') ?></span></td>
                <td><?= priority_label($c['priority']) ?></td>
                <td><?= status_label($c['status']) ?></td>
                <td class="text-muted small"><?= time_ago($c['created_at']) ?></td>
              </tr>
              <?php endforeach; ?>
              <?php if (empty($recentComplaints)): ?>
              <tr><td colspan="6" class="text-center text-muted py-4">لا توجد شكاوى بعد</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h3 class="card-title">سجل النشاطات الأخيرة</h3>
      </div>
      <div class="card-body p-0">
        <ul class="activity-list">
          <?php foreach ($recentLogs as $log): ?>
          <li class="activity-item">
            <div class="activity-dot"></div>
            <div class="activity-body">
              <div class="activity-text">
                <strong><?= e($log['admin_name'] ?? 'النظام') ?></strong>
                – <?= e($log['description'] ?: $log['action']) ?>
              </div>
              <div class="activity-time"><?= time_ago($log['created_at']) ?></div>
            </div>
          </li>
          <?php endforeach; ?>
          <?php if (empty($recentLogs)): ?>
          <li class="activity-item"><div class="activity-body"><div class="activity-text text-muted">لا توجد نشاطات</div></div></li>
          <?php endif; ?>
        </ul>
      </div>
    </div>
  </div>
</main>

<?php
$monthLabels = json_encode(array_column($monthlyData, 'label'), JSON_UNESCAPED_UNICODE);
$monthValues = json_encode(array_column($monthlyData, 'total'));
$catLabels   = json_encode(array_column($categoryData,  'name'),  JSON_UNESCAPED_UNICODE);
$catValues   = json_encode(array_column($categoryData,  'total'));
$deptLabels  = json_encode(array_column($deptComplaintsData, 'name'),  JSON_UNESCAPED_UNICODE);
$deptValues  = json_encode(array_column($deptComplaintsData, 'total'));
$statusLabels= json_encode(array_column($statusData, 'label'), JSON_UNESCAPED_UNICODE);
$statusValues= json_encode(array_column($statusData, 'value'));
$statusColors= json_encode(array_column($statusData, 'color'));

$extraScripts = <<<JS
<script>
Chart.defaults.font.family = 'Cairo, sans-serif';
Chart.defaults.color = '#64748b';

// Monthly Bar Chart
new Chart(document.getElementById('monthlyChart'), {
  type: 'bar',
  data: {
    labels: {$monthLabels},
    datasets: [{
      label: 'عدد الشكاوى',
      data: {$monthValues},
      backgroundColor: 'rgba(26,92,138,0.7)',
      borderColor: '#1a5c8a',
      borderWidth: 1,
      borderRadius: 6,
    }]
  },
  options: {
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      y: { beginAtZero: true, ticks: { stepSize: 1 } },
      x: { grid: { display: false } }
    }
  }
});

// Status Doughnut
new Chart(document.getElementById('statusChart'), {
  type: 'doughnut',
  data: {
    labels: {$statusLabels},
    datasets: [{ data: {$statusValues}, backgroundColor: {$statusColors}, borderWidth: 2 }]
  },
  options: {
    responsive: true,
    cutout: '65%',
    plugins: { legend: { display: false } }
  }
});

// Department Horizontal Bar
new Chart(document.getElementById('deptChart'), {
  type: 'bar',
  data: {
    labels: {$deptLabels},
    datasets: [{
      label: 'عدد الشكاوى',
      data: {$deptValues},
      backgroundColor: ['#1a5c8a','#2d936c','#e5a100','#e63946','#4361ee','#f4a261','#9b59b6','#1abc9c','#e67e22'],
      borderRadius: 4,
    }]
  },
  options: {
    indexAxis: 'y',
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { beginAtZero: true, ticks: { stepSize: 1 } },
      y: { grid: { display: false } }
    }
  }
});

// Category Horizontal Bar
new Chart(document.getElementById('categoryChart'), {
  type: 'bar',
  data: {
    labels: {$catLabels},
    datasets: [{
      label: 'عدد الشكاوى',
      data: {$catValues},
      backgroundColor: ['#1a5c8a','#2d936c','#e5a100','#e63946','#4361ee','#f4a261','#9b59b6','#1abc9c'],
      borderRadius: 4,
    }]
  },
  options: {
    indexAxis: 'y',
    responsive: true,
    plugins: { legend: { display: false } },
    scales: {
      x: { beginAtZero: true, ticks: { stepSize: 1 } },
      y: { grid: { display: false } }
    }
  }
});
</script>
JS;

include '../includes/tpl/footer.php';
?>
