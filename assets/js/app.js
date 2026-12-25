(() => {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => [...r.querySelectorAll(s)];
  const root = document.documentElement;
  const token = $('meta[name=csrf]')?.content;
  const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const motion = () => root.dataset.fx === '1' && !reduced;

  function toast(msg) {
    const t = $('#toast');
    t.textContent = msg;
    t.classList.add('show');
    clearTimeout(t.timer);
    t.timer = setTimeout(() => t.classList.remove('show'), 3500);
  }

  async function api(action, data = {}) {
    const body = data instanceof FormData ? data : new FormData();
    if (!(data instanceof FormData)) Object.entries(data).forEach(([k, v]) => body.append(k, v));
    body.set('action', action);
    const res = await fetch('api.php', { method: 'POST', headers: { 'X-CSRF': token }, body });
    if (res.status === 401) { location.href = 'index.php'; throw new Error('Silakan masuk lagi'); }
    const json = await res.json().catch(() => ({ ok: false, error: 'Server bermasalah' }));
    if (!json.ok) throw new Error(json.error);
    return json;
  }
  const run = fn => fn().catch(e => toast(e.message));

  /* ---------- Latar bergerak per tema (canvas) ---------- */
  const canvas = $('#fx'), ctx = canvas.getContext('2d');
  let W, H, parts = [], bolt = null, raf = 0, frame = 0;
  const rnd = (a, b) => a + Math.random() * (b - a);
  const COUNT = { sakura: 34, aurora: 70, fire: 80, lightning: 110, pantai: 30 };

  function particle(fresh) {
    return { x: rnd(0, W), y: fresh ? rnd(0, H) : null, r: rnd(.4, 1), s: rnd(.4, 1.4), a: rnd(0, 6.28), v: rnd(-.03, .03) };
  }
  function resize() {
    const d = Math.min(devicePixelRatio || 1, 2);
    W = canvas.clientWidth; H = canvas.clientHeight;
    canvas.width = W * d; canvas.height = H * d;
    ctx.setTransform(d, 0, 0, d, 0, 0);
    reset();
  }
  function reset() {
    const n = Math.round(COUNT[root.dataset.theme] * (W < 640 ? .55 : 1));
    parts = Array.from({ length: n }, () => particle(true));
    bolt = null;
  }
  function wrap(p, up) {
    if (up && p.y < -20) { Object.assign(p, particle(false)); p.y = H + 20; }
    if (!up && p.y > H + 20) { Object.assign(p, particle(false)); p.y = -20; }
  }
  const scenes = {
    sakura(dark) {
      for (const p of parts) {
        p.y += p.s; p.x += Math.sin(p.a += .015) * .9 + .25; wrap(p);
        ctx.save(); ctx.translate(p.x % (W + 20), p.y); ctx.rotate(p.a); ctx.scale(1, Math.abs(Math.cos(p.a * 1.4)) * .7 + .3);
        ctx.fillStyle = dark ? 'rgba(249,168,212,.75)' : 'rgba(236,72,153,.55)';
        const r = 5 + p.r * 7;
        ctx.beginPath(); ctx.moveTo(0, -r);
        ctx.bezierCurveTo(r, -r * .8, r * .8, r * .7, 0, r);
        ctx.bezierCurveTo(-r * .8, r * .7, -r, -r * .8, 0, -r);
        ctx.fill(); ctx.restore();
      }
    },
    aurora(dark) {
      ['52,211,153', '139,92,246', '34,211,238'].forEach((c, i) => {
        const g = ctx.createLinearGradient(0, 0, 0, H * .75);
        g.addColorStop(0, `rgba(${c},0)`); g.addColorStop(.45, `rgba(${c},${dark ? .22 : .16})`); g.addColorStop(1, `rgba(${c},0)`);
        ctx.fillStyle = g; ctx.beginPath(); ctx.moveTo(0, 0);
        for (let x = 0; x <= W + 30; x += 30) ctx.lineTo(x, H * (.3 + i * .09) + Math.sin(x * .004 + frame * .008 + i * 2) * 90 + Math.sin(x * .011 - frame * .012) * 35);
        ctx.lineTo(W, 0); ctx.fill();
      });
      for (const p of parts) {
        ctx.fillStyle = `rgba(${dark ? '255,255,255' : '91,33,182'},${.2 + Math.abs(Math.sin(p.a += .02)) * .6})`;
        ctx.beginPath(); ctx.arc(p.x, p.y, p.r * 1.8, 0, 6.28); ctx.fill();
      }
    },
    fire(dark) {
      const g = ctx.createLinearGradient(0, H, 0, H * .6);
      g.addColorStop(0, `rgba(249,115,22,${(dark ? .4 : .25) + Math.sin(frame * .07) * .05})`); g.addColorStop(1, 'rgba(249,115,22,0)');
      ctx.fillStyle = g; ctx.fillRect(0, H * .6, W, H * .4);
      for (const p of parts) {
        p.y -= p.s * 1.5; p.x += Math.sin(p.a += .04) * .7; wrap(p, true);
        const life = Math.max(0, Math.min(1, p.y / H));
        ctx.fillStyle = `rgba(${dark ? '255' : '234'},${Math.round(80 + life * 130)},20,${.15 + life * .7})`;
        ctx.beginPath(); ctx.arc(p.x, p.y, 1 + p.r * 3 * life, 0, 6.28); ctx.fill();
      }
    },
    lightning(dark) {
      ctx.strokeStyle = dark ? 'rgba(186,230,253,.35)' : 'rgba(79,70,229,.25)'; ctx.lineWidth = 1;
      ctx.beginPath();
      for (const p of parts) {
        p.y += p.s * 8; p.x -= p.s; wrap(p);
        ctx.moveTo(p.x, p.y); ctx.lineTo(p.x - 2, p.y + 10 + p.r * 10);
      }
      ctx.stroke();
      // kilat berjarak beberapa detik, tanpa kedipan satu layar penuh
      if (!bolt && Math.random() < .007) {
        let x = rnd(W * .1, W * .9), y = 0; const pts = [[x, y]];
        while (y < H * .7) pts.push([x += rnd(-40, 40), y += rnd(20, 55)]);
        bolt = { pts, life: 1 };
      }
      if (bolt) {
        ctx.save(); ctx.shadowColor = '#38bdf8'; ctx.shadowBlur = 24; ctx.lineWidth = 2.5;
        ctx.strokeStyle = dark ? `rgba(224,242,254,${bolt.life})` : `rgba(79,70,229,${bolt.life * .8})`;
        ctx.beginPath(); bolt.pts.forEach(([x, y], i) => i ? ctx.lineTo(x, y) : ctx.moveTo(x, y)); ctx.stroke(); ctx.restore();
        if ((bolt.life -= .04) <= 0) bolt = null;
      }
    },
    pantai(dark) {
      const sx = W * .85, sy = H * .18, r = 46 + Math.sin(frame * .02) * 4;
      const g = ctx.createRadialGradient(sx, sy, 0, sx, sy, r * 3);
      g.addColorStop(0, dark ? 'rgba(254,249,195,.8)' : 'rgba(251,191,36,.75)'); g.addColorStop(.3, dark ? 'rgba(254,249,195,.25)' : 'rgba(251,191,36,.3)'); g.addColorStop(1, 'rgba(251,191,36,0)');
      ctx.fillStyle = g; ctx.fillRect(sx - r * 3, sy - r * 3, r * 6, r * 6);
      ['rgba(34,211,238,.22)', 'rgba(14,165,233,.2)', 'rgba(8,145,178,.26)'].forEach((c, i) => {
        ctx.fillStyle = c; ctx.beginPath(); ctx.moveTo(0, H);
        for (let x = 0; x <= W + 20; x += 20) ctx.lineTo(x, H - 110 + i * 32 + Math.sin(x * .008 + frame * (.02 + i * .006) + i) * 18);
        ctx.lineTo(W, H); ctx.fill();
      });
      ctx.strokeStyle = dark ? 'rgba(165,243,252,.45)' : 'rgba(8,145,178,.35)'; ctx.lineWidth = 1.2;
      for (const p of parts) {
        p.y -= p.s * .5; p.x += Math.sin(p.a += .02) * .4; wrap(p, true);
        ctx.beginPath(); ctx.arc(p.x, p.y, 2 + p.r * 6, 0, 6.28); ctx.stroke();
      }
    },
  };
  function loop() {
    frame++;
    ctx.clearRect(0, 0, W, H);
    scenes[root.dataset.theme](root.classList.contains('dark'));
    raf = requestAnimationFrame(loop);
  }
  function startFx() {
    cancelAnimationFrame(raf);
    if (motion() && !document.hidden) loop();
  }
  addEventListener('resize', () => { if (canvas.clientWidth !== W || Math.abs(canvas.clientHeight - H) > 120) resize(); });
  document.addEventListener('visibilitychange', startFx);
  canvas.style.display = '';
  resize(); startFx();

  /* ---------- Efek sentuhan ---------- */
  function hearts(x, y, n = 12) {
    if (!motion()) return;
    for (let i = 0; i < n; i++) {
      const s = document.createElement('span');
      s.className = 'burst';
      s.textContent = '♥';
      s.style.cssText = `left:${x}px;top:${y}px;font-size:${rnd(12, 28)}px;--dx:${rnd(-90, 90)}px;--dy:${rnd(-130, 40)}px`;
      document.body.append(s);
      setTimeout(() => s.remove(), 900);
    }
  }
  let lastSpark = 0;
  document.addEventListener('pointerdown', e => {
    if (!motion()) return;
    const b = e.target.closest('.btn, .swatch, .navlink, .chip');
    if (b) {
      const r = b.getBoundingClientRect(), s = document.createElement('span'), d = Math.max(r.width, r.height) / 2;
      s.className = 'ripple';
      s.style.cssText = `width:${d}px;height:${d}px;left:${e.clientX - r.left - d / 2}px;top:${e.clientY - r.top - d / 2}px`;
      if (getComputedStyle(b).position === 'static') b.style.position = 'relative';
      b.style.overflow = 'hidden';
      b.append(s);
      setTimeout(() => s.remove(), 600);
    } else if (!e.target.closest('input, textarea, button, a, video, label')) {
      hearts(e.clientX, e.clientY, 3);
    }
  });
  document.addEventListener('pointermove', e => {
    const card = e.target.closest('.card, .tilt');
    if (card) {
      const r = card.getBoundingClientRect(), x = e.clientX - r.left, y = e.clientY - r.top;
      card.style.setProperty('--mx', x + 'px');
      card.style.setProperty('--my', y + 'px');
      if (motion() && e.pointerType === 'mouse' && card.classList.contains('tilt') && r.height < 700) {
        card.style.setProperty('--ry', ((x / r.width - .5) * 4) + 'deg');
        card.style.setProperty('--rx', ((.5 - y / r.height) * 4) + 'deg');
      }
    }
    if (motion() && e.pointerType === 'mouse' && performance.now() - lastSpark > 70) {
      lastSpark = performance.now();
      const s = document.createElement('span');
      s.className = 'burst';
      s.textContent = '✦';
      s.style.cssText = `left:${e.clientX}px;top:${e.clientY}px;font-size:10px;color:var(--b);--dx:${rnd(-16, 16)}px;--dy:${rnd(8, 30)}px`;
      document.body.append(s);
      setTimeout(() => s.remove(), 900);
    }
  }, { passive: true });
  document.addEventListener('pointerout', e => {
    const card = e.target.closest('.tilt');
    if (card && !card.contains(e.relatedTarget)) { card.style.removeProperty('--rx'); card.style.removeProperty('--ry'); }
  });
  // Animasi masuk tidak boleh menimpa efek tilt setelah selesai
  document.addEventListener('animationend', e => { if (e.target.classList.contains('reveal')) e.target.classList.remove('reveal'); });

  if (!token) return;

  /* ---------- Lightbox ---------- */
  const lightbox = $('#lightbox');
  function openMedia(src, video) {
    if (!lightbox) return;
    const el = document.createElement(video ? 'video' : 'img');
    el.src = src;
    if (video) { el.controls = el.autoplay = el.playsInline = true; }
    const x = document.createElement('button');
    x.textContent = '×'; x.setAttribute('aria-label', 'Tutup');
    lightbox.replaceChildren(el, x);
    lightbox.hidden = false;
    x.focus();
  }
  const closeMedia = () => { if (lightbox) { lightbox.hidden = true; lightbox.replaceChildren(); } };
  addEventListener('keydown', e => { if (e.key === 'Escape') { closeMedia(); const t = $('#themes'); if (t) t.hidden = true; } });

  async function like(card, x, y) {
    const r = await api('like', { post: card.dataset.post });
    const b = $('[data-action=like]', card);
    b.classList.toggle('on', r.liked);
    b.setAttribute('aria-pressed', r.liked);
    $('[data-likes]', card).textContent = r.count;
    if (r.liked) hearts(x, y, 16);
  }
  // ketuk dua kali pada foto = suka
  document.addEventListener('dblclick', e => {
    const img = e.target.closest('.media-item img');
    if (!img) return;
    clearTimeout(img.zoomTimer);
    const card = img.closest('[data-post]');
    if ($('.like', card).classList.contains('on')) hearts(e.clientX, e.clientY, 16);
    else run(() => like(card, e.clientX, e.clientY));
  });

  document.addEventListener('click', e => {
    if (lightbox && !lightbox.hidden && (e.target === lightbox || e.target.closest('#lightbox button'))) return closeMedia();

    const zoom = e.target.closest('[data-zoom]');
    if (zoom) {
      clearTimeout(zoom.zoomTimer);
      if (e.detail === 1) zoom.zoomTimer = setTimeout(() => openMedia(zoom.src, false), 280);
      return;
    }
    const tile = e.target.closest('[data-open]');
    if (tile) return openMedia(tile.dataset.open, tile.dataset.type === 'video');

    const filter = e.target.closest('[data-filter]');
    if (filter) {
      $$('[data-filter]').forEach(b => b.classList.toggle('active', b === filter));
      $$('.tile').forEach(t => t.hidden = filter.dataset.filter !== 'all' && t.dataset.type !== filter.dataset.filter);
      return;
    }
    const theme = e.target.closest('[data-set-theme]');
    if (theme) {
      root.dataset.theme = theme.dataset.setTheme;
      $$('[data-set-theme]').forEach(b => b.classList.toggle('active', b.dataset.setTheme === root.dataset.theme));
      reset(); startFx(); hearts(e.clientX, e.clientY, 10);
      return run(() => api('prefs', { theme: root.dataset.theme }));
    }
    const prompt = e.target.closest('[data-prompt]');
    if (prompt) { const f = $('#chatform'); f.message.value = prompt.dataset.prompt; return f.requestSubmit(); }

    const panel = $('#themes');
    const action = e.target.closest('[data-action]')?.dataset.action;
    if (panel && !panel.hidden && !panel.contains(e.target) && action !== 'themes') panel.hidden = true;
    if (!action) return;
    const card = e.target.closest('[data-post]');

    if (action === 'themes') panel.hidden = !panel.hidden;
    if (action === 'dark') {
      const apply = () => root.classList.toggle('dark');
      if (document.startViewTransition && motion()) document.startViewTransition(apply).updateCallbackDone.then(save);
      else { apply(); save(); }
      function save() { run(() => api('prefs', { dark: root.classList.contains('dark') ? 1 : 0 })); }
    }
    if (action === 'effects') {
      root.dataset.fx = root.dataset.fx === '1' ? '0' : '1';
      $('#fxlabel').textContent = root.dataset.fx === '1' ? 'aktif' : 'mati';
      ctx.clearRect(0, 0, W, H);
      if (root.dataset.fx === '1') resize();
      startFx();
      run(() => api('prefs', { effects: root.dataset.fx }));
    }
    if (action === 'like') run(() => like(card, e.clientX, e.clientY));
    if (action === 'focus-comment') $('input[name=body]', card).focus();
    if (action === 'delete' && confirm('Hapus kenangan ini beserta foto/videonya?')) {
      run(async () => { await api('delete', { post: card.dataset.post }); card.remove(); toast('Kenangan dihapus'); });
    }
    if (action === 'clear-chat' && confirm('Hapus semua percakapanmu dengan Lumi?')) {
      run(async () => { await api('clear_chat'); location.reload(); });
    }
  });

  document.addEventListener('submit', e => {
    const form = e.target.closest('[data-form]');
    if (!form) return;
    e.preventDefault();
    const type = form.dataset.form, btn = $('button', form);
    btn.disabled = true;
    run(async () => {
      if (type === 'comment') {
        const card = form.closest('[data-post]');
        const r = await api('comment', { post: card.dataset.post, body: form.body.value });
        const li = document.createElement('li'), b = document.createElement('b');
        li.className = 'bubble'; b.textContent = r.name;
        li.append(b, ' ' + r.body);
        $('[data-comments]', card).append(li);
        li.scrollIntoView({ block: 'nearest' });
        const c = $('[data-ccount]', card); c.textContent = +c.textContent + 1;
        form.reset();
      } else {
        await api(type, new FormData(form));
        toast('Tersimpan 💗');
        if (type === 'profile') setTimeout(() => location.reload(), 700);
        else form.reset();
      }
    }).finally(() => btn.disabled = false);
  });

  /* ---------- Unggah ---------- */
  const composer = $('#composer');
  if (composer) {
    const input = $('#files'), drop = $('#drop'), previews = $('#previews');
    let picked = [];
    const add = list => {
      for (const f of list) {
        if (!/^(image\/(jpeg|png|webp|gif)|video\/(mp4|webm|quicktime))$/.test(f.type)) { toast(`${f.name}: format tidak didukung`); continue; }
        if (picked.length >= 10) { toast('Maksimal 10 file'); break; }
        picked.push(f);
      }
      previews.replaceChildren(...picked.map((f, i) => {
        const w = document.createElement('button');
        w.type = 'button'; w.title = 'Ketuk untuk membatalkan';
        w.className = 'aspect-square overflow-hidden rounded-xl bg-black/20';
        const m = document.createElement(f.type.startsWith('video') ? 'video' : 'img');
        m.src = URL.createObjectURL(f); m.className = 'size-full object-cover'; m.muted = true;
        w.append(m);
        w.onclick = () => { picked.splice(i, 1); add([]); };
        return w;
      }));
    };
    input.addEventListener('change', () => { add(input.files); input.value = ''; });
    ['dragenter', 'dragover'].forEach(n => drop.addEventListener(n, e => { e.preventDefault(); drop.classList.add('over'); }));
    ['dragleave', 'drop'].forEach(n => drop.addEventListener(n, e => { e.preventDefault(); drop.classList.remove('over'); }));
    drop.addEventListener('drop', e => add(e.dataTransfer.files));

    composer.addEventListener('submit', e => {
      e.preventDefault();
      if (!picked.length) return toast('Pilih foto atau video dulu');
      const btn = $('#save'), bar = $('#bar');
      btn.disabled = true; bar.parentElement.hidden = false;
      run(async () => {
        const CHUNK = 1024 * 1024, total = picked.reduce((n, f) => n + f.size, 0), ids = [];
        let sent = 0;
        for (const file of picked) {
          const id = [...crypto.getRandomValues(new Uint8Array(16))].map(x => x.toString(16).padStart(2, '0')).join('');
          for (let off = 0; off < file.size; off += CHUNK) {
            const part = file.slice(off, off + CHUNK), fd = new FormData();
            fd.append('upload', id); fd.append('offset', off); fd.append('chunk', part, 'chunk');
            await api('chunk', fd);
            sent += part.size;
            bar.style.width = (sent / total * 100) + '%';
          }
          ids.push(id);
        }
        const fd = new FormData(composer);
        fd.append('uploads', ids.join(','));
        await api('post', fd);
        hearts(innerWidth / 2, innerHeight / 2, 40);
        toast('Kenangan tersimpan 💗');
        setTimeout(() => location.href = 'beranda.php', 900);
      }).finally(() => setTimeout(() => btn.disabled = false, 1000));
    });
  }

  /* ---------- Teman AI ---------- */
  const chatForm = $('#chatform');
  if (chatForm) {
    const box = $('#chat'), field = chatForm.message;
    let busy = false;
    const bubble = (cls, text) => {
      const d = document.createElement('div');
      d.className = 'msg ' + cls; d.textContent = text;
      box.append(d); box.scrollTop = box.scrollHeight;
      return d;
    };
    box.scrollTop = box.scrollHeight;
    field.addEventListener('keydown', e => { if (e.key === 'Enter' && !e.shiftKey && !e.isComposing && matchMedia('(pointer:fine)').matches) { e.preventDefault(); chatForm.requestSubmit(); } });
    chatForm.addEventListener('submit', async e => {
      e.preventDefault();
      const text = field.value.trim();
      if (!text || busy) return;
      busy = true; field.value = '';
      const mine = bubble('me', text), wait = bubble('ai typing', '');
      try {
        const r = await api('chat', { message: text });
        wait.classList.remove('typing'); wait.textContent = r.reply;
      } catch (err) {
        wait.remove(); mine.remove(); field.value = text; toast(err.message);
      }
      busy = false; box.scrollTop = box.scrollHeight;
    });
  }

  /* ---------- Status online + pembaruan suka/komentar ---------- */
  let latest = null;
  async function ping() {
    if (document.hidden) return;
    const ids = $$('[data-post]').map(c => c.dataset.post);
    try {
      const r = await api('ping', { ids: ids.join(',') });
      if (r.partner) {
        $$(`[data-dot="${r.partner.id}"]`).forEach(d => d.classList.toggle('on', r.partner.online));
        $('#partner-status').textContent = r.partner.online ? 'Online' : 'Offline · ' + r.partner.seen;
      }
      for (const [id, s] of Object.entries(r.stats)) {
        const card = $(`[data-post="${id}"]`);
        $('[data-likes]', card).textContent = s.likes;
        const c = $('[data-ccount]', card);
        if (+c.textContent !== +s.comments) c.textContent = s.comments + ' · muat ulang';
      }
      if (latest !== null && r.latest > latest && $('#newpost')) $('#newpost').hidden = false;
      latest = r.latest;
    } catch { /* coba lagi nanti */ }
  }
  ping();
  setInterval(ping, 20000);
  document.addEventListener('visibilitychange', ping);
})();
