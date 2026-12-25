<?php
require __DIR__ . '/includes/bootstrap.php';
[$u] = layout_start('Teman AI', 'curhat');
$msgs = array_reverse(q('SELECT * FROM chats WHERE user_id=? ORDER BY id DESC LIMIT 100', [$u['id']])->fetchAll());
$ready = trim($CONFIG['ai']['api_key']) !== '';
?>
<section class="card mx-auto flex h-[calc(100dvh-190px)] max-w-3xl flex-col overflow-hidden p-0 md:h-[calc(100dvh-140px)]">
  <header class="flex items-center gap-3 border-b border-line p-4">
    <span class="float grid size-11 place-items-center rounded-2xl grad text-white shadow-glow"><?= icon('bot', 'size-6') ?></span>
    <div class="flex-1 leading-tight">
      <h1 class="font-display text-xl font-bold">Lumi, teman ceritamu</h1>
      <p class="flex items-center gap-1 text-xs text-muted"><?= icon('lock', 'size-3') ?>Tidak terlihat oleh pasanganmu · dijawab oleh layanan AI pihak ketiga</p>
    </div>
    <button class="iconbtn" data-action="clear-chat" title="Hapus percakapan" aria-label="Hapus percakapan"><?= icon('eraser') ?></button>
  </header>
  <div id="chat" class="flex-1 space-y-3 overflow-y-auto p-4">
    <div class="msg ai">Hai <?= e($u['name']) ?>! Aku Lumi. Mau cerita, curhat, tanya sesuatu, atau cari ide kencan?</div>
    <?php foreach ($msgs as $m): ?><div class="msg <?= $m['role'] === 'user' ? 'me' : 'ai' ?>"><?= e($m['body']) ?></div><?php endforeach ?>
    <?php if (!$ready): ?><div class="msg ai">Lumi belum aktif. Isi <b>api_key</b> di file <b>config.php</b> dulu ya.</div><?php endif ?>
  </div>
  <div class="flex gap-2 overflow-x-auto px-4 pb-2">
    <?php foreach ([['smile', 'Aku mau curhat'], ['gift', 'Beri ide kencan hemat'], ['mail-open', 'Bantu tulis surat cinta'], ['wand-2', 'Kasih pertanyaan seru untuk kami berdua']] as [$ic, $t]): ?>
      <button type="button" class="chip" data-prompt="<?= $t ?>"><?= icon($ic, 'size-4') ?><?= $t ?></button>
    <?php endforeach ?>
  </div>
  <form id="chatform" class="flex gap-2 p-4 pt-1">
    <textarea class="input max-h-32 resize-none" name="message" rows="1" maxlength="4000" placeholder="Ketik di sini…" aria-label="Pesan" required></textarea>
    <button class="btn" aria-label="Kirim"><?= icon('send') ?></button>
  </form>
</section>
<?php layout_end();
