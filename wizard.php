<?php
/**
 * OPSI 2 — TANYA JAWAB: 20 pertanyaan, jawaban hanya "Ya" atau "Tidak".
 *
 * Satu pertanyaan = satu indikator kebersihan. Jawaban "Ya" memasukkan semua
 * fakta dasar indikator itu ke mesin forward chaining, "Tidak" tidak.
 * Hasil dikirim ke mudah.php (ind[I01..I20]) dan ditampilkan di sana.
 * Tanpa JavaScript tetap jalan: 20 pertanyaan tampil berurutan.
 *
 * Buka: http://127.0.0.1:8080/wizard.php  (pilih mode dulu: mulai.php)
 */
declare(strict_types=1);
require_once __DIR__ . '/app/engine.php';
require_once __DIR__ . '/app/indikator.php';

$total = count($INDIKATOR);
$cek = ind_cek_cakupan($INDIKATOR, $FAKTA);

$aturanInd = [];
$aturanTersentuh = [];
foreach ($INDIKATOR as $kode => $ind) {
    $aturanInd[$kode] = ind_at_untuk($ind['fakta'], $ATURAN);
    foreach ($aturanInd[$kode] as $rid) $aturanTersentuh[$rid] = true;
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>20 pertanyaan Ya/Tidak — Pemeriksa kebersihan dapur SPPG</title>
<script src="assets/tailwind.js"></script>
<style>
  @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
  @keyframes pop { 0% { transform: scale(.94); opacity: 0; } 60% { transform: scale(1.02); } 100% { transform: scale(1); opacity: 1; } }
  @keyframes slideIn { from { opacity: 0; transform: translateX(18px); } to { opacity: 1; transform: none; } }
  .anim-up { opacity: 0; animation: fadeUp .5s cubic-bezier(.22,.61,.36,1) forwards; }
  .anim-pop { animation: pop .45s cubic-bezier(.22,.61,.36,1) both; }
  .step-masuk { animation: slideIn .35s cubic-bezier(.22,.61,.36,1) both; }
  .jawab-btn { transition: transform .15s ease, border-color .15s ease, background-color .15s ease; }
  .jawab-btn:hover { transform: translateY(-2px); }
  .pilih:checked + .jawab-btn { border-color: #059669; background: #ecfdf5; box-shadow: 0 6px 18px -8px rgba(5,150,105,.55); }
  .pilih:checked + .jawab-btn .teks { color: #065f46; }
  .pilih:checked + .jawab-btn.tidak { border-color: #94a3b8; background: #f8fafc; box-shadow: none; }
  .pilih:checked + .jawab-btn.tidak .teks { color: #334155; }
  @media print { .no-print { display: none !important; } }
</style>
<noscript><style>.step { display: block !important; }</style></noscript>
</head>
<body class="bg-slate-50 text-slate-900 antialiased selection:bg-emerald-200">

<header class="no-print sticky top-0 z-40 border-b border-slate-200/70 bg-white/85 backdrop-blur">
  <div class="mx-auto flex max-w-3xl items-center gap-3 px-4 py-3">
    <div class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-600 text-lg text-white shadow-sm">📝</div>
    <div class="mr-auto leading-tight">
      <p class="text-sm font-semibold">Opsi 2 · tanya jawab</p>
      <p class="text-[11px] text-slate-500">20 pertanyaan, jawaban Ya atau Tidak</p>
    </div>
    <a href="mulai.php" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-400 hover:text-slate-900">
      Ganti mode
    </a>
  </div>
</header>

<main class="mx-auto max-w-3xl px-4 pb-32">

  <section class="py-8">
    <span class="anim-up inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-200">
      <?= $total ?> pertanyaan · jawaban Ya / Tidak
    </span>
    <h1 class="anim-up mt-4 text-2xl font-bold leading-tight tracking-tight md:text-3xl" style="animation-delay:.05s">
      Cukup jawab ya atau tidak.
    </h1>
    <p class="anim-up mt-3 text-[15px] leading-relaxed text-slate-600" style="animation-delay:.1s">
      Tiap pertanyaan mewakili <b class="text-slate-800">satu indikator kebersihan</b>. Jawab
      <b class="text-slate-800">Ya</b> kalau hal itu terjadi di dapur, <b class="text-slate-800">Tidak</b> kalau tidak.
      Sistem lalu menelusuri <?= count($ATURAN) ?> aturan sampai tidak ada lagi yang bisa dijalankan,
      dan menentukan sendiri masalah mana yang paling mendesak.
    </p>

    <div class="anim-up mt-5 grid gap-3 text-xs sm:grid-cols-3" style="animation-delay:.15s">
      <div class="rounded-xl border border-slate-200 bg-white p-3">
        <p class="font-semibold text-slate-800"><?= $total ?> pertanyaan</p>
        <p class="mt-0.5 text-slate-500">Mewakili <?= count($FAKTA) ?> hal yang bisa diamati di dapur.</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-white p-3">
        <p class="font-semibold text-slate-800"><?= count($aturanTersentuh) ?> aturan tersentuh</p>
        <p class="mt-0.5 text-slate-500">Dari total <?= count($ATURAN) ?> kaidah IF–THEN.</p>
      </div>
      <div class="rounded-xl border border-slate-200 bg-white p-3">
        <p class="font-semibold text-slate-800">2 pilihan jawaban</p>
        <p class="mt-0.5 text-slate-500">Ya atau Tidak. Tidak ada jawaban tengah.</p>
      </div>
    </div>

    <?php if ($cek['hilang'] || $cek['ganda'] || $cek['asing']): ?>
      <div class="mt-4 rounded-xl bg-amber-50 p-3 text-[11px] leading-relaxed text-amber-900 ring-1 ring-amber-200">
        <b>Catatan integritas basis pengetahuan:</b>
        <?php if ($cek['hilang']): ?>fakta belum punya indikator: <?= implode(', ', array_map('htmlspecialchars', $cek['hilang'])) ?>.<?php endif; ?>
        <?php if ($cek['asing']): ?>indikator memakai fakta tak dikenal: <?= implode(', ', array_map('htmlspecialchars', $cek['asing'])) ?>.<?php endif; ?>
      </div>
    <?php else: ?>
      <p class="mt-3 text-[11px] text-slate-500">
        Diperiksa otomatis: <?= count($FAKTA) ?> hal yang diamati sudah terwakili seluruhnya di <?= $total ?> pertanyaan.
      </p>
    <?php endif; ?>
  </section>

  <form id="wizard" method="post" action="mudah.php#hasil">

    <div class="space-y-4" id="daftarSoal">
      <?php $n = 0; foreach ($INDIKATOR as $kode => $ind): $n++;
        $aturan = $aturanInd[$kode];
      ?>
      <fieldset class="step anim-pop scroll-mt-24 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm" data-kode="<?= $kode ?>" data-urut="<?= $n ?>">
        <legend class="sr-only"><?= htmlspecialchars($ind['judul']) ?></legend>

        <div class="flex flex-wrap items-start gap-3">
          <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl bg-slate-900 text-lg text-white"><?= $ind['ikon'] ?></span>
          <div class="min-w-0 flex-1">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">
              Pertanyaan <?= $n ?> dari <?= $total ?> · indikator <?= $kode ?>
            </p>
            <h2 class="mt-1 text-base font-semibold leading-snug"><?= htmlspecialchars($ind['judul']) ?></h2>
          </div>
        </div>

        <p class="mt-4 rounded-xl bg-slate-50 p-4 text-[15px] font-medium leading-relaxed text-slate-800 ring-1 ring-slate-200">
          <?= htmlspecialchars($ind['tanya']) ?>
        </p>

        <div class="mt-4 grid gap-2 sm:grid-cols-2">
          <?php foreach ($JAWABAN_WIZARD as $nilai => $jz): ?>
            <label class="block cursor-pointer">
              <input type="radio" class="pilih sr-only" name="ind[<?= $kode ?>]" value="<?= $nilai ?>" data-kode="<?= $kode ?>" data-nilai="<?= $nilai ?>">
              <span class="jawab-btn flex items-center justify-center gap-2 rounded-xl border-2 border-slate-200 px-4 py-4 <?= $nilai === 0 ? 'tidak' : '' ?>">
                <span class="text-lg"><?= $nilai === 0 ? '✖️' : '✔️' ?></span>
                <span class="teks text-sm font-semibold text-slate-700"><?= htmlspecialchars($jz['label']) ?></span>
              </span>
            </label>
          <?php endforeach; ?>
        </div>

        <p class="mt-3 text-[11px] leading-relaxed text-slate-500">
          <?php if ($aturan): ?>
            Jawaban “Ya” ikut menyalakan aturan <b class="text-slate-700"><?= implode(', ', $aturan) ?></b>
            (<?= count($ind['fakta']) ?> fakta dasar).
          <?php else: ?>
            Jawaban “Ya” menjadi bukti pendukung; aturannya baru menyala bersama pertanyaan lain
            (<?= count($ind['fakta']) ?> fakta dasar).
          <?php endif; ?>
        </p>

        <div class="no-print mt-4 flex items-center gap-2 border-t border-slate-100 pt-4">
          <button type="button" data-nav="mundur" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-semibold text-slate-600 transition hover:border-slate-400">← Sebelumnya</button>
          <button type="button" data-nav="lewat" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-medium text-slate-500 transition hover:border-slate-300">Lewati (tidak terjadi)</button>
          <button type="button" data-nav="maju" class="ml-auto rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800">Pertanyaan berikutnya →</button>
        </div>
      </fieldset>
      <?php endforeach; ?>
    </div>

    <noscript>
      <div class="mt-6 rounded-xl bg-white p-4 ring-1 ring-slate-200">
        <p class="text-sm text-slate-700">JavaScript dimatikan, jadi semua pertanyaan tampil berurutan di atas. Isi jawabannya lalu tekan <b>Lihat hasil</b>.</p>
      </div>
    </noscript>
  </form>

  <footer class="mt-10 border-t border-slate-200 pt-6 text-xs leading-relaxed text-slate-500">
    <p>Opsi 2 hanya mengubah cara bertanya. Mesinnya sama dengan opsi 1: forward chaining + certainty factor.</p>
    <p class="mt-1">Tugas Sistem Informasi Manajemen · <a class="font-medium text-slate-700 underline decoration-slate-300 hover:decoration-slate-500" href="mulai.php">pilih mode</a> · <a class="font-medium text-slate-700 underline decoration-slate-300 hover:decoration-slate-500" href="mudah.php">opsi 1: centang gejala</a></p>
  </footer>
</main>

<div class="no-print fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/92 backdrop-blur">
  <div class="mx-auto max-w-3xl px-4 py-3">
    <div class="flex items-center gap-3">
      <div class="min-w-0 flex-1">
        <div class="flex items-baseline justify-between gap-2 text-[11px] text-slate-600">
          <span id="labelProgres">Pertanyaan 1 dari <?= $total ?></span>
          <span class="tabular-nums"><b id="jmlYa">0</b> dijawab “Ya”</span>
        </div>
        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-200">
          <i id="barProgres" class="block h-full rounded-full bg-emerald-500" style="width:0%"></i>
        </div>
      </div>
      <button type="submit" form="wizard" id="tombolHasil" class="shrink-0 rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition enabled:hover:-translate-y-0.5 enabled:hover:bg-emerald-700 disabled:opacity-40" disabled>
        Lihat hasil
      </button>
    </div>
    <p class="mt-1.5 text-[10px] text-slate-500">Pintasan: <b>T</b> tidak · <b>Y</b> ya · <b>←</b>/<b>→</b> pindah pertanyaan</p>
  </div>
</div>

<script>
(function () {
  var langkah = Array.prototype.slice.call(document.querySelectorAll('.step'));
  var total = langkah.length;
  var posisi = 0;
  var timerAdvance = null;
  var pakaiLangkah = !!document.querySelector('#daftarSoal');

  if (pakaiLangkah) {
    langkah.forEach(function (s, i) { if (i !== 0) s.classList.add('hidden'); });
  }

  function radio(kode) {
    return Array.prototype.slice.call(document.querySelectorAll('input[name="ind[' + kode + ']"]'));
  }
  function nilai(kode) {
    var r = radio(kode).filter(function (x) { return x.checked; })[0];
    return r ? parseInt(r.value, 10) : null;
  }
  function segarkanProgres() {
    var ya = 0;
    langkah.forEach(function (s) { if (nilai(s.dataset.kode) === 1) ya++; });
    document.getElementById('jmlYa').textContent = ya;
    document.getElementById('labelProgres').textContent = 'Pertanyaan ' + (posisi + 1) + ' dari ' + total;
    document.getElementById('barProgres').style.width = Math.round((ya / total) * 100) + '%';
    document.getElementById('tombolHasil').disabled = ya === 0;
  }
  function tampil(i) {
    if (pakaiLangkah) {
      langkah.forEach(function (s, n) {
        s.classList.toggle('hidden', n !== i);
        if (n === i) {
          s.classList.remove('step-masuk');
          void s.offsetWidth;
          s.classList.add('step-masuk');
        }
      });
      var aktif = langkah[i];
      window.scrollTo({ top: aktif.getBoundingClientRect().top + window.scrollY - 80, behavior: 'smooth' });
    }
    posisi = i;
    segarkanProgres();
  }
  function jawab(s, v) {
    var r = radio(s.dataset.kode)[v];
    if (r) { r.checked = true; r.dispatchEvent(new Event('change')); }
  }

  langkah.forEach(function (s, i) {
    radio(s.dataset.kode).forEach(function (r) {
      r.addEventListener('change', function () {
        segarkanProgres();
        clearTimeout(timerAdvance);
        if (pakaiLangkah && posisi === i && posisi < total - 1) {
          timerAdvance = setTimeout(function () { tampil(posisi + 1); }, 240);
        }
      });
    });
    s.querySelector('[data-nav="maju"]').addEventListener('click', function () {
      if (nilai(s.dataset.kode) === null) jawab(s, 0);
      segarkanProgres();
      if (posisi < total - 1) tampil(posisi + 1);
    });
    s.querySelector('[data-nav="mundur"]').addEventListener('click', function () {
      if (posisi > 0) tampil(posisi - 1);
    });
    s.querySelector('[data-nav="lewat"]').addEventListener('click', function () {
      jawab(s, 0);
      segarkanProgres();
      if (posisi < total - 1) tampil(posisi + 1);
    });
  });

  document.addEventListener('keydown', function (e) {
    if (!pakaiLangkah) return;
    var aktif = langkah[posisi];
    var k = e.key.toLowerCase();
    if (k === 't' || e.key === '1') { jawab(aktif, 0); e.preventDefault(); }
    else if (k === 'y' || e.key === '2') { jawab(aktif, 1); e.preventDefault(); }
    else if (e.key === 'ArrowRight' && posisi < total - 1) { tampil(posisi + 1); e.preventDefault(); }
    else if (e.key === 'ArrowLeft' && posisi > 0) { tampil(posisi - 1); e.preventDefault(); }
  });

  segarkanProgres();
})();
</script>
</body>
</html>