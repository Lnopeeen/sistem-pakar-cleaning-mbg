<?php
/** Panel basis pengetahuan: fakta, kaidah, parameter diagnosis */
$labelGrupLokal = $GRUP_FAKTA;
?>
<h2 class="sec-title">Basis aturan (<?= count($ATURAN) ?> kaidah produksi)</h2>
<p class="sec-sub">
  Kaidah lapis pertama menerjemahkan gejala menjadi fakta antara (hipotesis kerja), kaidah lapis kedua menaikkan fakta antara menjadi diagnosis.
  Nilai CF menunjukkan kekuatan kaidah; bila beberapa kaidah menyimpulkan hal yang sama, CF digabung dengan metode noisy-OR.
</p>

<div class="tabel-wrap">
  <table class="tbl compact">
    <thead>
      <tr><th class="c">ID</th><th>Premis (IF)</th><th>Konklusi (THEN)</th><th class="num">CF</th><th>Dasar acuan</th></tr>
    </thead>
    <tbody>
    <?php foreach ($ATURAN as $r): ?>
      <tr>
        <td class="c mono"><?= esc($r['id']) ?></td>
        <td class="kecil"><?= esc(implode(' AND ', array_map('sp_label', $r['if']))) ?></td>
        <td class="kecil"><?= esc(sp_label($r['then'])) ?></td>
        <td class="num mono"><?= angka($r['cf'], 2) ?></td>
        <td class="muted kecil"><?= esc($r['dasar']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<h2 class="sec-title mt">Fakta yang dapat diamati (<?= count($FAKTA) ?>)</h2>
<p class="sec-sub">Semua fakta awal dianggap benar dengan CF = 1,00 karena dinyatakan langsung oleh pengguna berdasarkan observasi.</p>
<div class="fakta-tabel">
  <?php foreach ($labelGrupLokal as $gk => $gn): ?>
    <div class="ft-grup">
      <h4><span class="kode kecil"><?= esc($gk) ?></span> <?= esc($gn) ?></h4>
      <ul class="plain">
        <?php foreach ($FAKTA as $k => $f): if ($f['g'] !== $gk) continue; ?>
          <li><span class="mono kecil muted"><?= esc($k) ?></span> <?= esc($f['label']) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endforeach; ?>
</div>

<h2 class="sec-title mt">Fakta antara (hipotesis kerja)</h2>
<ul class="plain dua-kolom">
  <?php foreach ($FAKTA_ANTARA as $k => $lbl): ?>
    <li><span class="mono kecil muted"><?= esc($k) ?></span> <?= esc($lbl) ?></li>
  <?php endforeach; ?>
</ul>

<h2 class="sec-title mt">Parameter diagnosis &amp; model dampak</h2>
<p class="sec-sub">Severity 1–5, frekuensi maksimum bila likelihood = 5, kerugian per kejadian, dan efektivitas paket aksi.</p>
<div class="tabel-wrap">
  <table class="tbl compact">
    <thead>
      <tr><th class="c">Kode</th><th>Diagnosis</th><th class="c">Sev</th><th class="num">Frek maks</th><th class="num">Kerugian / kejadian</th><th class="num">Efektivitas</th><th class="num">Aksi</th></tr>
    </thead>
    <tbody>
    <?php foreach ($DIAGNOSIS as $kode => $d): ?>
      <tr>
        <td class="c mono"><?= esc($d['kode']) ?></td>
        <td class="kecil"><?= esc($d['nama']) ?></td>
        <td class="c mono"><?= (int) $d['severity'] ?></td>
        <td class="num mono"><?= angka($d['frekMax'], 1) ?>/bln</td>
        <td class="num mono"><?= is_string($d['basisRp']) ? esc($d['basisRp']) . ' × batch' : rp($d['basisRp']) ?></td>
        <td class="num mono"><?= persen($d['efektivitas']) ?></td>
        <td class="num mono"><?= count($d['aksi']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="nota">
  <b>Cara membaca model.</b> Sistem tidak menebak besar kerugian dari udara kosong. Tiap diagnosis memiliki tiga parameter eksplisit:
  keparahan (S), frekuensi maksimum kejadian per bulan, dan kerugian per kejadian. Frekuensi yang dipakai adalah
  <span class="mono">frekMaks × CF diagnosis</span>, lalu dikalikan pengali eksposur bila ada bukti dampak nyata (komplain, temuan audit, produk dibuang).
  Semua angka ini adalah asumsi awal berbasis praktik dapur produksi 3.000 porsi/hari dan harus diganti dengan data aktual sebelum dipakai sebagai dasar keputusan anggaran.
</div>