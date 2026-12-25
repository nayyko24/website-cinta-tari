<?php
declare(strict_types=1);

$CONFIG = require __DIR__ . '/../config.php';
date_default_timezone_set($CONFIG['timezone']);
const THEMES = [
    'sakura'    => ['Bunga Sakura', 'flower-2',  '#ec4899', '#f9a8d4'],
    'aurora'    => ['Aurora',       'sparkles',  '#10b981', '#8b5cf6'],
    'fire'      => ['Fire',         'flame',     '#ea580c', '#facc15'],
    'lightning' => ['Lightning',    'zap',       '#4f46e5', '#38bdf8'],
    'pantai'    => ['Pantai',       'waves',     '#0891b2', '#f59e0b'],
];
define('STORAGE', dirname(__DIR__) . '/storage');

$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('andretari');
session_set_cookie_params(['lifetime' => 60 * 60 * 24 * 30, 'path' => '/', 'httponly' => true, 'secure' => $https, 'samesite' => 'Lax']);
ini_set('session.gc_maxlifetime', (string)(60 * 60 * 24 * 30));
ini_set('session.use_strict_mode', '1');
session_start();

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');

function db(): PDO
{
    static $pdo;
    if (!$pdo) {
        $c = $GLOBALS['CONFIG']['db'];
        try {
            $pdo = new PDO("mysql:host={$c['host']};port={$c['port']};dbname={$c['name']};charset=utf8mb4", $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            exit('Tidak bisa terhubung ke database. Periksa pengaturan di config.php.');
        }
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}
function q(string $sql, array $p = []): PDOStatement
{
    $s = db()->prepare($sql);
    $s->execute($p);
    return $s;
}
function e(?string $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_ok(): bool
{
    $t = $_SERVER['HTTP_X_CSRF'] ?? $_POST['csrf'] ?? '';
    return is_string($t) && hash_equals(csrf(), $t);
}
function me(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = empty($_SESSION['uid']) ? null : (q('SELECT * FROM users WHERE id=?', [$_SESSION['uid']])->fetch() ?: null);
    }
    return $u;
}
function require_login(): array
{
    if (!me()) { header('Location: index.php'); exit; }
    q('UPDATE users SET last_seen=NOW() WHERE id=?', [me()['id']]);
    return me();
}
function partner(): ?array
{
    return q('SELECT *, (last_seen IS NOT NULL AND last_seen > NOW() - INTERVAL 60 SECOND) AS online FROM users WHERE id<>? LIMIT 1', [me()['id']])->fetch() ?: null;
}
function setting(string $k, string $default = ''): string
{
    $v = q('SELECT v FROM settings WHERE k=?', [$k])->fetchColumn();
    return $v === false ? $default : $v;
}
function set_setting(string $k, string $v): void
{
    q('INSERT INTO settings (k,v) VALUES (?,?) ON DUPLICATE KEY UPDATE v=VALUES(v)', [$k, $v]);
}
function ago(?string $dt): string
{
    if (!$dt) return 'belum pernah';
    $s = max(0, time() - strtotime($dt));
    if ($s < 60) return 'baru saja';
    if ($s < 3600) return floor($s / 60) . ' menit lalu';
    if ($s < 86400) return floor($s / 3600) . ' jam lalu';
    return floor($s / 86400) . ' hari lalu';
}
function tanggal(string $d): string
{
    $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $t = strtotime($d);
    return date('j', $t) . ' ' . $b[(int)date('n', $t)] . ' ' . date('Y', $t);
}
require __DIR__ . '/icons.php';
require __DIR__ . '/layout.php';
