<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;

    try {
        $dsn = 'mysql:host=' . DB_HOST
             . ';port=' . DB_PORT
             . ';dbname=' . DB_NAME
             . ';charset=utf8mb4';

        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        error_log('Database connection error: ' . $e->getMessage());
        http_response_code(500);
        exit('Database connection failed. Please try again later.');
    }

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
