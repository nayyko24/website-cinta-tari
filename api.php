<?php
require __DIR__ . '/includes/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

function out(array $d = [], int $code = 200): never
{
    http_response_code($code);
    echo json_encode(['ok' => $code < 400] + $d, JSON_UNESCAPED_UNICODE);
    exit;
}
function fail(string $msg, int $code = 422): never { out(['error' => $msg], $code); }
function str(string $k, int $max): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Metode tidak diizinkan', 405);
$u = me() ?? fail('Silakan masuk lagi', 401);
if (!csrf_ok()) fail('Sesi kedaluwarsa, muat ulang halaman', 419);
$uid = (int)$u['id'];
q('UPDATE users SET last_seen=NOW() WHERE id=?', [$uid]);

const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif', 'video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
$tmpDir = STORAGE . '/tmp';
if (!is_dir($tmpDir)) mkdir($tmpDir, 0750, true);

function post_id(): int
{
    $id = (int)($_POST['post'] ?? 0);
    if (!q('SELECT 1 FROM posts WHERE id=?', [$id])->fetchColumn()) fail('Kenangan tidak ditemukan', 404);
    return $id;
}

switch ($_POST['action'] ?? '') {
    case 'ping':
        $p = partner();
        $ids = array_slice(array_filter(array_map('intval', explode(',', (string)($_POST['ids'] ?? '')))), 0, 20);
        $stats = [];
        if ($ids) {
            $in = implode(',', $ids); // aman: semua sudah di-cast ke integer
            foreach (q("SELECT p.id, (SELECT COUNT(*) FROM likes l WHERE l.post_id=p.id) likes,
                        (SELECT COUNT(*) FROM comments c WHERE c.post_id=p.id) comments FROM posts p WHERE p.id IN ($in)") as $r) $stats[$r['id']] = $r;
        }
        out([
            'partner' => $p ? ['id' => (int)$p['id'], 'online' => (bool)$p['online'], 'seen' => ago($p['last_seen'])] : null,
            'stats' => $stats,
            'latest' => (int)q('SELECT COALESCE(MAX(id),0) FROM posts')->fetchColumn(),
        ]);

    case 'chunk': // unggah per potongan agar tidak terbentur batas upload hosting
        $id = (string)($_POST['upload'] ?? '');
        if (!preg_match('/^[a-f0-9]{32}$/', $id)) fail('Unggahan tidak valid');
        $f = $_FILES['chunk'] ?? null;
        if (!$f || $f['error'] !== UPLOAD_ERR_OK) fail('Potongan file gagal diunggah');
        foreach (glob("$tmpDir/*.part") as $old) if (filemtime($old) < time() - 86400) @unlink($old);
        $part = "$tmpDir/{$uid}_$id.part";
        $offset = (int)($_POST['offset'] ?? -1);
        clearstatcache();
        if ($offset !== (is_file($part) && $offset > 0 ? filesize($part) : 0)) fail('Urutan unggahan tidak cocok');
        if ($offset + $f['size'] > $CONFIG['max_file_mb'] * 1048576) { @unlink($part); fail('File terlalu besar'); }
        file_put_contents($part, file_get_contents($f['tmp_name']), $offset === 0 ? 0 : FILE_APPEND);
        out();

    case 'post':
        $uploads = array_slice(array_filter(explode(',', (string)($_POST['uploads'] ?? '')), fn($x) => preg_match('/^[a-f0-9]{32}$/', $x)), 0, 10);
        if (!$uploads) fail('Pilih minimal satu foto atau video');
        $date = DateTime::createFromFormat('!Y-m-d', (string)($_POST['memory_date'] ?? ''));
        if (!$date) fail('Tanggal tidak valid');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $files = [];
        foreach ($uploads as $id) {
            $part = "$tmpDir/{$uid}_$id.part";
            if (!is_file($part)) fail('File belum selesai diunggah');
            $mime = $finfo->file($part);
            if (!isset(TYPES[$mime])) { @unlink($part); fail('Format file tidak didukung'); }
            $files[] = [$part, $mime, bin2hex(random_bytes(20)) . '.' . TYPES[$mime]];
        }
        db()->beginTransaction();
        q('INSERT INTO posts (user_id,title,caption,memory_date) VALUES (?,?,?,?)', [$uid, str('title', 120), str('caption', 3000), $date->format('Y-m-d')]);
        $pid = (int)db()->lastInsertId();
        foreach ($files as [$part, $mime, $name]) {
            if (!rename($part, STORAGE . "/$name")) { db()->rollBack(); fail('Folder storage tidak bisa ditulis', 500); }
            q('INSERT INTO media (post_id,file,mime) VALUES (?,?,?)', [$pid, $name, $mime]);
        }
        db()->commit();
        out(['id' => $pid]);

    case 'like':
        $pid = post_id();
        $del = q('DELETE FROM likes WHERE post_id=? AND user_id=?', [$pid, $uid])->rowCount();
        if (!$del) q('INSERT IGNORE INTO likes (post_id,user_id) VALUES (?,?)', [$pid, $uid]);
        out(['liked' => !$del, 'count' => (int)q('SELECT COUNT(*) FROM likes WHERE post_id=?', [$pid])->fetchColumn()]);

    case 'comment':
        $pid = post_id();
        $body = str('body', 1000);
        if ($body === '') fail('Komentar kosong');
        q('INSERT INTO comments (post_id,user_id,body) VALUES (?,?,?)', [$pid, $uid, $body]);
        out(['name' => $u['name'], 'body' => $body]);

    case 'delete':
        $pid = post_id();
        if (!q('SELECT 1 FROM posts WHERE id=? AND user_id=?', [$pid, $uid])->fetchColumn()) fail('Hanya pengunggah yang bisa menghapus', 403);
        foreach (q('SELECT file FROM media WHERE post_id=?', [$pid])->fetchAll() as $m) @unlink(STORAGE . '/' . basename($m['file']));
        q('DELETE FROM posts WHERE id=?', [$pid]);
        out();

    case 'prefs':
        if (isset($_POST['theme']) && isset(THEMES[$_POST['theme']])) q('UPDATE users SET theme=? WHERE id=?', [$_POST['theme'], $uid]);
        foreach (['dark', 'effects'] as $k) if (isset($_POST[$k])) q("UPDATE users SET $k=? WHERE id=?", [$_POST[$k] === '1' ? 1 : 0, $uid]);
        out();

    case 'profile':
        $name = str('name', 50);
        if ($name === '') fail('Nama tidak boleh kosong');
        $f = $_FILES['avatar'] ?? null;
        if ($f && $f['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($f['error'] !== UPLOAD_ERR_OK || $f['size'] > 5 * 1048576) fail('Foto profil terlalu besar untuk server');
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) fail('Foto profil harus JPG, PNG, atau WEBP');
            $file = bin2hex(random_bytes(20)) . '.' . TYPES[$mime];
            if (!move_uploaded_file($f['tmp_name'], STORAGE . "/$file")) fail('Folder storage tidak bisa ditulis', 500);
            if ($u['avatar']) @unlink(STORAGE . '/' . basename($u['avatar']));
            q('UPDATE users SET avatar=? WHERE id=?', [$file, $uid]);
        }
        q('UPDATE users SET name=?, mood=? WHERE id=?', [$name, str('mood', 100), $uid]);
        $since = (string)($_POST['since'] ?? '');
        if ($since === '' || DateTime::createFromFormat('!Y-m-d', $since)) set_setting('since', $since);
        out();

    case 'password':
        if (!password_verify((string)($_POST['old'] ?? ''), $u['password_hash'])) fail('Password lama salah');
        $new = (string)($_POST['new'] ?? '');
        if (strlen($new) < 8) fail('Password baru minimal 8 karakter');
        q('UPDATE users SET password_hash=? WHERE id=?', [password_hash($new, PASSWORD_DEFAULT), $uid]);
        session_regenerate_id(true);
        out();

    case 'chat':
        $ai = $CONFIG['ai'];
        if (trim($ai['api_key']) === '') fail('AI belum aktif: isi api_key di config.php');
        $text = str('message', 4000);
        if ($text === '') fail('Pesan kosong');
        session_write_close();
        $system = "Kamu Lumi, teman cerita yang hangat di website arsip cinta pribadi milik sepasang kekasih. Lawan bicaramu bernama {$u['name']}. "
            . "Jawab dalam bahasa yang dipakai pengguna (utamanya Indonesia), santai, tulus, ringkas, tanpa markdown. Dengarkan dulu sebelum memberi saran. "
            . "Jangan memihak secara buta saat ada konflik pasangan. Kamu AI, bukan psikolog; jangan berpura-pura jadi manusia. "
            . "Bila ada tanda ingin menyakiti diri, bunuh diri, atau kekerasan, tanggapi dengan serius dan lembut, dan ajak segera menghubungi 119 ext 8 (Healing119), "
            . "112 bila darurat, atau orang tepercaya di dekatnya.";
        $history = array_reverse(q('SELECT role, body FROM chats WHERE user_id=? ORDER BY id DESC LIMIT 20', [$uid])->fetchAll());
        $messages = [['role' => 'system', 'content' => $system]];
        foreach ($history as $h) $messages[] = ['role' => $h['role'], 'content' => $h['body']];
        $messages[] = ['role' => 'user', 'content' => $text];
        $ch = curl_init(rtrim($ai['base_url'], '/') . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $ai['api_key']],
            CURLOPT_POSTFIELDS => json_encode(['model' => $ai['model'], 'messages' => $messages]),
        ]);
        $res = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $reply = trim((string)(json_decode((string)$res, true)['choices'][0]['message']['content'] ?? ''));
        if ($code !== 200 || $reply === '') {
            error_log("AI error $code: " . substr((string)$res, 0, 500));
            $why = match (true) { $code === 429 => 'kuota API sedang habis', in_array($code, [401, 403]) => 'API key ditolak', $code === 404 => 'nama model tidak ditemukan', default => "kode $code" };
            fail("Lumi belum bisa menjawab ($why).", 502);
        }
        q("INSERT INTO chats (user_id,role,body) VALUES (?,'user',?), (?,'assistant',?)", [$uid, $text, $uid, $reply]);
        out(['reply' => $reply]);

    case 'clear_chat':
        q('DELETE FROM chats WHERE user_id=?', [$uid]);
        out();
}
fail('Aksi tidak dikenal', 404);
