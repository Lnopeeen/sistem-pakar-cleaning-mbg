<?php
/**
 * 20 INDIKATOR PENILAIAN KEBERSIHAN DAPUR SPPG (MBG)
 *
 * Dipakai oleh wizard.php: tiap indikator = satu pertanyaan Ya/Tidak/Sering.
 * Indikator TIDAK menggantikan basis fakta — ia hanya wadah tampilan.
 * Satu indikator berisi 1-3 fakta asli dari $FAKTA, supaya aturan yang butuh
 * dua fakta lintas indikator (mis. R04 drainase + bau) tetap bisa menyala.
 *
 * Acuan penyusunan: HACCP, Permenkes 1096/2011 (jasa boga),
 * Permenkes 2/2023 (higiene sanitasi pangan olahan siap saji), prinsip 5R.
 */

$INDIKATOR = [
    'I01' => [
        'ikon' => '🧽',
        'judul' => 'Lantai, genangan air & keselamatan kerja',
        'tanya' => 'Apakah lantai area produksi berminyak / becek, ada genangan air, atau sudah pernah ada staf terpeleset?',
        'fakta' => ['lantai_berminyak', 'genangan_air', 'insiden_terpeleset'],
    ],
    'I02' => [
        'ikon' => '🕳️',
        'judul' => 'Drainase & saluran air',
        'tanya' => 'Apakah saluran air tersumbat atau aliran pembuangan lambat?',
        'fakta' => ['drainase_tersumbat'],
    ],
    'I03' => [
        'ikon' => '🗑️',
        'judul' => 'Sampah keluar tiap shift',
        'tanya' => 'Apakah sampah menumpuk lebih dari satu shift atau dibiarkan menginap di area produksi?',
        'fakta' => ['sampah_menumpuk', 'sampah_menginap'],
    ],
    'I04' => [
        'ikon' => '♻️',
        'judul' => 'Pemilahan & wadah tertutup',
        'tanya' => 'Apakah sampah organik & anorganik tidak dipisah, atau tempat sampah tanpa tutup?',
        'fakta' => ['sampah_tidak_dipisah', 'tong_tanpa_tutup'],
    ],
    'I05' => [
        'ikon' => '📏',
        'judul' => 'Jarak titik sampah dari area masak',
        'tanya' => 'Apakah titik pembuangan sampah berjarak kurang dari 5 meter dari area masak?',
        'fakta' => ['sampah_dekat_masak'],
    ],
    'I06' => [
        'ikon' => '🪣',
        'judul' => 'Pencucian alat sistem 3 bak',
        'tanya' => 'Apakah pencucian alat tidak memakai sistem 3 bak (cuci – bilas – sanitasi)?',
        'fakta' => ['alat_tidak_3bak'],
    ],
    'I07' => [
        'ikon' => '🧺',
        'judul' => 'Pengeringan alat & pemakaian kain lap',
        'tanya' => 'Apakah alat disimpan dalam keadaan belum kering, atau kain lap dipakai lintas area (meja, lantai, alat)?',
        'fakta' => ['alat_belum_kering', 'kain_lap_serbaguna'],
    ],
    'I08' => [
        'ikon' => '🔪',
        'judul' => 'Talenan & permukaan kontak pangan',
        'tanya' => 'Apakah talenan bahan mentah & matang tidak dipisah, atau meja potong tidak disanitasi antar proses?',
        'fakta' => ['talenan_campur', 'meja_tanpa_sanitasi'],
    ],
    'I09' => [
        'ikon' => '🧤',
        'judul' => 'Alat pelindung diri (APD)',
        'tanya' => 'Apakah staf tidak memakai celemek / hairnet / sarung tangan saat bekerja?',
        'fakta' => ['apd_tidak_lengkap'],
    ],
    'I10' => [
        'ikon' => '🚻',
        'judul' => 'Cuci tangan, toilet & kesehatan staf',
        'tanya' => 'Apakah sabun / hand disinfektan habis, toilet jauh dari area produksi, atau ada staf dengan gejala sakit tetap masuk kerja?',
        'fakta' => ['sabun_habis', 'toilet_jauh', 'staf_sakit_masuk'],
    ],
    'I11' => [
        'ikon' => '🎓',
        'judul' => 'Pelatihan & retensi staf kebersihan',
        'tanya' => 'Apakah belum ada pelatihan higiene sanitasi formal, atau pergantian staf kebersihan lebih dari 3 orang dalam 6 bulan?',
        'fakta' => ['belum_pelatihan', 'turnover_tinggi'],
    ],
    'I12' => [
        'ikon' => '👥',
        'judul' => 'Kecukupan tenaga & rangkap tugas',
        'tanya' => 'Apakah jumlah cleaning di bawah kebutuhan area, atau cleaning merangkap tugas lain (packing / cuci alat)?',
        'fakta' => ['staf_kurang', 'tugas_rangkap'],
    ],
    'I13' => [
        'ikon' => '🕒',
        'judul' => 'Jadwal & cakupan shift cleaning',
        'tanya' => 'Apakah jadwal shift cleaning tumpang tindih / bolong, atau tidak ada shift malam (pra-produksi)?',
        'fakta' => ['jadwal_tumpang', 'tidak_ada_shift_malam'],
    ],
    'I14' => [
        'ikon' => '📘',
        'judul' => 'SOP cleaning tertulis',
        'tanya' => 'Apakah belum ada SOP cleaning tertulis per area?',
        'fakta' => ['tanpa_sop'],
    ],
    'I15' => [
        'ikon' => '📋',
        'judul' => 'Daftar periksa kebersihan harian',
        'tanya' => 'Apakah tidak ada daftar periksa kebersihan harian yang dipakai supervisor?',
        'fakta' => ['tanpa_daftar periksa'],
    ],
    'I16' => [
        'ikon' => '🔎',
        'judul' => 'Inspeksi sanitasi & pencatatan',
        'tanya' => 'Apakah inspeksi sanitasi tidak terjadwal, atau log sanitasi tidak diisi / tidak ada bukti?',
        'fakta' => ['inspeksi_tidak_rutin', 'log_kosong'],
    ],
    'I17' => [
        'ikon' => '🔁',
        'judul' => 'Pola kerja: reaktif atau terjadwal',
        'tanya' => 'Apakah pembersihan hanya dilakukan saat sudah kotor atau setelah ada komplain?',
        'fakta' => ['reaktif_saja'],
    ],
    'I18' => [
        'ikon' => '🐜',
        'judul' => 'Hama, ventilasi & bau',
        'tanya' => 'Apakah hama (lalat / tikus / kecoa) terlihat, ventilasi kurang sehingga ruang lembap, atau bau tidak sedap di dekat saluran?',
        'fakta' => ['hama_terlihat', 'ventilasi_kurang', 'bau_tidak_sedap'],
    ],
    'I19' => [
        'ikon' => '🧪',
        'judul' => 'Penyimpanan & dosis bahan kimia',
        'tanya' => 'Apakah bahan kimia disimpan dekat bahan pangan, dipakai tanpa takaran, atau tanpa label / lembar MSDS?',
        'fakta' => ['kimia_dekat_bahan', 'dosis_tanpa_takaran', 'tanpa_msds'],
    ],
    'I20' => [
        'ikon' => '⚠️',
        'judul' => 'Bukti dampak yang sudah terjadi',
        'tanya' => 'Apakah sudah ada komplain mutu dari penerima manfaat, temuan audit sanitasi, atau produk dibuang karena dugaan cemaran?',
        'fakta' => ['komplain_penerima', 'temuan_audit', 'produk_dibuang'],
    ],
];

/** Label jawaban wizard: hanya dua pilihan */
$JAWABAN_WIZARD = [
    0 => ['label' => 'Tidak', 'cf' => 0.0],
    1 => ['label' => 'Ya',    'cf' => 1.0],
];

/**
 * Aturan yang bisa terpicu oleh satu indikator: seluruh premisnya ada di daftar fakta indikator.
 * Dipakai wizard untuk menampilkan transparansi penalaran ("indikator ini memicu R01, R04").
 */
function ind_at_untuk(array $faktaIndikator, array $aturn): array
{
    $hasil = [];
    foreach ($aturn as $r) {
        $semua = true;
        foreach ($r['if'] as $prem) {
            if (!in_array($prem, $faktaIndikator, true)) { $semua = false; break; }
        }
        if ($semua) $hasil[] = $r['id'];
    }
    return $hasil;
}

/** Cek integritas: setiap fakta harus terwakili tepat satu indikator, dan tidak ada fakta hilang. */
function ind_cek_cakupan(array $indikator, array $fakta): array
{
    $peta = [];
    foreach ($indikator as $kode => $ind) {
        foreach ($ind['fakta'] as $f) {
            $peta[$f][] = $kode;
        }
    }
    $hilang = array_values(array_diff(array_keys($fakta), array_keys($peta)));
    $ganda = [];
    foreach ($peta as $f => $kodes) {
        if (count($kodes) > 1) $ganda[$f] = $kodes;
    }
    $asing = array_values(array_diff(array_keys($peta), array_keys($fakta)));
    return ['hilang' => $hilang, 'ganda' => $ganda, 'asing' => $asing];
}
