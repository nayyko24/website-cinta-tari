<?php
require __DIR__ . '/includes/bootstrap.php';
[$u, $p] = layout_start('Beranda', 'beranda');

$page = max(1, (int)($_GET['hal'] ?? 1));
$per = 8;
$posts = q('SELECT p.*, u.name, u.avatar FROM posts p JOIN users u ON u.id=p.user_id ORDER BY p.memory_date DESC, p.id DESC LIMIT ' . ($per + 1) . ' OFFSET ' . (($page - 1) * $per))->fetchAll();
$more = count($posts) > $per;
$posts = array_slice($posts, 0, $per);
$since = setting('since');
$days = $since ? (new DateTime($since))->diff(new DateTime('today'))->days : null;
$total = q('SELECT COUNT(*) FROM posts')->fetchColumn();
?>
<section class="card reveal relative mb-6 overflow-hidden p-6 text-center sm:p-10">
  <div class="mb-4 flex items-center justify-center gap-4">
    <?= avatar($u, 'size-16 sm:size-20', true) ?>
    <span class="beat text-accent"><?= icon('heart', 'size-10 fill-current') ?></span>
    <?php if ($p) echo avatar($p, 'size-16 sm:size-20', (bool)$p['online']) ?>
  </div>
  <h1 class="font-display text-3xl font-bold sm:text-5xl"><span class="grad-text"><?= e($u['name']) ?> &amp; <?= e($p['name'] ?? '') ?></span></h1>
  <?php if ($days !== null): ?>
    <p class="mt-3 text-muted">sudah bersama selama</p>
    <p class="grad-text font-display text-6xl font-bold sm:text-7xl" data-count="<?= $days ?>"><?= $days ?></p>
    <p class="text-muted">hari, sejak <?= tanggal($since) ?></p>
  <?php else: ?>
    <p class="mt-3 text-muted">Isi tanggal jadian di <a class="underline" href="pengaturan.php">pengaturan</a> untuk menghitung hari bersama.</p>
  <?php endif ?>
  <p class="mt-4 text-sm text-muted"><?= (int)$total ?> kenangan tersimpan<?= $p && $p['mood'] !== '' ? ' · ' . e($p['name']) . ': “' . e($p['mood']) . '”' : '' ?></p>
</section>

<div class="mx-auto grid max-w-5xl items-start gap-6 lg:grid-cols-[360px_1fr]">
  <form id="composer" class="card space-y-3 p-5 lg:sticky lg:top-24">
    <h2 class="flex items-center gap-2 font-display text-xl font-bold"><?= icon('gift', 'size-5 text-accent') ?>Simpan kenangan</h2>
    <label class="drop" id="drop">
      <?= icon('upload-cloud', 'size-10 text-accent') ?>
      <b>Pilih atau seret foto / video</b>
      <span class="text-xs text-muted">JPG, PNG, WEBP, GIF, MP4, WEBM, MOV · maks <?= (int)$CONFIG['max_file_mb'] ?> MB · sampai 10 file</span>
      <input type="file" id="files" accept="image/jpeg,image/png,image/webp,image/gif,video/mp4,video/webm,video/quicktime" multiple class="sr-only">
    </label>
    <div id="previews" class="grid grid-cols-4 gap-2"></div>
    <input class="input" name="title" maxlength="120" placeholder="Judul kenangan">
    <textarea class="input" name="caption" rows="3" maxlength="3000" placeholder="Ceritakan momennya…"></textarea>
    <label class="block text-sm text-muted">Tanggal momen<input class="input mt-1" type="date" name="memory_date" value="<?= date('Y-m-d') ?>" required></label>
    <div class="progress" hidden><i id="bar"></i></div>
    <button class="btn w-full py-3" id="save"><?= icon('heart') ?>Simpan ke arsip</button>
  </form>

  <div class="min-w-0 space-y-6">
    <button id="newpost" class="btn w-full" hidden onclick="location.href='beranda.php'"><?= icon('sparkles') ?>Ada kenangan baru, lihat</button>
    <?php if (!$posts): ?>
      <div class="card p-10 text-center">
        <span class="float inline-block text-accent"><?= icon('camera', 'size-14') ?></span>
        <p class="mt-3 font-display text-2xl font-bold">Cerita kita dimulai di sini</p>
        <p class="text-muted">Unggah foto atau video pertama kalian.</p>
      </div>
    <?php else:
        $ids = array_column($posts, 'id');
        $in = implode(',', array_fill(0, count($ids), '?'));
        $media = $comments = $likes = [];
        foreach (q("SELECT * FROM media WHERE post_id IN ($in) ORDER BY id", $ids) as $m) $media[$m['post_id']][] = $m;
        foreach (q("SELECT c.*, u.name FROM comments c JOIN users u ON u.id=c.user_id WHERE post_id IN ($in) ORDER BY c.id", $ids) as $c) $comments[$c['post_id']][] = $c;
        foreach (q("SELECT * FROM likes WHERE post_id IN ($in)", $ids) as $l) $likes[$l['post_id']][$l['user_id']] = true;
        foreach ($posts as $post) post_card($post, $media[$post['id']] ?? [], $comments[$post['id']] ?? [], $likes[$post['id']] ?? [], $u);
    endif ?>
    <div class="flex justify-between">
      <?php if ($page > 1): ?><a class="btn" href="?hal=<?= $page - 1 ?>"><?= icon('chevron-left') ?>Lebih baru</a><?php else: ?><span></span><?php endif ?>
      <?php if ($more): ?><a class="btn" href="?hal=<?= $page + 1 ?>">Lebih lama<?= icon('chevron-right') ?></a><?php endif ?>
    </div>
  </div>
</div>
<?php layout_end();
