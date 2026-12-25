<?php
function avatar(array $u, string $size = 'size-10', ?bool $online = null): string
{
    $img = $u['avatar']
        ? '<img src="media.php?a=' . (int)$u['id'] . '&v=' . e(substr($u['avatar'], 0, 8)) . '" alt="" class="' . $size . ' rounded-full object-cover">'
        : '<span class="' . $size . ' grid place-items-center rounded-full grad font-bold text-white">' . e(mb_strtoupper(mb_substr($u['name'], 0, 1))) . '</span>';
    $dot = $online === null ? '' : '<span data-dot="' . (int)$u['id'] . '" class="dot ' . ($online ? 'on' : '') . '"></span>';
    return '<span class="relative inline-block shrink-0 rounded-full ring-2 ring-white/70 dark:ring-white/15">' . $img . $dot . '</span>';
}

function page_head(string $title, ?array $u): void
{
    $theme = $u['theme'] ?? 'sakura';
    $dark = !empty($u['dark']);
    $fx = $u === null || !empty($u['effects']);
    $v = filemtime(__DIR__ . '/../assets/css/app.css');
    ?>
<!doctype html>
<html lang="id" data-theme="<?= e($theme) ?>" data-fx="<?= $fx ? '1' : '0' ?>" class="<?= $dark ? 'dark' : '' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<?php if ($u): ?><meta name="csrf" content="<?= e(csrf()) ?>"><?php endif ?>
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> · Andre &amp; Tari</title>
<link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'><text y='20' font-size='20'>💗</text></svg>">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css?v=<?= $v ?>">
</head>
<body class="min-h-dvh font-sans text-ink antialiased">
<div class="scene" aria-hidden="true"><i></i><i></i><i></i></div>
<canvas id="fx" aria-hidden="true"></canvas>
<div id="toast" class="toast" role="status"></div>
<?php
}

function layout_start(string $title, string $active): array
{
    $u = require_login();
    $p = partner();
    page_head($title, $u);
    $nav = ['beranda' => ['Beranda', 'home'], 'galeri' => ['Galeri', 'images'], 'curhat' => ['Teman AI', 'sparkles'], 'pengaturan' => ['Atur', 'settings']];
    ?>
<header class="sticky top-0 z-30 px-3 pt-3">
  <div class="glass mx-auto flex max-w-6xl items-center gap-3 rounded-full px-4 py-2">
    <a href="beranda.php" class="flex items-center gap-2 font-display text-xl font-bold">
      <span class="beat text-accent"><?= icon('heart', 'size-6 fill-current') ?></span><span class="grad-text max-sm:hidden">Andre &amp; Tari</span>
    </a>
    <nav class="mx-auto hidden gap-1 md:flex">
      <?php foreach ($nav as $k => [$label, $ic]): ?>
        <a href="<?= $k ?>.php" class="navlink <?= $active === $k ? 'active' : '' ?>"><?= icon($ic, 'size-4') ?><?= $label ?></a>
      <?php endforeach ?>
    </nav>
    <div class="ml-auto flex items-center gap-2 md:ml-0">
      <?php if ($p): ?>
        <div class="flex items-center gap-2 text-right text-xs leading-tight">
          <div><b class="block"><?= e($p['name']) ?></b><span id="partner-status" class="text-muted"><?= $p['online'] ? 'Online' : 'Offline · ' . e(ago($p['last_seen'])) ?></span></div>
          <?= avatar($p, 'size-9', (bool)$p['online']) ?>
        </div>
      <?php endif ?>
      <button class="iconbtn" data-action="dark" title="Mode gelap / terang" aria-label="Mode gelap atau terang"><span class="dark:hidden"><?= icon('moon') ?></span><span class="hidden dark:inline"><?= icon('sun') ?></span></button>
      <button class="iconbtn" data-action="themes" title="Ganti tema" aria-label="Ganti tema"><?= icon('palette') ?></button>
    </div>
  </div>
</header>
<div id="themes" class="glass panel" hidden>
  <p class="mb-3 font-display text-lg font-bold">Pilih suasana</p>
  <?php theme_picker($u['theme']) ?>
</div>
<nav class="glass fixed inset-x-3 bottom-3 z-30 flex justify-around rounded-3xl p-2 md:hidden" style="margin-bottom:env(safe-area-inset-bottom)">
  <?php foreach ($nav as $k => [$label, $ic]): ?>
    <a href="<?= $k ?>.php" class="navlink flex-col gap-0.5! text-[11px] <?= $active === $k ? 'active' : '' ?>"><?= icon($ic) ?><?= $label ?></a>
  <?php endforeach ?>
</nav>
<main class="relative z-10 mx-auto max-w-6xl px-3 pt-6 pb-28 md:pb-12">
<?php
    return [$u, $p];
}

function theme_picker(string $current): void
{
    echo '<div class="grid grid-cols-2 gap-2 sm:grid-cols-3">';
    foreach (THEMES as $k => [$label, $ic, $a, $b]) {
        echo '<button type="button" class="swatch ' . ($k === $current ? 'active' : '') . '" data-set-theme="' . $k . '" style="--a:' . $a . ';--b:' . $b . '">' . icon($ic, 'size-6') . '<span>' . $label . '</span></button>';
    }
    echo '</div>';
}

function layout_end(): void
{
    $v = filemtime(__DIR__ . '/../assets/js/app.js');
    echo '</main><div id="lightbox" class="lightbox" hidden></div><script src="assets/js/app.js?v=' . $v . '"></script></body></html>';
}

function post_card(array $post, array $media, array $comments, array $likers, array $u): void
{
    $liked = isset($likers[$u['id']]);
    $n = count($media);
    ?>
<article class="card tilt reveal overflow-hidden p-0" data-post="<?= (int)$post['id'] ?>">
  <header class="flex items-center gap-3 p-4">
    <?= avatar(['id' => $post['user_id'], 'name' => $post['name'], 'avatar' => $post['avatar']]) ?>
    <div class="min-w-0 flex-1 leading-tight">
      <b><?= e($post['name']) ?></b>
      <p class="flex items-center gap-1 text-xs text-muted"><?= icon('calendar-heart', 'size-3.5') ?><?= tanggal($post['memory_date']) ?></p>
    </div>
    <?php if ($post['user_id'] == $u['id']): ?>
      <button class="iconbtn" data-action="delete" title="Hapus kenangan" aria-label="Hapus kenangan"><?= icon('trash-2', 'size-4') ?></button>
    <?php endif ?>
  </header>
  <div class="media-strip <?= $n > 1 ? 'multi' : '' ?>">
    <?php foreach ($media as $m): $src = 'media.php?id=' . (int)$m['id']; ?>
      <div class="media-item">
        <?php if (str_starts_with($m['mime'], 'video/')): ?>
          <video src="<?= $src ?>#t=0.1" controls playsinline preload="metadata"></video>
        <?php else: ?>
          <img src="<?= $src ?>" alt="<?= e($post['title'] ?: 'Foto kenangan') ?>" loading="lazy" data-zoom>
        <?php endif ?>
      </div>
    <?php endforeach ?>
  </div>
  <div class="space-y-3 p-4">
    <div class="flex items-center gap-4">
      <button class="like <?= $liked ? 'on' : '' ?>" data-action="like" aria-pressed="<?= $liked ? 'true' : 'false' ?>" aria-label="Suka"><?= icon('heart', 'size-6') ?><span data-likes><?= count($likers) ?></span></button>
      <button class="flex items-center gap-1.5" data-action="focus-comment" aria-label="Komentar"><?= icon('message-circle', 'size-6') ?><span data-ccount><?= count($comments) ?></span></button>
      <?php if ($n > 1): ?><span class="ml-auto text-xs text-muted">Geser · <?= $n ?> media</span><?php endif ?>
    </div>
    <?php if ($post['title'] !== ''): ?><h3 class="font-display text-xl font-bold"><?= e($post['title']) ?></h3><?php endif ?>
    <?php if ($post['caption'] !== ''): ?><p class="break-words whitespace-pre-line"><?= e($post['caption']) ?></p><?php endif ?>
    <ul class="max-h-48 space-y-1.5 overflow-y-auto text-sm" data-comments>
      <?php foreach ($comments as $c): ?>
        <li class="bubble"><b><?= e($c['name']) ?></b> <?= e($c['body']) ?> <time class="text-xs text-muted"><?= e(ago($c['created_at'])) ?></time></li>
      <?php endforeach ?>
    </ul>
    <form class="flex gap-2" data-form="comment">
      <input class="input py-2!" name="body" maxlength="1000" placeholder="Tulis komentar manis…" aria-label="Komentar" required autocomplete="off">
      <button class="btn px-3!" aria-label="Kirim komentar"><?= icon('send', 'size-4') ?></button>
    </form>
  </div>
</article>
<?php
}
