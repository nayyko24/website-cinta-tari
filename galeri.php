<?php
require __DIR__ . '/includes/bootstrap.php';
layout_start('Galeri', 'galeri');
$items = q('SELECT m.id, m.mime, p.title, p.memory_date FROM media m JOIN posts p ON p.id=m.post_id ORDER BY p.memory_date DESC, m.id DESC')->fetchAll();
?>
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
  <div><h1 class="grad-text font-display text-4xl font-bold">Galeri Kita</h1><p class="text-muted"><?= count($items) ?> foto &amp; video</p></div>
  <div class="glass flex gap-1 rounded-full p-1">
    <button class="navlink active" data-filter="all"><?= icon('images', 'size-4') ?>Semua</button>
    <button class="navlink" data-filter="image"><?= icon('image', 'size-4') ?>Foto</button>
    <button class="navlink" data-filter="video"><?= icon('video', 'size-4') ?>Video</button>
  </div>
</div>
<?php if (!$items): ?><div class="card p-10 text-center text-muted">Belum ada foto atau video. <a class="underline" href="beranda.php">Unggah yang pertama</a>.</div><?php endif ?>
<div class="columns-2 gap-3 md:columns-3 lg:columns-4">
  <?php foreach ($items as $m): $video = str_starts_with($m['mime'], 'video/'); $src = 'media.php?id=' . (int)$m['id']; ?>
    <button type="button" class="tile reveal tilt" data-type="<?= $video ? 'video' : 'image' ?>" data-open="<?= $src ?>">
      <?php if ($video): ?>
        <video src="<?= $src ?>#t=0.1" muted playsinline preload="metadata"></video><span class="playbadge"><?= icon('play', 'size-6 fill-current') ?></span>
      <?php else: ?>
        <img src="<?= $src ?>" alt="<?= e($m['title'] ?: 'Foto kenangan') ?>" loading="lazy">
      <?php endif ?>
      <span class="caption"><b><?= e($m['title']) ?></b><small><?= tanggal($m['memory_date']) ?></small></span>
    </button>
  <?php endforeach ?>
</div>
<?php layout_end();
