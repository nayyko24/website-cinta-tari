<?php
require __DIR__ . '/includes/bootstrap.php';

foreach (array_filter(array_map('trim', explode(';', file_get_contents(__DIR__ . '/database.sql')))) as $sql) {
    db()->exec($sql);
}
if ((int)q('SELECT COUNT(*) FROM users')->fetchColumn() > 0) { header('Location: index.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && csrf_ok()) {
    $users = [];
    foreach ([1, 2] as $i) {
        $users[] = [trim($_POST["name$i"] ?? ''), strtolower(trim($_POST["user$i"] ?? '')), (string)($_POST["pass$i"] ?? '')];
    }
    foreach ($users as [$n, $un, $pw]) {
        if ($n === '' || !preg_match('/^[a-z0-9_.]{3,30}$/', $un)) $error = 'Username 3–30 karakter: huruf kecil, angka, titik, atau garis bawah.';
        elseif (strlen($pw) < 8) $error = 'Password minimal 8 karakter.';
    }
    if (!$error && $users[0][1] === $users[1][1]) $error = 'Username keduanya harus berbeda.';
    if (!$error) {
        foreach ($users as $i => [$n, $un, $pw]) {
            q('INSERT INTO users (username,name,password_hash,theme) VALUES (?,?,?,?)', [$un, mb_substr($n, 0, 50), password_hash($pw, PASSWORD_DEFAULT), $i ? 'aurora' : 'sakura']);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['since'] ?? '')) set_setting('since', $_POST['since']);
        header('Location: index.php');
        exit;
    }
}
page_head('Pemasangan', null);
?>
<main class="relative z-10 grid min-h-dvh place-items-center px-4 py-10">
  <form method="post" class="card w-full max-w-2xl space-y-5 p-6 sm:p-8">
    <h1 class="grad-text text-center font-display text-3xl font-bold">Buat dua akun khusus</h1>
    <?php if ($error): ?><p class="rounded-xl bg-red-500/15 p-2 text-sm" role="alert"><?= e($error) ?></p><?php endif ?>
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <div class="grid gap-4 sm:grid-cols-2">
      <?php foreach ([1 => 'Andre', 2 => 'Tari'] as $i => $n): ?>
        <fieldset class="space-y-3">
          <legend class="mb-2 font-bold">Akun <?= $i ?></legend>
          <input class="input" name="name<?= $i ?>" value="<?= e($_POST["name$i"] ?? $n) ?>" placeholder="Nama" required>
          <input class="input" name="user<?= $i ?>" value="<?= e($_POST["user$i"] ?? strtolower($n)) ?>" placeholder="Username" required autocapitalize="none">
          <input class="input" type="password" name="pass<?= $i ?>" placeholder="Password (min. 8)" minlength="8" required autocomplete="new-password">
        </fieldset>
      <?php endforeach ?>
    </div>
    <label class="block text-sm">Tanggal jadian (opsional)<input class="input mt-1" type="date" name="since"></label>
    <button class="btn w-full py-3"><?= icon('check') ?>Pasang website</button>
  </form>
</main>
<script src="assets/js/app.js"></script>
</body>
</html>
