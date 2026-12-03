<?php
/**
 * VERSI SEDERHANA — untuk pembaca awam.
 * Logika sama dengan index.php (forward chaining + CF + model biaya),
 * tampilan dibuat 3 langkah: centang gejala → lihat masalah → lihat uangnya.
 *
 * Buka: http://127.0.0.1:8080/mudah.php
 */
declare(strict_types=1);
require_once __DIR__ . '/app/engine.php';

// ---------------------------------------------------------------- state
$fakta = [];
$bobot = [];          // kekuatan bukti per fakta (0..1). Kosong = semua 1.0
$asumsi = $ASUMSI_DEFAULT;
$sudah = false;
$dariPreset = null;
$dariWizard = null;   // ringkasan jawaban wizard (kalau datang dari wizard.php)

function sp_baca_jawaban_wizard(array $INDIKATOR, array $FAKTA, array $post): array
{
    // Opsi 2 hanya punya dua jawaban: 0 = Tidak, 1 = Ya.
    // "Ya" memasukkan seluruh fakta dasar indikator itu pada kekuatan penuh.
    $faktaYa = [];
    $ringkas = ['indikator' => 0, 'ya' => 0, 'fakta' => 0];
    foreach ((array) ($post['ind'] ?? []) as $kode => $jawab) {
        if ((int) $jawab !== 1 || !isset($INDIKATOR[$kode])) continue;
        $ringkas['indikator']++;
        $ringkas['ya']++;
        foreach ($INDIKATOR[$kode]['fakta'] as $f) {
            if (isset($FAKTA[$f])) $faktaYa[$f] = true;
        }
    }
    $ringkas['fakta'] = count($faktaYa);
    return [array_keys($faktaYa), $ringkas];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (is_array($_POST['ind'] ?? null) && $_POST['ind']) {
        require_once __DIR__ . '/app/indikator.php';
        [$fakta, $dariWizard] = sp_baca_jawaban_wizard($INDIKATOR, $FAKTA, $_POST);
    } else {
        $fakta = array_values(array_intersect(array_keys($FAKTA), (array) ($_POST['fakta'] ?? [])));
        foreach ((array) ($_POST['bobot'] ?? []) as $k => $v) {
            if (isset($FAKTA[$k])) $bobot[$k] = max(0.05, min(1.0, (float) $v));
        }
    }
    $sudah = true;
} elseif (isset($_GET['preset'], $PRESET[$_GET['preset']])) {
    $dariPreset = $_GET['preset'];
    $fakta = $PRESET[$dariPreset]['fakta'];
    $sudah = true;
}

$analisis = $sudah ? sp_analyze($fakta, $asumsi, $bobot) : null;
$dx = $analisis['diagnoses'] ?? [];
$value = $analisis ? sp_value($dx, $asumsi) : null;
$n = count($dx);

// ---------------------------------------------------------------- helper
function duit($v): string
{
    $v = (float) $v;
    $a = abs($v);
    if ($a >= 1e9) return 'Rp ' . number_format($a / 1e9, 1, ',', '.') . ' M';
    if ($a >= 1e6) return 'Rp ' . number_format($a / 1e6, 1, ',', '.') . ' jt';
    if ($a >= 1e3) return 'Rp ' . number_format($a / 1e3, 0, ',', '.') . ' rb';
    return 'Rp ' . number_format($a, 0, ',', '.');
}

function juta($v): string { return number_format((float) $v / 1e6, 1, ',', '.'); }
function juta_raw($v): string { return number_format((float) $v / 1e6, 1, '.', ''); }
function satu($v): string { return number_format((float) $v, 1, ',', '.'); }

/** bahasa awam untuk kelas risiko */
function kelas_awam(string $k): array
{
    return [
        'Ekstrem' => ['Paling bahaya', 'bg-rose-100 text-rose-900 ring-rose-300', 'bg-rose-500'],
        'Tinggi'  => ['Bahaya',        'bg-orange-100 text-orange-900 ring-orange-300', 'bg-orange-500'],
        'Sedang'  => ['Perlu ditangani', 'bg-amber-100 text-amber-900 ring-amber-300', 'bg-amber-500'],
        'Rendah'  => ['Pantau',        'bg-emerald-100 text-emerald-900 ring-emerald-300', 'bg-emerald-500'],
    ][$k] ?? ['Pantau', 'bg-slate-100 text-slate-700 ring-slate-200', 'bg-slate-400'];
}

$ikonGrup = ['A' => '🧽', 'B' => '🗑️', 'C' => '🔪', 'D' => '🧼', 'E' => '👥', 'F' => '📋', 'G' => '🐜', 'H' => '⚠️'];
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dapur Bersih — cek cepat kondisi cleaning dapur SPPG</title>
<script src="assets/tailwind.js"></script>
<style>
  @keyframes fadeUp { from { opacity: 0; transform: translateY(14px); } to { opacity: 1; transform: none; } }
  @keyframes pop { 0% { transform: scale(.9); opacity: 0; } 60% { transform: scale(1.03); } 100% { transform: scale(1); opacity: 1; } }
  @keyframes floaty { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-6px); } }
  @keyframes sheen { from { background-position: -180% 0; } to { background-position: 180% 0; } }
  .anim-up { opacity: 0; animation: fadeUp .55s cubic-bezier(.22,.61,.36,1) forwards; }
  .anim-pop { animation: pop .5s cubic-bezier(.22,.61,.36,1) both; }
  .floaty { animation: floaty 5s ease-in-out infinite; }
  .reveal { opacity: 0; transform: translateY(18px); transition: opacity .6s ease, transform .6s cubic-bezier(.22,.61,.36,1); }
  .reveal.in { opacity: 1; transform: none; }
  .bar > i { transition: width 1.1s cubic-bezier(.22,.61,.36,1); }
  .warn-line { background: linear-gradient(90deg, transparent, rgba(244,63,94,.14), transparent); background-size: 200% 100%; animation: sheen 3.2s linear infinite; }
  @media print {
    .no-print { display: none !important; }
    .reveal { opacity: 1 !important; transform: none !important; }
  }
</style>
<noscript><style>.reveal{opacity:1 !important;transform:none !important}</style></noscript>
</head>
<body class="bg-slate-50 text-slate-900 antialiased selection:bg-emerald-200">

<!-- ======================================================== nav -->
<header class="no-print sticky top-0 z-40 border-b border-slate-200/70 bg-white/80 backdrop-blur">
  <div class="mx-auto flex max-w-5xl items-center gap-3 px-4 py-3">
    <div class="grid h-9 w-9 place-items-center rounded-xl bg-emerald-600 text-lg text-white shadow-sm">🧹</div>
    <div class="mr-auto leading-tight">
      <p class="text-sm font-semibold">Dapur Bersih</p>
      <p class="text-[11px] text-slate-500">Pemeriksa cepat kebersihan dapur SPPG</p>
    </div>
    <a href="mulai.php" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-slate-400 hover:text-slate-900">
      Ganti mode
    </a>
    <a href="wizard.php" class="hidden rounded-lg border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:border-emerald-400 sm:block">
      Mode Ya / Tidak
    </a>
    <a href="index.php" class="hidden rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:border-slate-400 hover:text-slate-900 sm:block">
      Versi lengkap (laporan)
    </a>
  </div>
</header>

<main class="mx-auto max-w-5xl px-4 pb-28">

  <!-- ======================================================== hero -->
  <section class="reveal in grid items-center gap-8 py-10 md:grid-cols-[1.15fr_.85fr] md:py-14">
    <div>
      <span class="anim-up inline-flex items-center gap-2 rounded-full bg-emerald-50 px-3 py-1 text-[11px] font-semibold uppercase tracking-wider text-emerald-700 ring-1 ring-emerald-200">
        3 langkah · sekitar 3 menit
      </span>
      <h1 class="anim-up mt-4 text-3xl font-bold leading-tight tracking-tight md:text-[2.6rem]" style="animation-delay:.06s">
        Dapur kotor? Cek dulu,<br class="hidden sm:block"> jangan menebak.
      </h1>
      <p class="anim-up mt-4 max-w-xl text-[15px] leading-relaxed text-slate-600" style="animation-delay:.12s">
        Centang yang kamu lihat di dapur. Sistem mencocokkan dengan aturan praktisi, lalu memberi tahu:
        <b class="text-slate-800">masalah apa</b>, <b class="text-slate-800">mana yang paling mendesak</b>,
        dan <b class="text-slate-800">berapa rugi kalau dibiarkan</b>.
      </p>
      <div class="anim-up mt-6 flex flex-wrap items-center gap-3" style="animation-delay:.18s">
        <a href="#cek" class="group inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-emerald-600/20 transition hover:-translate-y-0.5 hover:bg-emerald-700">
          Mulai cek dapur
          <span class="transition group-hover:translate-y-0.5">↓</span>
        </a>
        <?php if ($sudah): ?>
          <a href="mudah.php" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400">Ulangi dari kosong</a>
        <?php else: ?>
          <a href="#contoh" class="rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold text-slate-700 transition hover:border-slate-400">Lihat contoh isi</a>
        <?php endif; ?>
      </div>
      <p class="anim-up mt-4 text-xs text-slate-600" style="animation-delay:.24s">
        <?= count($FAKTA) ?> gejala · <?= count($ATURAN) ?> aturan praktisi · tanpa daftar akun · isi ±3 menit
      </p>
    </div>

    <!-- ilustrasi: dapur + percikan bersih -->
    <div class="floaty relative mx-auto w-full max-w-sm">
      <div class="absolute inset-0 -z-10 rounded-[2rem] bg-gradient-to-br from-emerald-100 via-white to-sky-100 blur-2xl"></div>
      <svg viewBox="0 0 320 260" class="w-full drop-shadow-sm" role="img" aria-label="Ilustrasi meja dapur bersih">
        <rect x="14" y="176" width="292" height="18" rx="9" fill="#cbd5e1"/>
        <rect x="26" y="194" width="268" height="52" rx="10" fill="#e2e8f0"/>
        <rect x="46" y="206" width="88" height="28" rx="6" fill="#f8fafc" stroke="#cbd5e1"/>
        <rect x="150" y="206" width="60" height="28" rx="6" fill="#f8fafc" stroke="#cbd5e1"/>
        <circle cx="248" cy="220" r="10" fill="#94a3b8"/>
        <!-- panci -->
        <rect x="96" y="118" width="104" height="58" rx="12" fill="#0f766e"/>
        <rect x="96" y="118" width="104" height="14" rx="7" fill="#115e59"/>
        <rect x="200" y="136" width="26" height="9" rx="4.5" fill="#0f766e"/>
        <ellipse cx="148" cy="118" rx="52" ry="9" fill="#134e4a"/>
        <!-- uap -->
        <path d="M124 100c8-8-6-16 0-24M148 96c8-8-6-16 0-24M172 100c8-8-6-16 0-24" stroke="#10b981" stroke-width="3.5" stroke-linecap="round" fill="none" opacity=".65"/>
        <!-- piring -->
        <ellipse cx="238" cy="168" rx="34" ry="9" fill="#f1f5f9" stroke="#cbd5e1"/>
        <ellipse cx="238" cy="164" rx="24" ry="6" fill="#e2e8f0"/>
        <!-- percikan bersih -->
        <g fill="#34d399">
          <path d="M64 74l4.5 11 11 4.5-11 4.5L64 105l-4.5-11-11-4.5 11-4.5z" opacity=".9"/>
          <path d="M258 62l3 7.5 7.5 3-7.5 3-3 7.5-3-7.5-7.5-3 7.5-3z" opacity=".75"/>
          <circle cx="212" cy="52" r="4" opacity=".6"/>
        </g>
      </svg>
    </div>
  </section>

  <!-- ======================================================== contoh -->
  <section id="contoh" class="reveal no-print rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-baseline justify-between gap-2">
      <h2 class="text-sm font-semibold">Belum tahu mau isi apa? Pakai contoh dapur</h2>
      <p class="text-xs text-slate-600">Sekali klik, form terisi sendiri.</p>
    </div>
    <div class="mt-4 grid gap-3 sm:grid-cols-3">
      <?php
      $ket = [
          'audit' => ['Dapur baru, belum ada sistem', 'Lantai licin, sampah menumpuk, belum ada aturan tertulis.'],
          'beban' => ['Cleaning kurang orang', 'Staf sedikit, jadwal bolong, staf sering berganti.'],
          'cemar' => ['Bahan kimia & hama', 'Bahan kimia dekat makanan, ada tikus, alat lembap.'],
      ];
      foreach ($PRESET as $k => $p): ?>
        <a href="mudah.php?preset=<?= $k ?>"
           class="group rounded-xl border border-slate-200 p-4 transition hover:-translate-y-0.5 hover:border-emerald-400 hover:shadow-md <?= $dariPreset === $k ? 'ring-2 ring-emerald-500 border-emerald-400' : '' ?>">
          <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($ket[$k][0] ?? $p['nama']) ?></p>
          <p class="mt-1 text-xs leading-relaxed text-slate-500"><?= htmlspecialchars($ket[$k][1] ?? '') ?></p>
          <p class="mt-3 text-xs font-semibold text-emerald-700 opacity-0 transition group-hover:opacity-100">Lihat hasilnya →</p>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if ($sudah): ?>
  <!-- ======================================================== HASIL -->
  <section id="hasil" class="mt-10 scroll-mt-20">

    <?php if ($dariWizard): ?>
      <div class="no-print rounded-2xl bg-slate-900 px-4 py-3 text-sm text-white ring-1 ring-slate-700">
        <div class="flex flex-wrap items-center gap-3">
          <span class="text-lg">🧭</span>
          <div>
            <p class="font-semibold">Dari mode tanya jawab (Ya / Tidak)</p>
            <p class="text-[11px] text-slate-300">
              <?= $dariWizard['indikator'] ?> pertanyaan dijawab “Ya” · <?= $dariWizard['fakta'] ?> hal yang diamati masuk ke mesin.
            </p>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($n === 0): ?>
      <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-8 text-center">
        <p class="text-3xl">✅</p>
        <h2 class="mt-2 text-lg font-semibold text-emerald-900">Tidak ada masalah yang cocok</h2>
        <p class="mx-auto mt-1 max-w-md text-sm text-emerald-800/80">Dari gejala yang dicentang, aturan praktisi tidak menemukan masalah berarti. Coba centang gejala lain kalau ada yang terlewat.</p>
      </div>
    <?php else: ?>

      <!-- kartu uang -->
      <div class="anim-pop overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div class="warn-line flex flex-wrap items-center gap-2 border-b border-rose-100 bg-rose-50/60 px-6 py-3">
          <span class="text-base">💰</span>
          <p class="text-sm font-semibold text-rose-900">Kalau dibiarkan, dapur ini menelan biaya</p>
          <p class="ml-auto text-xs text-rose-700/80">per bulan · <?= number_format($asumsi['porsi'], 0, ',', '.') ?> porsi/hari</p>
        </div>

        <div class="grid gap-6 p-6 md:grid-cols-[1.1fr_1fr]">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Rugi sekarang</p>
            <p class="mt-1 flex items-baseline gap-2 text-rose-600">
              <span class="text-lg font-semibold">Rp</span>
              <span class="text-5xl font-bold tabular-nums" data-count="<?= juta_raw($value['risk_before']) ?>">0</span>
              <span class="text-lg font-semibold">jt</span>
            </p>
            <p class="mt-1 text-xs text-slate-600">uang &amp; bahan yang hilang tiap bulan karena masalah di bawah</p>

            <div class="mt-5 space-y-3">
              <div>
                <div class="mb-1 flex justify-between text-xs font-medium text-slate-600">
                  <span>Sekarang</span><span class="tabular-nums"><?= duit($value['risk_before']) ?></span>
                </div>
                <div class="bar h-2.5 overflow-hidden rounded-full bg-slate-100">
                  <i class="block h-full rounded-full bg-rose-500" data-bar="<?= round(100, 0) ?>" style="width:0"></i>
                </div>
              </div>
              <div>
                <div class="mb-1 flex justify-between text-xs font-medium text-slate-600">
                  <span>Setelah dibereskan</span><span class="tabular-nums"><?= duit($value['risk_after']) ?></span>
                </div>
                <div class="bar h-2.5 overflow-hidden rounded-full bg-slate-100">
                  <i class="block h-full rounded-full bg-emerald-500" data-bar="<?= max(2, round($value['risk_before'] > 0 ? $value['risk_after'] / $value['risk_before'] * 100 : 0)) ?>" style="width:0"></i>
                </div>
              </div>
            </div>
          </div>

          <div class="rounded-2xl bg-slate-50 p-5 ring-1 ring-slate-200">
            <dl class="space-y-3 text-sm">
              <div class="flex items-baseline justify-between gap-3">
                <dt class="text-slate-600">Hemat bersih</dt>
                <dd class="text-lg font-bold text-emerald-700 tabular-nums"><?= duit($value['net_steady']) ?><span class="text-xs font-medium text-emerald-600/70">/bln</span></dd>
              </div>
              <div class="flex items-baseline justify-between gap-3">
                <dt class="text-slate-600">Biaya perbaikan rutin</dt>
                <dd class="font-semibold tabular-nums"><?= duit($value['rutin']) ?><span class="text-xs font-normal text-slate-500">/bln</span></dd>
              </div>
              <div class="flex items-baseline justify-between gap-3">
                <dt class="text-slate-600">Modal awal (sekali)</dt>
                <dd class="font-semibold tabular-nums"><?= duit($value['investasi']) ?></dd>
              </div>
              <div class="border-t border-slate-200 pt-3">
                <div class="flex items-baseline justify-between gap-3">
                  <dt class="font-semibold text-slate-800">Balik modal</dt>
                  <dd class="font-bold text-slate-900 tabular-nums"><?= satu($value['payback']) ?> bulan</dd>
                </div>
                <p class="mt-1 text-[11px] leading-relaxed text-slate-600">Bukan 1 bulan: perbaikan tidak langsung penuh. Bulan pertama hasilnya baru 15%, naik bertahap sampai 68%.</p>
              </div>
            </dl>
            <p class="mt-3 text-[11px] leading-relaxed text-slate-600">
              Hemat bersih = rugi yang hilang dikurangi biaya perbaikan bulanan. Tiap angka dibulatkan, jadi bisa beda 0,1 dari hitungan tangan.
            </p>
          </div>
        </div>
      </div>

      <!-- daftar masalah -->
      <div class="mt-10 flex flex-wrap items-end justify-between gap-2">
        <div>
          <h2 class="text-xl font-bold tracking-tight">Masalah yang ditemukan <span class="text-slate-400">(<?= $n ?>)</span></h2>
          <p class="mt-1 text-sm text-slate-600">Urut dari yang paling mahal kalau dibiarkan.</p>
        </div>
        <button type="button" data-toggle-semua class="no-print rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-400">
          Tampilkan semua
        </button>
      </div>

      <div class="mt-4 space-y-4">
        <?php $i = 0; foreach ($dx as $kode => $d): $i++;
          [$labelKelas, $kelasChip, $kelasBar] = kelas_awam($d['kelas']);
          $sembunyi = $i > 3 ? 'hidden extra' : '';
        ?>
        <article class="reveal <?= $sembunyi ?> overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div class="flex items-start gap-4 p-5">
            <div class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-slate-900 text-sm font-bold text-white"><?= $i ?></div>
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <h3 class="text-base font-semibold leading-snug"><?= htmlspecialchars($d['nama']) ?></h3>
                <span class="rounded-full px-2.5 py-1 text-xs font-semibold ring-1 <?= $kelasChip ?>"><?= $labelKelas ?></span>
              </div>
              <p class="mt-1 text-xs text-slate-500"><?= htmlspecialchars($d['kategori']) ?></p>
            </div>
            <div class="shrink-0 text-right">
              <p class="text-[11px] uppercase tracking-wide text-slate-500">Rugi/bln</p>
              <p class="text-sm font-bold text-rose-600 tabular-nums"><?= duit($d['biaya_before']) ?></p>
            </div>
          </div>

          <div class="mx-5">
            <div class="h-1.5 overflow-hidden rounded-full bg-slate-100">
              <i class="block h-full rounded-full <?= $kelasBar ?>" style="width:<?= max(6, round($d['risiko'] / 25 * 100)) ?>%"></i>
            </div>
            <p class="mt-1 text-[10px] text-slate-600">Seberapa berat: <?= satu($d['risiko']) ?> dari 25</p>
          </div>

          <div class="grid gap-5 p-5 sm:grid-cols-2">
            <div>
              <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kenapa terjadi</p>
              <p class="mt-1 text-sm leading-relaxed text-slate-700"><?= htmlspecialchars($d['akar']) ?></p>
            </div>
            <div>
              <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Kalau dibiarkan</p>
              <p class="mt-1 text-sm leading-relaxed text-slate-700"><?= htmlspecialchars($d['dampak']) ?></p>
            </div>
          </div>

          <div class="border-t border-slate-100 bg-slate-50/60 p-5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Yang perlu dilakukan</p>
            <ol class="mt-2 space-y-2">
              <?php foreach ($d['aksi'] as $j => $a): ?>
                <li class="flex gap-3 text-sm">
                  <span class="grid h-5 w-5 shrink-0 place-items-center rounded-full bg-emerald-600 text-[11px] font-bold text-white"><?= $j + 1 ?></span>
                  <span class="min-w-0">
                    <span class="block text-slate-700"><?= htmlspecialchars($a['aksi']) ?></span>
                    <span class="mt-0.5 block text-xs text-slate-600"><?= htmlspecialchars($a['pic']) ?> · <?= htmlspecialchars($a['durasi']) ?><?php if ($a['sekali'] > 0): ?> · sekali <span class="whitespace-nowrap"><?= duit($a['sekali']) ?></span><?php endif; ?></span>
                  </span>
                </li>
              <?php endforeach; ?>
            </ol>
            <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-[11px] text-slate-600">
              <span>Modal perbaikan: <b><?= duit($d['biaya_sekali']) ?></b></span>
              <span>Rutin: <b><?= duit($d['biaya_rutin']) ?>/bln</b></span>
              <span>Kalau dibiarkan → setelah beres: <b><?= duit($d['biaya_before']) ?> → <?= duit($d['biaya_after']) ?></b></span>
            </div>
            <details class="no-print mt-3">
              <summary class="cursor-pointer text-[11px] font-medium text-slate-500 hover:text-slate-700">Angka teknis (untuk laporan)</summary>
              <p class="mt-2 text-[11px] leading-relaxed text-slate-600">
                Kode <?= htmlspecialchars($d['kode_tampil']) ?> · tingkat keyakinan <?= persen($d['confidence']) ?>
                · skor risiko <?= satu($d['risiko']) ?>/25 · keparahan S<?= (int) $d['severity'] ?>
                · indikator: <?= htmlspecialchars($d['kpi_nama']) ?> (<?= htmlspecialchars($d['kpi_satuan']) ?>)
                · aksi menurunkan risiko <?= persen($d['efektivitas']) ?>
              </p>
              <?php if ($bobot): ?>
                <p class="mt-1 text-[11px] leading-relaxed text-slate-600">
                  Kekuatan bukti dipakai mesin (CF): <?php
                    $tmp = [];
                    foreach ($bobot as $fk => $fv) $tmp[] = htmlspecialchars($fk) . '=' . str_replace('.', ',', rtrim(rtrim(sprintf('%.2f', $fv), '0'), '.'));
                    echo implode(' · ', $tmp);
                  ?> — fakta dari jawaban “Ya” bernilai 0,8 sehingga keyakinan diagnosa lebih rendah daripada jawaban “Sering” (1,0).
                </p>
              <?php endif; ?>
            </details>
          </div>
        </article>
        <?php endforeach; ?>
      </div>

      <!-- dari mana angka ini -->
      <details class="no-print mt-8 rounded-2xl border border-slate-200 bg-white p-5">
        <summary class="cursor-pointer text-sm font-semibold text-slate-800">Dari mana angka-angka ini?</summary>
        <div class="mt-3 space-y-2 text-sm leading-relaxed text-slate-600">
          <p><b class="text-slate-800">1. Gejala.</b> Hal yang bisa dilihat langsung, tidak perlu laboratorium.</p>
          <p><b class="text-slate-800">2. Aturan.</b> Tiap gejala memicu aturan “kalau begini, maka begitu”. Kesimpulan aturan bisa memicu aturan lain sampai tidak ada yang cocok.</p>
          <p><b class="text-slate-800">3. Uang.</b> Setiap masalah punya nilai kerugian per kejadian dan perkiraan berapa sering terjadi. Angka porsi/hari dipakai untuk menghitung nilai bahan yang terbuang.</p>
          <p class="text-xs text-slate-500">Asumsi sekarang: <?= number_format($asumsi['porsi'], 0, ',', '.') ?> porsi/hari, <?= (int) $asumsi['hari_kerja'] ?> hari kerja/bulan, bahan <?= duit($asumsi['nilai_bahan']) ?>/porsi. Angka ini bisa diubah di versi lengkap.</p>
        </div>
      </details>

      <div class="no-print mt-4 flex flex-wrap gap-3">
        <a href="index.php" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:border-slate-400">Buka versi lengkap + ekspor laporan</a>
        <a href="mudah.php" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">Ulangi dari kosong</a>
      </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <!-- ======================================================== form -->
  <form id="cek" method="post" action="mudah.php#hasil" class="reveal mt-10 scroll-mt-20">
    <div class="flex flex-wrap items-end justify-between gap-2">
      <div>
        <h2 class="text-xl font-bold tracking-tight">Centang yang benar-benar terjadi</h2>
        <p class="mt-1 text-sm text-slate-600">Tidak perlu semua. Kosongkan kalau tidak yakin — sistem hanya memakai yang dicentang.</p>
      </div>
      <p class="text-xs text-slate-600"><?= count($GRUP_FAKTA) ?> kelompok · <?= count($FAKTA) ?> gejala</p>
    </div>

    <div class="mt-4 space-y-2">
      <?php $gi = 0; foreach ($GRUP_FAKTA as $gk => $gnama): $gi++;
        $anggota = array_filter($FAKTA, fn($f) => $f['g'] === $gk);
        $terpilihGrup = count(array_intersect(array_keys($anggota), $fakta));
      ?>
      <details class="group rounded-xl border border-slate-200 bg-white open:shadow-sm" <?= $gi === 1 ? 'open' : '' ?>>
        <summary class="flex cursor-pointer list-none items-center gap-3 p-4">
          <span class="text-lg"><?= $ikonGrup[$gk] ?? '•' ?></span>
          <span class="mr-auto text-sm font-semibold"><?= htmlspecialchars($gnama) ?></span>
          <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 tabular-nums" data-grup-hitung="<?= $gk ?>"><?= $terpilihGrup ?>/<?= count($anggota) ?></span>
          <span class="text-slate-400 transition group-open:rotate-180">⌄</span>
        </summary>
        <div class="grid gap-1 border-t border-slate-100 p-2 sm:grid-cols-2">
          <?php foreach ($anggota as $key => $f): ?>
            <label class="flex cursor-pointer items-start gap-3 rounded-lg px-3 py-2.5 transition hover:bg-slate-50 has-[:checked]:bg-emerald-50/70">
              <input type="checkbox" name="fakta[]" value="<?= $key ?>" data-grup="<?= $gk ?>"
                     class="mt-0.5 h-4.5 w-4.5 shrink-0 rounded border-slate-300 accent-emerald-600"
                     <?= in_array($key, $fakta, true) ? 'checked' : '' ?>>
              <span class="text-sm leading-snug text-slate-700"><?= htmlspecialchars($f['label']) ?></span>
            </label>
          <?php endforeach; ?>
        </div>
      </details>
      <?php endforeach; ?>
    </div>

    <?php if ($dariPreset !== null): ?>
      <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-900 ring-1 ring-amber-200">
        Terisi otomatis dari contoh: <b><?= htmlspecialchars($PRESET[$dariPreset]['nama']) ?></b>. Ubah centang lalu tekan tombol di bawah untuk hitung ulang.
      </p>
    <?php endif; ?>
  </form>

  <footer class="mt-14 border-t border-slate-200 pt-6 text-xs leading-relaxed text-slate-500">
    <p>Alat bantu penilaian awal, bukan jaminan bebas masalah. Angka rupiah adalah perkiraan berdasarkan asumsi bahan &amp; frekuensi kejadian.</p>
    <p class="mt-1">Dipakai untuk tugas Sistem Informasi Manajemen · <a class="font-medium text-slate-700 underline decoration-slate-300 hover:decoration-slate-500" href="index.php">versi lengkap dengan jejak aturan</a></p>
  </footer>
</main>

<!-- ======================================================== bar bawah -->
<div class="no-print fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/90 backdrop-blur">
  <div class="mx-auto flex max-w-5xl items-center gap-3 px-4 py-3">
    <p class="mr-auto text-xs text-slate-600">
      <b class="text-slate-900 tabular-nums" id="hitungDipilih"><?= count($fakta) ?></b> gejala dicentang
      <span class="text-slate-400">·</span>
      <a href="#contoh" class="underline decoration-slate-300 hover:decoration-slate-500">pakai contoh</a>
    </p>
    <button type="submit" form="cek" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition enabled:hover:-translate-y-0.5 enabled:hover:bg-emerald-700 disabled:opacity-40" id="tombolHitung">
      Lihat hasil
    </button>
  </div>
</div>

<script>
(function () {
  // ---- hitung centang + status tombol
  var kotak = Array.prototype.slice.call(document.querySelectorAll('input[name="fakta[]"]'));
  var total = document.getElementById('hitungDipilih');
  var tombol = document.getElementById('tombolHitung');

  function segarkan() {
    var dipilih = kotak.filter(function (k) { return k.checked; });
    total.textContent = dipilih.length;
    tombol.disabled = dipilih.length === 0;
    var perGrup = {};
    dipilih.forEach(function (k) { perGrup[k.dataset.grup] = (perGrup[k.dataset.grup] || 0) + 1; });
    Object.keys(perGrup).forEach(function (g) {
      var el = document.querySelector('[data-grup-hitung="' + g + '"]');
      if (el) el.textContent = perGrup[g] + '/' + el.textContent.split('/')[1];
    });
  }
  kotak.forEach(function (k) { k.addEventListener('change', segarkan); });
  segarkan();

  // ---- angka naik pelan
  document.querySelectorAll('[data-count]').forEach(function (el) {
    var target = parseFloat(el.getAttribute('data-count')) || 0;
    var dec = (String(el.getAttribute('data-count')).split('.')[1] || '').length;
    var mulai = performance.now(), durasi = 900;
    function langkah(t) {
      var p = Math.min(1, (t - mulai) / durasi);
      var eased = 1 - Math.pow(1 - p, 3);
      var v = target * eased;
      el.textContent = dec === 0
        ? v.toLocaleString('id-ID', { maximumFractionDigits: 0 })
        : v.toLocaleString('id-ID', { minimumFractionDigits: dec, maximumFractionDigits: dec });
      if (p < 1) requestAnimationFrame(langkah);
    }
    requestAnimationFrame(langkah);
  });

  // ---- bar tumbuh setelah terlihat
  var bar = document.querySelectorAll('[data-bar]');
  setTimeout(function () {
    bar.forEach(function (b) { b.style.width = b.getAttribute('data-bar') + '%'; });
  }, 200);

  // ---- muncul saat digulir
  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (masuk) {
      masuk.forEach(function (m) {
        if (m.isIntersecting) { m.target.classList.add('in'); io.unobserve(m.target); }
      });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal:not(.in)').forEach(function (el) { io.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
  }

  // ---- tampil / sembunyi masalah 4+
  var tombolSemua = document.querySelector('[data-toggle-semua]');
  if (tombolSemua) {
    tombolSemua.addEventListener('click', function () {
      var extra = document.querySelectorAll('.extra');
      var buka = extra.length && extra[0].classList.contains('hidden');
      extra.forEach(function (el) { el.classList.toggle('hidden', !buka); });
      tombolSemua.textContent = buka ? 'Ringkas jadi 3' : 'Tampilkan semua';
    });
  }
})();
</script>
</body>
</html>