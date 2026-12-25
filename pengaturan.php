<?php
require __DIR__ . '/includes/bootstrap.php';
[$u] = layout_start('Pengaturan', 'pengaturan');
?>
<h1 class="grad-text mb-6 font-display text-4xl font-bold">Atur sesuai selera</h1>
<div class="grid items-start gap-6 lg:grid-cols-2">
  <section class="card space-y-4 p-6 lg:col-span-2">
    <h2 class="flex items-center gap-2 font-display text-xl font-bold"><?= icon('palette', 'size-5 text-accent') ?>Tema &amp; tampilan</h2>
    <p class="text-sm text-muted">Hanya berlaku untuk akunmu.</p>
    <?php theme_picker($u['theme']) ?>
    <div class="flex flex-wrap gap-3">
      <button class="btn" data-action="dark"><?= icon('moon') ?>Mode gelap / terang</button>
      <button class="btn" data-action="effects"><?= icon('sparkles') ?>Efek bergerak: <span id="fxlabel"><?= $u['effects'] ? 'aktif' : 'mati' ?></span></button>
    </div>
  </section>
  <form class="card space-y-3 p-6" data-form="profile" enctype="multipart/form-data">
    <h2 class="font-display text-xl font-bold">Profil</h2>
    <div class="flex items-center gap-4"><?= avatar($u, 'size-16') ?><label class="text-sm">Foto profil (maks 5 MB)<input class="input mt-1" type="file" name="avatar" accept="image/jpeg,image/png,image/webp"></label></div>
    <label class="block text-sm">Nama<input class="input mt-1" name="name" value="<?= e($u['name']) ?>" maxlength="50" required></label>
    <label class="block text-sm">Status hati hari ini<input class="input mt-1" name="mood" value="<?= e($u['mood']) ?>" maxlength="100" placeholder="Lagi kangen…"></label>
    <label class="block text-sm">Tanggal jadian (bersama)<input class="input mt-1" type="date" name="since" value="<?= e(setting('since')) ?>" max="<?= date('Y-m-d') ?>"></label>
    <button class="btn w-full"><?= icon('check') ?>Simpan profil</button>
  </form>
  <div class="space-y-6">
    <form class="card space-y-3 p-6" data-form="password">
      <h2 class="font-display text-xl font-bold">Ganti password</h2>
      <input class="input" type="password" name="old" placeholder="Password lama" required autocomplete="current-password">
      <input class="input" type="password" name="new" placeholder="Password baru (min. 8)" minlength="8" required autocomplete="new-password">
      <button class="btn w-full"><?= icon('lock') ?>Ubah password</button>
    </form>
    <form method="post" action="logout.php" class="card p-6">
      <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
      <button class="btn w-full"><?= icon('log-out') ?>Keluar</button>
    </form>
  </div>
</div>
<?php layout_end();
