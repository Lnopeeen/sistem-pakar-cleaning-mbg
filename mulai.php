<?php
/**
 * HALAMAN PEMILIHAN MODE — pintu masuk sebelum pertanyaan apa pun.
 *
 * Pengguna memilih sendiri cara menjawab:
 *   1) Centang gejala  -> mudah.php (pilih dari daftar, bisa banyak sekaligus)
 *   2) Ya / Tidak      -> wizard.php (20 pertanyaan, satu per layar)
 *
 * Keduanya memakai mesin yang sama (forward chaining + certainty factor).
 * Tidak ada perbedaan hasil kalau fakta yang dipilih sama.
 *
 * Buka: http://127.0.0.1:8080/mulai.php
 */
declare(strict_types=1);
require_once __DIR__ . '/app/engine.php';
require_once __DIR__ . '/app/indikator.php';

$totalInd = count($INDIKATOR);
$totalFakta = count($FAKTA);
$totalAturan = count($ATURAN);
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pilih cara menjawab — Pemeriksa kebersihan dapur SPPG</title>
<script src="assets/tailwind.js"></script>
<style>
  @keyframes fadeUp { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: none; } }
  @keyframes floaty { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
  .anim-up { opacity: 0; animation: fadeUp .55s cubic-bezier(.22,.61,.36,1) forwards; }
  .kartu { transition: transform .22s cubic-bezier(.22,.61,.36,1), box-shadow .22s ease, border-color .22s ease; }
  .kartu:hover { transform: translateY(-4px); box-shadow: 0 20px 40px -24px rgba(15,23,42,.45); }
  .kartu:hover .panah { transform: translateX(4px); }
  .panah { transition: transform .22s ease; }
  .ikon { animation: floaty 4.5s ease-in-out infinite; }
  @media print { .no-print { display: none !important; } }
</style>
</head>
<body class="bg-slate-50 text-slate-900 antialiased selection:bg-emerald-200">

<header class="no-print border-b border-slate-200/70 bg-white/85 backdrop-blur">
  <div class="mx-auto flex max-w-4xl items-center gap-3 px-4 py-3">
    <div class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-600 text-lg text-white shadow-sm">🍽️</div>
    <div class="mr-auto leading-tight">
      <p class="text-sm font-semibold">Pemeriksa kebersihan dapur SPPG</p>
      <p class="text-[11px] text-slate-500">Sistem pakar forward chaining · <?= $totalAturan ?> aturan</p>
    </div>
    <a href="index.php" class="hidden rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-slate-400 hover:text-slate-900 sm:block">
      Versi lengkap
    </a>
  </div>
</header>

<main class="mx-auto max-w-4xl px-4 pb-16">

  <section class="pt-10 text-center">
    <span class="anim-up inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-200">
      Langkah 1 dari 2 · pilih cara menjawab
    </span>
    <h1 class="anim-up mt-4 text-3xl font-bold leading-tight tracking-tight md:text-4xl" style="animation-delay:.05s">
      Mau jawab pakai cara yang mana?
    </h1>
    <p class="anim-up mx-auto mt-3 max-w-xl text-[15px] leading-relaxed text-slate-600" style="animation-delay:.1s">
      Dua-duanya menghasilkan diagnosis yang sama. Bedanya cuma cara mengisi:
      <b class="text-slate-800">centang sendiri</b> atau <b class="text-slate-800">dijawab satu-satu</b>.
      Pilih yang paling enak buat kamu.
    </p>
  </section>

  <section class="mt-8 grid gap-4 md:grid-cols-2">

    <!-- OPSI 1 -->
    <a href="mudah.php" class="kartu anim-up flex flex-col rounded-2xl border-2 border-slate-200 bg-white p-6 no-underline" style="animation-delay:.15s">
      <div class="flex items-start gap-4">
        <span class="ikon grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-sky-100 text-2xl">☑️</span>
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-wider text-sky-600">Opsi 1</p>
          <h2 class="mt-1 text-xl font-bold leading-tight">Centang gejala</h2>
        </div>
      </div>

      <p class="mt-4 text-sm leading-relaxed text-slate-600">
        Semua hal yang bisa diamati ditampilkan sebagai daftar centang. Centang yang benar-benar
        terjadi di dapur, lalu tekan <b class="text-slate-800">Hitung</b>.
      </p>

      <ul class="mt-4 space-y-2 text-sm text-slate-700">
        <li class="flex gap-2"><span class="text-emerald-600">✔</span> Lihat semua <?= $totalFakta ?> hal sekaligus</li>
        <li class="flex gap-2"><span class="text-emerald-600">✔</span> Bisa centang banyak dalam satu layar</li>
        <li class="flex gap-2"><span class="text-emerald-600">✔</span> Cepat kalau kamu sudah paham kondisinya</li>
      </ul>

      <div class="mt-4 rounded-xl bg-slate-50 p-3 text-[11px] leading-relaxed text-slate-500">
        Cocok untuk: yang sudah tahu istilahnya, atau mau isi sambil melihat catatan.
      </div>

      <span class="mt-auto flex items-center gap-2 pt-5 text-sm font-semibold text-sky-700">
        Pakai opsi 1 <span class="panah">→</span>
      </span>
    </a>

    <!-- OPSI 2 -->
    <a href="wizard.php" class="kartu anim-up flex flex-col rounded-2xl border-2 border-emerald-500 bg-white p-6 no-underline" style="animation-delay:.22s">
      <div class="flex items-start gap-4">
        <span class="ikon grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-emerald-100 text-2xl">📝</span>
        <div>
          <p class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600">Opsi 2 · disarankan</p>
          <h2 class="mt-1 text-xl font-bold leading-tight">Tanya jawab Ya / Tidak</h2>
        </div>
      </div>

      <p class="mt-4 text-sm leading-relaxed text-slate-600">
        Sistem bertanya <?= $totalInd ?> hal satu per satu. Kamu cuma menekan
        <b class="text-slate-800">Ya</b> atau <b class="text-slate-800">Tidak</b>. Tidak perlu tahu istilahnya.
      </p>

      <ul class="mt-4 space-y-2 text-sm text-slate-700">
        <li class="flex gap-2"><span class="text-emerald-600">✔</span> <?= $totalInd ?> pertanyaan, satu per layar</li>
        <li class="flex gap-2"><span class="text-emerald-600">✔</span> Hanya dua jawaban, tidak ada yang tengah</li>
        <li class="flex gap-2"><span class="text-emerald-600">✔</span> Paling gampang buat yang baru pertama pakai</li>
      </ul>

      <div class="mt-4 rounded-xl bg-emerald-50 p-3 text-[11px] leading-relaxed text-emerald-900">
        Cocok untuk: pemilik warung, juru masak, atau siapa pun yang tidak mau membaca daftar panjang.
      </div>

      <span class="mt-auto flex items-center gap-2 pt-5 text-sm font-semibold text-emerald-700">
        Pakai opsi 2 <span class="panah">→</span>
      </span>
    </a>
  </section>

  <section class="anim-up mt-8 rounded-2xl border border-slate-200 bg-white p-5" style="animation-delay:.3s">
    <h3 class="text-sm font-semibold text-slate-800">Yang sama di kedua opsi</h3>
    <div class="mt-3 grid gap-3 text-xs sm:grid-cols-3">
      <div class="rounded-xl bg-slate-50 p-3">
        <p class="font-semibold text-slate-800">Mesin sama</p>
        <p class="mt-0.5 leading-relaxed text-slate-500"><?= $totalAturan ?> aturan IF–THEN, forward chaining sampai berhenti.</p>
      </div>
      <div class="rounded-xl bg-slate-50 p-3">
        <p class="font-semibold text-slate-800">Basis fakta sama</p>
        <p class="mt-0.5 leading-relaxed text-slate-500"><?= $totalFakta ?> hal yang diamati, terbagi ke <?= $totalInd ?> indikator.</p>
      </div>
      <div class="rounded-xl bg-slate-50 p-3">
        <p class="font-semibold text-slate-800">Hasil sama</p>
        <p class="mt-0.5 leading-relaxed text-slate-500">Daftar masalah, peringkat keyakinan, dan estimasi kerugian.</p>
      </div>
    </div>
    <p class="mt-3 text-[11px] leading-relaxed text-slate-500">
      Mau lihat aturan dan fakta satu per satu? Buka <a class="font-medium text-slate-700 underline decoration-slate-300 hover:decoration-slate-500" href="index.php">versi lengkap</a>.
    </p>
  </section>

  <footer class="mt-10 border-t border-slate-200 pt-6 text-xs text-slate-500">
    Tugas Sistem Informasi Manajemen · sistem pakar kebersihan dapur SPPG
  </footer>
</main>
</body>
</html>