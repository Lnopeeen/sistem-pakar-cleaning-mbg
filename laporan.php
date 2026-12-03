<?php
/**
 * Ekspor laporan analisis ke Markdown.
 * Menerima payload yang sama dengan formulir fakta, menjalankan ulang mesin,
 * lalu mengirim berkas .md sebagai unduhan. Tidak membaca HTML hasil render.
 */
declare(strict_types=1);
require_once __DIR__ . '/app/engine.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

$fakta = array_values(array_intersect(array_keys($FAKTA), (array) ($_POST['fakta'] ?? [])));
$asumsi = $ASUMSI_DEFAULT;
foreach (['porsi', 'hari_kerja', 'nilai_bahan'] as $k) {
    if (isset($_POST[$k]) && (float) $_POST[$k] > 0) $asumsi[$k] = (float) $_POST[$k];
}

$analisis = sp_analyze($fakta, $asumsi);
$semua = $analisis['diagnoses'];
// terima kode internal maupun kode tampil (DP-xx) supaya ekspor tidak kosong gara-gara salah bentuk
$alias = [];
foreach ($semua as $k => $d) $alias[$d['kode_tampil']] = $k;
$pilih = array_key_exists('pilih', $_POST)
    ? array_values(array_intersect(array_keys($semua), array_map(function ($v) use ($alias) {
        return $alias[$v] ?? $v;
    }, (array) $_POST['pilih'])))
    : array_keys($semua);
if (array_key_exists('pilih', $_POST) && !$pilih && $semua) $pilih = array_keys($semua);
$dipilih = array_intersect_key($semua, array_flip($pilih));
$value = sp_value($dipilih, $asumsi);

$tgl = date('d-m-Y H:i');
$baris = [];
$t = function($s = '') use (&$baris) {
    $baris[] = $s;
};

$t('# Laporan Analisis Cleaning Service — Dapur SPPG (MBG)');
$t();
$t('Metode: **sistem pakar forward chaining** dengan Certainty Factor (noisy-OR) dan lapisan nilai berbasis biaya risiko.');
$t();
$t('| Item | Keterangan |');
$t('| --- | --- |');
$t('| Tanggal analisis | ' . $tgl . ' |');
$t('| Fakta teramati | ' . count($fakta) . ' dari ' . count($FAKTA) . ' fakta |');
$t('| Kaidah dieksekusi | ' . (int) $analisis['iterasi'] . ' dari ' . count($ATURAN) . ' kaidah |');
$t('| Diagnosis terkonfirmasi | ' . count($semua) . ' |');
$t('| Diagnosis diikutkan simulasi | ' . count($dipilih) . ' |');
$t();

$t('## 1. Asumsi model');
$t();
$t('| Asumsi | Nilai |');
$t('| --- | --- |');
$t('| Porsi per hari | ' . number_format($asumsi['porsi'], 0, ',', '.') . ' porsi |');
$t('| Hari kerja per bulan | ' . number_format($asumsi['hari_kerja'], 0, ',', '.') . ' hari |');
$t('| Nilai bahan per porsi | ' . rp($asumsi['nilai_bahan']) . ' |');
$t('| Nilai satu batch produksi | ' . rp(sp_nilai_batch($asumsi)) . ' |');
$t('| Pengali eksposur mutu | ' . angka($analisis['multiplier'], 2) . '× |');
$t();
$t('Nilai batch = (porsi per hari ÷ 3) × nilai bahan per porsi. Pengali eksposur hanya berlaku bila ada bukti dampak yang sudah terjadi.');
$t();

$t('## 2. Fakta teramati');
$t();
if (!$fakta) {
    $t('_Tidak ada fakta yang dipilih._');
} else {
    foreach ($GRUP_FAKTA as $gk => $gnama) {
        $anggota = array_filter($fakta, function ($f) use ($FAKTA, $gk) {
            return ($FAKTA[$f]['g'] ?? '') === $gk;
        });
        if (!$anggota) continue;
        $t('**' . $gk . ' — ' . $gnama . '**');
        $t();
        foreach ($anggota as $f) $t('- ' . $FAKTA[$f]['label']);
        $t();
    }
}

$t('## 3. Ringkasan nilai');
$t();
$t('| Ukuran | Nilai |');
$t('| --- | --- |');
$t('| Biaya risiko sebelum perbaikan | ' . rp($value['risk_before']) . ' / bulan |');
$t('| Biaya risiko setelah paket berjalan penuh | ' . rp($value['risk_after']) . ' / bulan |');
$t('| Penghematan biaya risiko | ' . rp($value['hemat_steady']) . ' / bulan |');
$t('| Biaya rutin paket aksi | ' . rp($value['rutin']) . ' / bulan |');
$t('| Net benefit | ' . rp($value['net_steady']) . ' / bulan |');
$t('| Investasi awal | ' . rp($value['investasi']) . ' (sekali) |');
$t('| Kas kumulatif 6 bulan | ' . rp($value['kumulatif_6']) . ' |');
$t('| Kas kumulatif 12 bulan | ' . rp($value['kumulatif_12']) . ' |');
$t('| Balik modal | ' . ($value['payback'] === null ? 'tidak tercapai dalam 12 bulan' : angka($value['payback'], 1) . ' bulan') . ' |');
$t('| ROI 12 bulan | ' . ($value['roi12'] === null ? '—' : angka($value['roi12'], 0) . '%') . ' |');
$t('| Skor risiko tertinggi | ' . angka($value['skor_maks']) . ' → ' . angka($value['skor_maks_after']) . ' (skala 25) |');
$t('| Rata-rata skor risiko | ' . angka($value['skor_rata']) . ' → ' . angka($value['skor_rata_after']) . ' |');
$t();

$t('## 4. Diagnosis dan paket penanganan');
$t();
if (!$semua) {
    $t('_Tidak ada kaidah diagnosis yang terpenuhi oleh fakta yang dipilih._');
    $t();
} else {
    $n = 0;
    foreach ($semua as $kode => $d) {
        $n++;
        $t('### ' . $n . '. ' . $d['kode_tampil'] . ' — ' . $d['nama']);
        $t();
        $t('- Kategori: ' . $d['kategori']);
        $t('- Severity: ' . $d['severity'] . '/5 · Likelihood: ' . angka($d['likelihood']) . '/5 · Skor risiko: ' . angka($d['risiko']) . '/25 (' . $d['kelas'] . ')');
        $t('- Certainty factor: ' . angka($d['confidence'], 2) . ' (' . persen($d['confidence'], 0) . ')');
        $t('- ' . $d['kpi_nama'] . ': ' . angka($d['frekuensi_before'], 2) . ' → ' . angka($d['frekuensi_after'], 2) . ' ' . $d['kpi_satuan']);
        $t('- Biaya risiko: ' . rp($d['biaya_before']) . ' → ' . rp($d['biaya_after']) . ' per bulan');
        $t('- Efektivitas paket: ' . persen($d['efektivitas']) . ' penurunan frekuensi');
        $t('- Biaya: ' . rp($d['biaya_sekali']) . ' sekali + ' . rp($d['biaya_rutin']) . ' per bulan');
        $t();
        $t('**Akar masalah.** ' . $d['akar']);
        $t();
        $t('**Dampak bila dibiarkan.** ' . $d['dampak']);
        $t();
        $t('| Langkah penanganan | PIC | Durasi | Biaya sekali | Biaya rutin/bln |');
        $t('| --- | --- | --- | --- | --- |');
        foreach ($d['aksi'] as $a) {
            $t('| ' . $a['aksi'] . ' | ' . $a['pic'] . ' | ' . $a['durasi'] . ' | '
                . ($a['sekali'] ? rp($a['sekali']) : '—') . ' | ' . ($a['rutin'] ? rp($a['rutin']) : '—') . ' |');
        }
        $t();
    }
}

$t('## 5. Jejak inferensi forward chaining');
$t();
$t('Tiap putaran: kumpulkan semua kaidah yang premisnya terpenuhi (conflict set), jalankan satu kaidah dengan CF terbesar, tambahkan konklusinya sebagai fakta baru, ulangi sampai tidak ada kaidah yang cocok.');
$t();
$t('| Putaran | Conflict set | Kaidah terpilih | Fakta baru | CF kaidah | CF akumulasi |');
$t('| --- | --- | --- | --- | --- | --- |');
foreach ($analisis['trace'] as $r) {
    $t('| ' . $r['putaran'] . ' | ' . implode(', ', $r['konflik']) . ' | ' . $r['terpilih'] . ' | '
        . $r['then_label'] . ' | ' . angka($r['cf_kaidah_baru'], 2) . ' | ' . angka($r['cf_akumulasi'], 2) . ' |');
}
$t();
$t('Fakta turunan: ' . count($analisis['fakta_antara']));
$t();
$t('| Fakta turunan | CF |');
$t('| --- | --- |');
foreach ($analisis['fakta_antara'] as $f) {
    $t('| ' . sp_label($f) . ' | ' . angka($analisis['cf'][$f], 2) . ' |');
}
$t();

$t('## 6. Simulasi enam bulan');
$t();
$t('Efektivitas naik bertahap (kurva adopsi: ' . implode(' → ', array_map(function ($r) { return persen($r); }, $RAMP_EFEKTIVITAS)) . ' dari efektivitas maksimum). Investasi dikeluarkan pada bulan pertama.');
$t();
$t('| Bulan | Efektivitas | Biaya risiko tersisa | Penghematan | Biaya rutin | Arus kas | Kas kumulatif |');
$t('| --- | --- | --- | --- | --- | --- | --- |');
foreach ($value['bulan'] as $b) {
    $t('| ' . $b['bulan'] . ' | ' . persen($b['efektivitas']) . ' | ' . rp($b['biaya_risiko']) . ' | ' . rp($b['hemat'])
        . ' | ' . rp($b['rutin']) . ' | ' . rp($b['net']) . ' | ' . rp($b['kumulatif']) . ' |');
}
$t();
$t('Proyeksi bulan 7–12 pada efektivitas penuh: kas kumulatif ' . rp($value['kumulatif_12']) . '.');
$t();

$t('## 7. Kesimpulan');
$t();
if (!$semua) {
    $t('Fakta yang dipilih belum cukup untuk menurunkan diagnosis. Tambahkan gejala lain, minimal dua gejala per kelompok masalah, lalu jalankan ulang.');
} else {
    $utama = reset($semua);
    $t('1. Masalah utama: **' . $utama['kode_tampil'] . ' — ' . $utama['nama'] . '** (skor risiko ' . angka($utama['risiko']) . '/25, CF ' . persen($utama['confidence'], 0) . ').');
    $t('2. Total ' . count($semua) . ' diagnosis terkonfirmasi, dengan biaya risiko ' . rp($value['risk_before']) . ' per bulan sebelum perbaikan.');
    $t('3. Paket aksi menurunkan biaya risiko menjadi ' . rp($value['risk_after']) . ' per bulan; net benefit ' . rp($value['net_steady']) . ' per bulan setelah biaya rutin.');
    $t('4. Investasi awal ' . rp($value['investasi']) . ', balik modal ' . ($value['payback'] === null ? 'tidak tercapai dalam 12 bulan' : angka($value['payback'], 1) . ' bulan') . '.');
    $t('5. Urutan pengerjaan mengikuti skor risiko: beresi lebih dulu diagnosis dengan skor tertinggi, karena di situ kerugian per bulan paling besar.');
}
$t();

$t('## 8. Batas model');
$t();
$t('- Seluruh nominal adalah **asumsi awal** yang diturunkan dari praktik dapur produksi 3.000 porsi/hari. Ganti dengan data aktual dapur (klaim, biaya lembur, harga APD, tagihan vendor) sebelum dipakai sebagai dasar anggaran.');
$t('- Skor risiko memakai severity subjektif 1–5 dari pakar; bila tersedia, ganti dengan matriks risiko resmi instansi.');
$t('- Nilai CF kaidah mencerminkan keyakinan pakar, bukan probabilitas statistik.');
$t('- Model belum menghitung biaya peluang dan dampak reputasi.');
$t();

$isi = implode("\n", $baris) . "\n";
$nama = 'laporan-analisis-cleaning-' . date('Ymd-Hi') . '.md';

header('Content-Type: text/markdown; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nama . '"');
header('Content-Length: ' . strlen($isi));
echo $isi;