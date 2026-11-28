<?php
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n): string { $n = (float)$n; return ($n < 0 ? '-' : '') . CURRENCY . ' ' . number_format(abs($n), 2); }
function qtyf($n): string { $s = number_format((float)$n, 2, '.', ''); return rtrim(rtrim($s, '0'), '.'); }
function pct($n): string { return number_format((float)$n, 1) . '%'; }
function today(): string { return date('Y-m-d'); }
function nice_date($d): string { return $d ? date('d M Y', strtotime($d)) : ''; }
function post(string $k, string $d = ''): string { $v = $_POST[$k] ?? $d; return is_string($v) ? trim($v) : $d; }
function num($v): float { return round((float)str_replace([',', ' '], '', (string)$v), 2); }
function norm_phone(string $p): string { return preg_replace('/[^0-9+]/', '', $p); }

/** Returns a Y-m-d date or $default when the input is not a valid date. */
function parse_date($d, ?string $default = null): ?string {
    $t = DateTime::createFromFormat('!Y-m-d', (string)$d);
    return ($t && $t->format('Y-m-d') === $d) ? $d : $default;
}

function redirect(string $url): void { header('Location: ' . $url); exit; }
function flash(string $msg, string $type = 'ok'): void { $_SESSION['flash'][] = [$type, $msg]; }

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('This form has expired. Go back, refresh the page and try again.');
    }
}

function account_label(string $a): string { return ['cash' => 'Cash', 'momo' => 'Mobile Money', 'none' => '—'][$a] ?? $a; }

function account_select(string $name = 'account', string $sel = 'cash'): string {
    $h = '<div class="seg">';
    foreach (['cash' => 'Cash', 'momo' => 'MoMo'] as $k => $l)
        $h .= '<label><input type="radio" name="' . $name . '" value="' . $k . '"' . ($sel === $k ? ' checked' : '') . '><span>' . $l . '</span></label>';
    return $h . '</div>';
}

function icon(string $n, string $cls = 'ic'): string {
    $p = [
        'home'    => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'sell'    => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M2 3h3l2.7 12.2a1 1 0 001 .8h10.1a1 1 0 001-.8L21 7H6.2"/>',
        'box'     => '<path d="M21 8l-9-5-9 5 9 5 9-5z"/><path d="M3 8v8l9 5 9-5V8"/><path d="M12 13v8"/>',
        'wallet'  => '<path d="M3 7h17a1 1 0 011 1v11a1 1 0 01-1 1H3z"/><path d="M3 7l13-4v4"/><circle cx="16.5" cy="13.5" r="1.2"/>',
        'more'    => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>',
        'truck'   => '<path d="M1 5h13v11H1z"/><path d="M14 9h4l3 3.5V16h-7"/><circle cx="5.5" cy="18" r="2"/><circle cx="17.5" cy="18" r="2"/>',
        'receipt' => '<path d="M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2z"/><path d="M9 8h6M9 12h6M9 16h3"/>',
        'users'   => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6"/><path d="M16 4.3a3.5 3.5 0 010 7.2M21.5 20c0-2.7-1.5-4.8-3.8-5.6"/>',
        'shop'    => '<path d="M3 9l1.5-5h15L21 9"/><path d="M3 9a3 3 0 006 0 3 3 0 006 0 3 3 0 006 0"/><path d="M5 12v9h14v-9"/><path d="M10 21v-5h4v5"/>',
        'chart'   => '<path d="M3 21h18"/><rect x="5" y="11" width="3" height="7"/><rect x="10.5" y="6" width="3" height="12"/><rect x="16" y="13" width="3" height="5"/>',
        'trend'   => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'alert'   => '<path d="M12 3l10 18H2z"/><path d="M12 10v4"/><path d="M12 17.5v.01"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'back'    => '<path d="M15 18l-6-6 6-6"/>',
        'right'   => '<path d="M9 18l6-6-6-6"/>',
        'logout'  => '<path d="M9 21H5V3h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/>',
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="M20 20l-4-4"/>',
        'x'       => '<path d="M6 6l12 12M18 6L6 18"/>',
        'print'   => '<path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="1"/><path d="M6 14h12v7H6z"/>',
        'clock'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ][$n] ?? '';
    return '<svg class="' . $cls . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

const EXPENSE_CATEGORIES = ['Transport', 'Rent / Stall fee', 'Electricity & Water', 'Phone & Data', 'Wages', 'Market toll / Levy', 'Packaging', 'Repairs', 'Security', 'Other'];
