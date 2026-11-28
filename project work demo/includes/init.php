<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']),
]);
session_start();

function uid(): int { return (int)($_SESSION['uid'] ?? 0); }

function user(): ?array {
    static $u = null;
    if ($u === null && uid()) $u = row('SELECT * FROM users WHERE id = ?', [uid()]) ?: null;
    return $u;
}

function require_login(): void {
    if (!uid() || !user()) { unset($_SESSION['uid']); redirect('login.php'); }
}

$uid = uid();
check_csrf();
