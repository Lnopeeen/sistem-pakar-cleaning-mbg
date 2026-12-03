<?php
/**
 * MESIN INFERENSI FORWARD CHAINING + MODEL NILAI (VALUE)
 *
 * Alur:
 *   1. Fakta awal (gejala teramati) dimasukkan dengan CF = 1.0
 *   2. Siklus FC: MATCH -> CONFLICT SET -> CONFLICT RESOLUTION -> FIRE -> ulangi
 *   3. CF konklusi digabung dengan metode noisy-OR: CF = CF1 + CF2(1 - CF1)
 *   4. Diagnosis terkonfirmasi -> bobot risiko -> paket aksi -> proyeksi nilai
 */

require_once __DIR__ . '/knowledge_base.php';

/** Nilai satu batch produksi (Rp) = (porsi/hari : 3) x nilai bahan per porsi */
function sp_nilai_batch(array $asumsi): float
{
    $porsi = max(1, (float) ($asumsi['porsi'] ?? 3000));
    $bahan = max(1, (float) ($asumsi['nilai_bahan'] ?? 10000));
    return ($porsi / 3.0) * $bahan;
}

/** Kerugian per kejadian (Rp) — bisa berupa nominal tetap atau kelipatan batch */
function sp_basis_rp($basisRp, array $asumsi): float
{
    if (is_string($basisRp) && strpos($basisRp, 'batch:') === 0) {
        $faktor = (float) substr($basisRp, 6);
        return $faktor * sp_nilai_batch($asumsi);
    }
    return (float) $basisRp;
}

/** Label tampilan untuk sebuah fakta (awal / antara / diagnosis) */
function sp_label(string $key): string
{
    global $FAKTA, $FAKTA_ANTARA, $DIAGNOSIS;
    if (isset($FAKTA[$key])) return $FAKTA[$key]['label'];
    if (isset($FAKTA_ANTARA[$key])) return $FAKTA_ANTARA[$key];
    if (isset($DIAGNOSIS[$key])) return $DIAGNOSIS[$key]['kode'] . ' — ' . $DIAGNOSIS[$key]['nama'];
    return $key;
}

/** Teks kaidah: IF ... AND ... THEN ... */
function sp_rule_text(array $rule): string
{
    $prem = array_map('sp_label', $rule['if']);
    return 'IF ' . implode(' AND ', $prem) . ' THEN ' . sp_label($rule['then']);
}

/**
 * MESIN FORWARD CHAINING
 * @param array<string,float> $cfAwal  kekuatan bukti per fakta (0..1). Default 1.0.
 *   Dipakai wizard 3 jawaban: "Ya" = 0.8 (bukti sedang), "Ya & sering" = 1.0 (bukti kuat).
 * @return array{cf:array<string,float>,trace:array,fired:array<int,string>,iterasi:int}
 */
function sp_infer(array $faktaTerpilih, array $cfAwal = []): array
{
    global $ATURAN;

    $cf = [];
    foreach ($faktaTerpilih as $f) {
        $nilai = isset($cfAwal[$f]) ? (float) $cfAwal[$f] : 1.0;
        $cf[$f] = max(0.05, min(1.0, $nilai));
    }

    $fired = [];
    $trace = [];
    $iterasi = 0;
    $dipakai = [];

    while ($iterasi < 80) {
        // --- MATCH: kaidah yang seluruh premisnya terpenuhi & belum dijalankan
        $kandidat = [];
        foreach ($ATURAN as $rule) {
            if (isset($dipakai[$rule['id']])) continue;
            $ok = true;
            $minCf = 1.0;
            foreach ($rule['if'] as $prem) {
                if (!isset($cf[$prem]) || $cf[$prem] <= 0) { $ok = false; break; }
                $minCf = min($minCf, $cf[$prem]);
            }
            if (!$ok) continue;
            $kandidat[$rule['id']] = ['rule' => $rule, 'cf' => $rule['cf'] * $minCf];
        }

        if (!$kandidat) break;

        // --- CONFLICT RESOLUTION: prioritas CF terbesar, lalu id kaidah
        uasort($kandidat, function ($a, $b) {
            if (abs($b['cf'] - $a['cf']) < 1e-9) return strcmp($a['rule']['id'], $b['rule']['id']);
            return $b['cf'] <=> $a['cf'];
        });

        $terpilih = reset($kandidat);
        $rule = $terpilih['rule'];
        $cfBaru = $terpilih['cf'];
        $then = $rule['then'];

        // --- FIRE: konklusi menjadi fakta baru, CF digabung (noisy-OR)
        $cfLama = $cf[$then] ?? 0.0;
        $cfGabung = $cfLama <= 0 ? $cfBaru : ($cfLama + $cfBaru * (1 - $cfLama));
        $cf[$then] = round($cfGabung, 4);

        $dipakai[$rule['id']] = true;
        $fired[] = $rule['id'];
        $iterasi++;

        $trace[] = [
            'putaran'      => $iterasi,
            'konflik'      => array_keys($kandidat),
            'terpilih'     => $rule['id'],
            'premis'       => $rule['if'],
            'then'         => $then,
            'then_label'   => sp_label($then),
            'cf_kaidah'    => $rule['cf'],
            'cf_kaidah_baru' => round($cfBaru, 4),
            'cf_lama'      => round($cfLama, 4),
            'cf_akumulasi' => $cf[$then],
            'dasar'        => $rule['dasar'] ?? '',
        ];
    }

    return ['cf' => $cf, 'trace' => $trace, 'fired' => $fired, 'iterasi' => $iterasi];
}

/**
 * ANALISIS LENGKAP: inferensi -> diagnosis -> risiko -> paket solusi
 */
function sp_analyze(array $faktaTerpilih, array $asumsi, array $cfAwal = []): array
{
    global $DIAGNOSIS;

    $infer = sp_infer($faktaTerpilih, $cfAwal);
    $cf = $infer['cf'];

    // Dampak mutu yang sudah terealisasi -> pengali risiko
    $eksposur = isset($cf['i_eksposur_mutu']) ? $cf['i_eksposur_mutu'] : 0.0;
    $multiplier = 1.0 + 0.25 * $eksposur;   // maksimal +25%

    $hasil = [];
    foreach ($DIAGNOSIS as $kode => $d) {
        if (!isset($cf[$kode]) || $cf[$kode] <= 0) continue;

        $conf = min(1.0, $cf[$kode]);
        $likelihood = $conf * 5.0;                             // 0..5
        $risk = $d['severity'] * $likelihood;                   // 0..25
        $basis = sp_basis_rp($d['basisRp'], $asumsi);
        $before = $basis * $d['frekMax'] * $conf * $multiplier; // Rp/bulan
        $afterSteady = $before * (1 - $d['efektivitas']);

        $sekali = 0; $rutin = 0;
        foreach ($d['aksi'] as $a) { $sekali += $a['sekali']; $rutin += $a['rutin']; }

        $frekuensiBefore = $d['frekMax'] * $conf;
        $frekuensiAfter = $frekuensiBefore * (1 - $d['efektivitas']);

        $hasil[$kode] = [
            'kode' => $kode,
            'kode_tampil' => $d['kode'],
            'nama' => $d['nama'],
            'kategori' => $d['kategori'],
            'severity' => $d['severity'],
            'confidence' => $conf,
            'likelihood' => $likelihood,
            'risiko' => $risk,
            'risiko_after' => $d['severity'] * $likelihood * (1 - $d['efektivitas']),
            'kelas' => sp_kelas_risiko($risk),
            'akar' => $d['akar'],
            'dampak' => $d['dampak'],
            'basis' => $basis,
            'frekuensi_before' => $frekuensiBefore,
            'frekuensi_after' => $frekuensiAfter,
            'kpi_nama' => $d['kpi']['nama'],
            'kpi_satuan' => $d['kpi']['satuan'],
            'biaya_before' => $before,
            'biaya_after' => $afterSteady,
            'efektivitas' => $d['efektivitas'],
            'biaya_sekali' => $sekali,
            'biaya_rutin' => $rutin,
            'aksi' => $d['aksi'],
        ];
    }

    // urutkan: skor risiko terbesar dulu
    uasort($hasil, function ($a, $b) {
        if (abs($b['risiko'] - $a['risiko']) < 1e-9) return strcmp($a['kode'], $b['kode']);
        return $b['risiko'] <=> $a['risiko'];
    });

    return [
        'cf' => $cf,
        'trace' => $infer['trace'],
        'fired' => $infer['fired'],
        'iterasi' => $infer['iterasi'],
        'diagnoses' => $hasil,
        'eksposur' => $eksposur,
        'multiplier' => $multiplier,
        'fakta_antara' => array_values(array_filter(array_keys($cf), function ($k) {
            return strpos($k, 'i_') === 0;
        })),
        'rule_aktif' => array_values(array_filter($infer['fired'], function ($id) {
            return true;
        })),
    ];
}

function sp_kelas_risiko(float $risk): string
{
    if ($risk >= 20) return 'Ekstrem';
    if ($risk >= 15) return 'Tinggi';
    if ($risk >= 8)  return 'Sedang';
    return 'Rendah';
}

/** Warna kelas risiko (dipakai CSS/legend) */
function sp_warna_risiko(string $kelas): string
{
    return ['Ekstrem' => 'ekstrem', 'Tinggi' => 'tinggi', 'Sedang' => 'sedang', 'Rendah' => 'rendah'][$kelas] ?? 'rendah';
}

/**
 * SIMULASI 6 BULAN + PROYEKSI 12 BULAN
 * Ramp efektivitas menggambarkan adopsi bertahap: bulan 1 belum penuh.
 */
function sp_simulasi(array $dipilih, array $asumsi): array
{
    global $RAMP_EFEKTIVITAS;

    $bulan = [];
    $investasi = 0; $rutin = 0; $riskBefore = 0; $riskAfterFull = 0;
    foreach ($dipilih as $d) {
        $investasi += $d['biaya_sekali'];
        $rutin += $d['biaya_rutin'];
        $riskBefore += $d['biaya_before'];
        $riskAfterFull += $d['biaya_after'];
    }

    $kumulatif = 0.0;
    $kumulatifSebelum = 0.0;
    $bulanPayback = null;

    foreach ($RAMP_EFEKTIVITAS as $i => $ramp) {
        $m = $i + 1;
        $after = 0.0;
        foreach ($dipilih as $d) {
            $after += $d['biaya_before'] * (1 - $d['efektivitas'] * $ramp);
        }
        $hemat = $riskBefore - $after;
        $net = $hemat - $rutin;

        if ($m === 1) $net -= $investasi;   // investasi dikeluarkan di bulan 1

        $kumulatifSebelum = $kumulatif;
        $kumulatif += $net;

        // titik balik investasi: interpolasi di dalam bulan berjalan
        if ($bulanPayback === null && $kumulatif >= 0) {
            $awal = $kumulatifSebelum;
            $bulanPayback = $awal < 0 ? round($m - 1 + (abs($awal) / max(1, $net)), 1) : (float) $m;
        }

        $bulan[] = [
            'bulan' => $m,
            'efektivitas' => $ramp,
            'biaya_risiko' => $after,
            'hemat' => $hemat,
            'rutin' => $rutin,
            'net' => $net,
            'kumulatif' => $kumulatif,
        ];
    }

    // Proyeksi bulan 7-12 pada efektivitas penuh
    $netSteady = ($riskBefore - $riskAfterFull) - $rutin;
    $kum12 = $kumulatif;
    for ($m = 7; $m <= 12; $m++) {
        $kum12 += $netSteady;
    }

    if ($bulanPayback === null && $netSteady > 0 && $kumulatif < 0) {
        // balik modal setelah bulan 6
        $bulanPayback = round(6 + (abs($kumulatif) / $netSteady), 1);
    }

    $roi12 = $investasi > 0 ? ($kum12 / $investasi) * 100 : null;

    return [
        'bulan' => $bulan,
        'investasi' => $investasi,
        'rutin' => $rutin,
        'risk_before' => $riskBefore,
        'risk_after' => $riskAfterFull,
        'hemat_steady' => $riskBefore - $riskAfterFull,
        'net_steady' => $netSteady,
        'kumulatif_6' => $kumulatif,
        'kumulatif_12' => $kum12,
        'payback' => $bulanPayback,
        'roi12' => $roi12,
    ];
}

/** Ringkasan nilai (VALUE) dari diagnosis terpilih */
function sp_value(array $dipilih, array $asumsi): array
{
    $sim = sp_simulasi($dipilih, $asumsi);

    $riskSkor = []; $riskSkorAfter = []; $jumlahTinggi = 0; $jumlahTinggiAfter = 0;
    foreach ($dipilih as $d) {
        $riskSkor[] = $d['risiko'];
        $riskSkorAfter[] = $d['risiko_after'];
        if ($d['risiko'] >= 15) $jumlahTinggi++;
        if ($d['risiko_after'] >= 15) $jumlahTinggiAfter++;
    }

    return $sim + [
        'jumlah_diagnosis' => count($dipilih),
        'skor_maks' => $riskSkor ? max($riskSkor) : 0,
        'skor_maks_after' => $riskSkorAfter ? max($riskSkorAfter) : 0,
        'skor_rata' => $riskSkor ? array_sum($riskSkor) / count($riskSkor) : 0,
        'skor_rata_after' => $riskSkorAfter ? array_sum($riskSkorAfter) / count($riskSkorAfter) : 0,
        'jumlah_tinggi' => $jumlahTinggi,
        'jumlah_tinggi_after' => $jumlahTinggiAfter,
    ];
}

// ---------- helper format ----------
function rp($n, bool $ringkas = false): string
{
    if ($n === null) return '—';
    $n = (float) $n;
    if ($ringkas && abs($n) >= 1000000) return 'Rp ' . number_format($n / 1000000, 1, ',', '.') . ' jt';
    return 'Rp ' . number_format($n, 0, ',', '.');
}

function angka($n, int $desimal = 1): string
{
    return number_format((float) $n, $desimal, ',', '.');
}

function persen($f, int $desimal = 0): string
{
    return number_format((float) $f * 100, $desimal, ',', '.') . '%';
}