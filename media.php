<?php
// Foto/video hanya bisa dibuka setelah login.
require __DIR__ . '/includes/bootstrap.php';
if (!me()) { http_response_code(403); exit; }

if (isset($_GET['a'])) {
    $file = q('SELECT avatar FROM users WHERE id=?', [(int)$_GET['a']])->fetchColumn();
    $mime = null;
} else {
    $row = q('SELECT file, mime FROM media WHERE id=?', [(int)($_GET['id'] ?? 0)])->fetch();
    $file = $row['file'] ?? null;
    $mime = $row['mime'] ?? null;
}
session_write_close();
$path = $file ? STORAGE . '/' . basename($file) : '';
if (!$file || !is_file($path)) { http_response_code(404); exit; }

$size = filesize($path);
$start = 0;
$end = $size - 1;
header('Content-Type: ' . ($mime ?? mime_content_type($path)));
header('Accept-Ranges: bytes');
header('Cache-Control: private, max-age=604800');
header_remove('Pragma');
header_remove('Expires');
// Range diperlukan agar video bisa digeser (terutama di iPhone).
if (preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'] ?? '', $m) && ($m[1] !== '' || $m[2] !== '')) {
    if ($m[1] === '') {
        $start = max(0, $size - (int)$m[2]);
    } else {
        $start = (int)$m[1];
        if ($m[2] !== '') $end = min($end, (int)$m[2]);
    }
    if ($start > $end) { http_response_code(416); header("Content-Range: bytes */$size"); exit; }
    http_response_code(206);
    header("Content-Range: bytes $start-$end/$size");
}
$left = $end - $start + 1;
header('Content-Length: ' . $left);
while (ob_get_level()) ob_end_clean();
$f = fopen($path, 'rb');
fseek($f, $start);
while ($left > 0 && !feof($f) && !connection_aborted()) {
    $buf = fread($f, min(262144, $left));
    $left -= strlen($buf);
    echo $buf;
    flush();
}
fclose($f);
