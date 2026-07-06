<?php
/**
 * Yatta Municipality – Helper Functions
 */

// ── Output Sanitisation ───────────────────────────────────────────────────────

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ── CSRF Protection ───────────────────────────────────────────────────────────

function csrf_token(): string
{
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

function csrf_field(): string
{
    return '<input type="hidden" name="' . CSRF_TOKEN_NAME . '" value="' . csrf_token() . '">';
}

function csrf_verify(): bool
{
    $token = $_POST[CSRF_TOKEN_NAME] ?? '';
    if (empty($token) || empty($_SESSION[CSRF_TOKEN_NAME])) {
        return false;
    }
    return hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

function csrf_abort(): void
{
    if (!csrf_verify()) {
        http_response_code(403);
        die('<div style="font-family:sans-serif;direction:rtl;padding:40px;color:#c0392b">
              <h2>طلب غير صالح</h2>
              <p>رمز الأمان غير صحيح. يرجى إعادة المحاولة.</p>
              <a href="javascript:history.back()">رجوع</a>
             </div>');
    }
}

// ── Flash Messages ────────────────────────────────────────────────────────────

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function flash_get(): array
{
    $flash = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flash;
}

// ── Complaint Number Generator ────────────────────────────────────────────────

function generate_complaint_number(): string
{
    $prefix = 'YTM-' . date('Ymd') . '-';
    $count  = Database::count(
        "SELECT COUNT(*) FROM complaints WHERE complaint_number LIKE ?",
        [$prefix . '%']
    );
    return $prefix . str_pad($count + 1, 4, '0', STR_PAD_LEFT);
}

// ── Pagination ────────────────────────────────────────────────────────────────

function paginate(int $total, int $page, int $perPage = 0): array
{
    if ($perPage <= 0) {
        $perPage = (int) get_setting('items_per_page', (string) ITEMS_PER_PAGE);
        if ($perPage < 5 || $perPage > 200) $perPage = ITEMS_PER_PAGE;
    }
    return _do_paginate($total, $page, $perPage);
}

function _do_paginate(int $total, int $page, int $perPage): array
{
    $page      = max(1, $page);
    $lastPage  = max(1, (int) ceil($total / $perPage));
    $page      = min($page, $lastPage);
    $offset    = ($page - 1) * $perPage;

    return [
        'total'     => $total,
        'per_page'  => $perPage,
        'page'      => $page,
        'last_page' => $lastPage,
        'offset'    => $offset,
        'from'      => $total === 0 ? 0 : $offset + 1,
        'to'        => min($offset + $perPage, $total),
    ];
}

function pagination_links(array $pag, string $baseUrl): string
{
    if ($pag['last_page'] <= 1) return '';
    $html  = '<nav class="pagination" aria-label="صفحات">';
    $html .= '<ul>';

    // Previous
    $prevDisabled = $pag['page'] <= 1 ? ' disabled' : '';
    $prevPage     = max(1, $pag['page'] - 1);
    $html .= '<li class="page-item' . $prevDisabled . '">
                <a class="page-link" href="' . e($baseUrl . '&page=' . $prevPage) . '">&#8250; السابق</a>
              </li>';

    // Page numbers (show at most 5 around current)
    $start = max(1, $pag['page'] - 2);
    $end   = min($pag['last_page'], $pag['page'] + 2);

    if ($start > 1) {
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl . '&page=1') . '">1</a></li>';
        if ($start > 2) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
    }

    for ($i = $start; $i <= $end; $i++) {
        $active = $i === $pag['page'] ? ' active' : '';
        $html .= '<li class="page-item' . $active . '">
                    <a class="page-link" href="' . e($baseUrl . '&page=' . $i) . '">' . $i . '</a>
                  </li>';
    }

    if ($end < $pag['last_page']) {
        if ($end < $pag['last_page'] - 1) $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
        $html .= '<li class="page-item"><a class="page-link" href="' . e($baseUrl . '&page=' . $pag['last_page']) . '">' . $pag['last_page'] . '</a></li>';
    }

    // Next
    $nextDisabled = $pag['page'] >= $pag['last_page'] ? ' disabled' : '';
    $nextPage     = min($pag['last_page'], $pag['page'] + 1);
    $html .= '<li class="page-item' . $nextDisabled . '">
                <a class="page-link" href="' . e($baseUrl . '&page=' . $nextPage) . '">التالي &#8249;</a>
              </li>';

    $html .= '</ul></nav>';
    return $html;
}

// ── Status & Priority Labels ──────────────────────────────────────────────────

function status_label(string $status): string
{
    $map = [
        'new'         => ['label' => 'جديد',       'class' => 'badge-new'],
        'in_progress' => ['label' => 'قيد المعالجة','class' => 'badge-progress'],
        'resolved'    => ['label' => 'محلول',       'class' => 'badge-resolved'],
        'rejected'    => ['label' => 'مرفوض',       'class' => 'badge-rejected'],
    ];
    $item = $map[$status] ?? ['label' => $status, 'class' => 'badge-default'];
    return '<span class="badge ' . $item['class'] . '">' . e($item['label']) . '</span>';
}

function priority_label(string $priority): string
{
    $map = [
        'low'    => ['label' => 'منخفض',  'class' => 'badge-low'],
        'medium' => ['label' => 'متوسط',  'class' => 'badge-medium'],
        'high'   => ['label' => 'عالي',   'class' => 'badge-high'],
        'urgent' => ['label' => 'عاجل',   'class' => 'badge-urgent'],
    ];
    $item = $map[$priority] ?? ['label' => $priority, 'class' => 'badge-default'];
    return '<span class="badge ' . $item['class'] . '">' . e($item['label']) . '</span>';
}

function source_label(string $source): string
{
    $map = [
        'whatsapp' => 'واتساب',
        'web'      => 'الموقع',
        'phone'    => 'هاتف',
        'walk-in'  => 'حضور شخصي',
    ];
    return e($map[$source] ?? $source);
}

// ── Date Helpers ──────────────────────────────────────────────────────────────

function format_date(string $dateStr, string $format = 'd/m/Y'): string
{
    return date($format, strtotime($dateStr));
}

function format_datetime(string $dateStr): string
{
    return date('d/m/Y H:i', strtotime($dateStr));
}

function time_ago(string $dateStr): string
{
    $diff = time() - strtotime($dateStr);
    if ($diff < 60)         return 'منذ لحظات';
    if ($diff < 3600)       return 'منذ ' . floor($diff / 60)   . ' دقيقة';
    if ($diff < 86400)      return 'منذ ' . floor($diff / 3600) . ' ساعة';
    if ($diff < 2592000)    return 'منذ ' . floor($diff / 86400) . ' يوم';
    return format_date($dateStr);
}

// ── Activity Logger ───────────────────────────────────────────────────────────

function log_activity(
    string $action,
    string $description = '',
    string $entityType  = '',
    int    $entityId    = 0
): void {
    $adminId = $_SESSION['admin_id'] ?? null;
    $ip      = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    Database::execute(
        "INSERT INTO activity_logs (admin_id, action, description, entity_type, entity_id, ip_address)
         VALUES (?, ?, ?, ?, ?, ?)",
        [$adminId, $action, $description,
         $entityType ?: null, $entityId ?: null, $ip]
    );
}

// ── Input Sanitisation ────────────────────────────────────────────────────────

function clean_input(string $value): string
{
    return trim(strip_tags($value));
}

function get_setting(string $key, string $default = ''): string
{
    $row = Database::fetchOne(
        "SELECT setting_value FROM settings WHERE setting_key = ?", [$key]
    );
    return $row ? (string) $row['setting_value'] : $default;
}

function set_setting(string $key, string $value): void
{
    Database::execute(
        "INSERT INTO settings (setting_key, setting_value)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)",
        [$key, $value]
    );
}

// ── Redirect ──────────────────────────────────────────────────────────────────

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}
