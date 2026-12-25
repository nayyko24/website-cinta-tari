<?php
require __DIR__ . '/includes/bootstrap.php';

try {
    $count = (int)q('SELECT COUNT(*) FROM users')->fetchColumn();
} catch (PDOException) {
    $count = 0;
}
if ($count === 0) { header('Location: install.php'); exit; }
if (me()) { header('Location: beranda.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    q('DELETE FROM login_attempts WHERE at < NOW() - INTERVAL 15 MINUTE');
    if (!csrf_ok()) {
        $error = 'Sesi kedaluwarsa, silakan coba lagi.';
    } elseif ((int)q('SELECT COUNT(*) FROM login_attempts WHERE ip=?', [$ip])->fetchColumn() >= 8) {
        $error = 'Terlalu banyak percobaan. Tunggu 15 menit ya.';
    } else {
        $row = q('SELECT * FROM users WHERE username=?', [trim((string)($_POST['username'] ?? ''))])->fetch();
        if ($row && password_verify((string)($_POST['password'] ?? ''), $row['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = $row['id'];
            q('DELETE FROM login_attempts WHERE ip=?', [$ip]);
            header('Location: beranda.php');
            exit;
        }
        q('INSERT INTO login_attempts (ip) VALUES (?)', [$ip]);
        $error = 'Username atau password salah.';
    }
}
page_head('Masuk', null);
?>
<main class="relative z-10 grid min-h-dvh place-items-center px-4 py-10">
  <form method="post" class="card tilt reveal w-full max-w-sm space-y-4 p-8 text-center">
    <div class="beat mx-auto grid size-20 place-items-center rounded-full grad text-white shadow-glow"><?= icon('heart', 'size-10 fill-current') ?></div>
    <div>
      <h1 class="grad-text font-display text-4xl font-bold">Andre &amp; Tari</h1>
      <p class="mt-1 text-sm text-muted">Arsip cinta, hanya untuk kita berdua</p>
    </div>
    <?php if ($error): ?><p class="rounded-xl bg-red-500/15 p-2 text-sm text-red-700 dark:text-red-300" role="alert"><?= e($error) ?></p><?php endif ?>
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <label class="field"><?= icon('user') ?><input name="username" placeholder="Username" required autocomplete="username" autocapitalize="none"></label>
    <label class="field"><?= icon('lock') ?><input type="password" name="password" placeholder="Password" required autocomplete="current-password"></label>
    <button class="btn w-full py-3"><?= icon('sparkles') ?>Masuk ke dunia kita</button>
  </form>
</main>
<script src="assets/js/app.js"></script>
</body>
</html>
