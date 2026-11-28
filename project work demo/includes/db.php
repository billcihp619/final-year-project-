<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('Cannot connect to the database. Start MySQL in XAMPP and check config.php.');
    }
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo->exec('USE `' . DB_NAME . '`');
    // First run: create tables from schema.sql
    if (!$pdo->query("SHOW TABLES LIKE 'cash_movements'")->fetch()) {
        $sql = preg_replace('/^--.*$/m', '', file_get_contents(__DIR__ . '/../schema.sql'));
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $stmt) $pdo->exec($stmt);
    }
    // Upgrade older installs: price changes are linked to the purchase that caused them (needed for undo)
    if (!$pdo->query("SHOW COLUMNS FROM price_history LIKE 'purchase_id'")->fetch())
        $pdo->exec('ALTER TABLE price_history ADD COLUMN purchase_id INT NULL, ADD INDEX (purchase_id)');
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function rows(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function row(string $sql, array $p = []) { return q($sql, $p)->fetch(); }
function val(string $sql, array $p = []) { $v = q($sql, $p)->fetchColumn(); return $v === false ? null : $v; }
function last_id(): int { return (int)db()->lastInsertId(); }

/** Record money in (+) or out (-) of cash or mobile money. */
function move_money(int $uid, string $date, string $account, float $amount, string $kind, ?int $ref, string $desc): void {
    if (abs($amount) < 0.005 || !in_array($account, ['cash', 'momo'], true)) return;
    q('INSERT INTO cash_movements (user_id, move_date, account, amount, kind, ref_id, description) VALUES (?,?,?,?,?,?,?)',
        [$uid, $date, $account, round($amount, 2), $kind, $ref, mb_substr($desc, 0, 200)]);
}

function balances(int $uid): array {
    $b = ['cash' => 0.0, 'momo' => 0.0];
    foreach (rows('SELECT account, SUM(amount) s FROM cash_movements WHERE user_id = ? GROUP BY account', [$uid]) as $r)
        $b[$r['account']] = (float)$r['s'];
    return $b;
}
