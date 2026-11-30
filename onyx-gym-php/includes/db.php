<?php
// ============================================
// ONYX GYM — Database connection (PDO)
// ============================================

function db(): PDO
{
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    try {
        $pdo = new PDO(DB_DSN, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo '<!DOCTYPE html><html><body style="background:#0a0a0a;color:#eee;font-family:sans-serif;padding:3rem">';
        echo '<h1 style="color:#ccff00">Database connection failed</h1>';
        echo '<p>Check that MySQL is running in XAMPP and that you imported <code>database/onyx_gym.sql</code>.</p>';
        echo '<p>Settings are in <code>includes/config.php</code>.</p>';
        echo '<pre style="color:#ff7777">' . htmlspecialchars($e->getMessage()) . '</pre></body></html>';
        exit;
    }

    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        // Keep MySQL's NOW() in the same time zone as PHP
        $pdo->exec("SET time_zone = '" . (new DateTime('now', new DateTimeZone(APP_TIMEZONE)))->format('P') . "'");
    } elseif ($driver === 'sqlite') {
        $pdo->exec('PRAGMA foreign_keys = ON');
    }
    return $pdo;
}

/** Run a query with parameters and return the statement. */
function q(string $sql, array $params = []): PDOStatement
{
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

/** All rows */
function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

/** First row or null */
function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

/** First column of the first row */
function val(string $sql, array $params = [])
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** Insert a row from an associative array, return the new id. */
function insert(string $table, array $data): int
{
    $cols = array_keys($data);
    $sql = 'INSERT INTO ' . $table . ' (' . implode(', ', $cols) . ') VALUES (' .
        implode(', ', array_fill(0, count($cols), '?')) . ')';
    q($sql, array_values($data));
    return (int) db()->lastInsertId();
}

/** Update rows: update('users', ['phone' => 'x'], 'id = ?', [5]) */
function update(string $table, array $data, string $where, array $whereParams = []): void
{
    $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($data)));
    q("UPDATE $table SET $set WHERE $where", array_merge(array_values($data), $whereParams));
}
