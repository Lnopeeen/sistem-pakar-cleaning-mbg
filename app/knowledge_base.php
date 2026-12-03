<?php
/**
 * BASIS PENGETAHUAN SISTEM PAKAR
 * Domain : Analisis & Penanganan Masalah Cleaning Service
 * Objek  : Dapur Produksi SPPG (program Makan Bergizi Gratis / MBG)
 * Acuan  : Prinsip HACCP, Permenkes No. 1096/2011 (Jasa Boga),
 *          Permenkes No. 2/2023 (Higiene Sanitasi Pangan Olahan Siap Saji),
 *          Prinsip 5R (Ringkas, Rapi, Resik, Rawat, Rajin), CPOB higiene personel.
 *
 * Struktur:
 *   FAKTA  : gejala / bukti lapangan yang bisa diamati supervisor (fakta awal, CF = 1.0)
 *   ATURAN : kaidah produksi IF <premis> THEN <konklusi> [CF]
 *            - konklusi bisa berupa FAKTA ANTARA (i_*) atau DIAGNOSIS (D01..D12)
 *   DIAGNOSIS : masalah yang terkonfirmasi + bobot risiko + paket solusi terukur
 *
 * Semua angka biaya adalah ASUMSI MODEL yang bisa diubah (lihat $ASUMSI_DEFAULT).
 */

// ============================================================
// 1. FAKTA / GEJALA LAPANGAN  (39 butir, dikelompokkan)
// ============================================================
$FAKTA = [
    'lantai_berminyak'   => ['g' => 'A', 'label' => 'Lantai berminyak / becek setelah pembersihan'],
    'genangan_air'       => ['g' => 'A', 'label' => 'Genangan air di area cuci & jalur produksi'],
    'drainase_tersumbat' => ['g' => 'A', 'label' => 'Saluran air tersumbat, aliran lambat'],
    'insiden_terpeleset' => ['g' => 'A', 'label' => 'Sudah ada staf terpeleset / terjatuh'],

    'sampah_menumpuk'    => ['g' => 'B', 'label' => 'Sampah menumpuk lebih dari satu shift'],
    'sampah_tidak_dipisah' => ['g' => 'B', 'label' => 'Sampah organik & anorganik tidak dipisah'],
    'sampah_menginap'    => ['g' => 'B', 'label' => 'Sampah dibiarkan menginap di area produksi'],
    'tong_tanpa_tutup'   => ['g' => 'B', 'label' => 'Tempat sampah tanpa tutup'],

    'alat_tidak_3bak'    => ['g' => 'C', 'label' => 'Pencucian alat tidak 3 bak (cuci–bilas–sanitasi)'],
    'alat_belum_kering'  => ['g' => 'C', 'label' => 'Alat disimpan sebelum kering sempurna'],
    'kain_lap_serbaguna' => ['g' => 'C', 'label' => 'Kain lap dipakai lintas area (meja, lantai, alat)'],
    'talenan_campur'     => ['g' => 'C', 'label' => 'Talenan bahan mentah & matang tidak dipisah'],
    'meja_tanpa_sanitasi'=> ['g' => 'C', 'label' => 'Meja potong tidak disanitasi antar proses'],

    'apd_tidak_lengkap'  => ['g' => 'D', 'label' => 'Staf tanpa celemek / hairnet / sarung tangan'],
    'sabun_habis'        => ['g' => 'D', 'label' => 'Sabun / hand disinfektan habis di wastafel'],
    'staf_sakit_masuk'   => ['g' => 'D', 'label' => 'Staf dengan gejala sakit tetap masuk kerja'],
    'toilet_jauh'        => ['g' => 'D', 'label' => 'Toilet jauh dari area produksi (akses > 2 menit)'],
    'belum_pelatihan'    => ['g' => 'D', 'label' => 'Belum ada pelatihan higiene sanitasi formal'],

    'staf_kurang'        => ['g' => 'E', 'label' => 'Jumlah cleaning di bawah rasio kebutuhan area'],
    'tugas_rangkap'      => ['g' => 'E', 'label' => 'Cleaning merangkap tugas lain (packing / cuci alat)'],
    'jadwal_tumpang'     => ['g' => 'E', 'label' => 'Jadwal shift cleaning tumpang tindih / bolong'],
    'tidak_ada_shift_malam' => ['g' => 'E', 'label' => 'Tidak ada cleaning shift malam / pra-produksi'],
    'turnover_tinggi'    => ['g' => 'E', 'label' => 'Pergantian staf kebersihan tinggi (> 3 orang / 6 bulan)'],

    'tanpa_sop'          => ['g' => 'F', 'label' => 'Belum ada SOP cleaning tertulis per area'],
    'tanpa_daftar periksa'    => ['g' => 'F', 'label' => 'Tidak ada daftar periksa kebersihan harian'],
    'inspeksi_tidak_rutin' => ['g' => 'F', 'label' => 'Inspeksi sanitasi tidak terjadwal'],
    'log_kosong'         => ['g' => 'F', 'label' => 'Log sanitasi tidak diisi / tidak ada bukti'],
    'reaktif_saja'       => ['g' => 'F', 'label' => 'Pembersihan hanya saat kotor atau ada komplain'],

    'hama_terlihat'      => ['g' => 'G', 'label' => 'Hama (lalat / tikus / kecoa) terlihat di area'],
    'ventilasi_kurang'   => ['g' => 'G', 'label' => 'Ventilasi / exhaust kurang, ruang lembap'],
    'bau_tidak_sedap'    => ['g' => 'G', 'label' => 'Bau tidak sedap di dekat sampah / saluran'],
    'sampah_dekat_masak' => ['g' => 'G', 'label' => 'Titik sampah < 5 m dari area masak'],
    'kimia_dekat_bahan'  => ['g' => 'G', 'label' => 'Bahan kimia disimpan dekat bahan pangan'],
    'dosis_tanpa_takaran'=> ['g' => 'G', 'label' => 'Dosis bahan kimia tanpa takaran (over-dosing)'],
    'tanpa_msds'         => ['g' => 'G', 'label' => 'Tidak ada label / lembar MSDS bahan kimia'],

    'komplain_penerima'  => ['g' => 'H', 'label' => 'Sudah ada komplain mutu / cemaran dari penerima manfaat'],
    'temuan_audit'       => ['g' => 'H', 'label' => 'Sudah ada temuan audit / inspeksi sanitasi'],
    'produk_dibuang'     => ['g' => 'H', 'label' => 'Produk dibuang karena dugaan cemaran'],
];

// Kelompok fakta untuk tampilan formulir
$GRUP_FAKTA = [
    'A' => 'Lantai, drainase & keselamatan kerja',
    'B' => 'Pengelolaan sampah',
    'C' => 'Peralatan & permukaan kontak pangan',
    'D' => 'Higiene personel & APD',
    'E' => 'Tenaga kerja & penjadwalan',
    'F' => 'Sistem, SOP & monitoring',
    'G' => 'Hama, udara & bahan kimia',
    'H' => 'Bukti dampak yang sudah terjadi',
];

// ============================================================
// 2. FAKTA ANTARA (hipotesis kerja) — diberi label untuk trace
// ============================================================
$FAKTA_ANTARA = [
    'i_lantai_buruk'     => 'Sanitasi lantai tidak memenuhi standar',
    'i_risiko_slip'      => 'Risiko terpeleset tinggi (sudah terbukti)',
    'i_drainase_buruk'   => 'Drainase tidak berfungsi baik',
    'i_sampah_liar'      => 'Pengelolaan sampah tidak terkendali',
    'i_pemilahan_lemah'  => 'Pemilahan sampah tidak berjalan',
    'i_alat_buruk'       => 'Sanitasi peralatan tidak memenuhi standar',
    'i_silang_cemar'     => 'Risiko kontaminasi silang tinggi',
    'i_permukaan_buruk'  => 'Permukaan kontak pangan tidak tersanitasi',
    'i_higiene_rendah'   => 'Kepatuhan higiene personel rendah',
    'i_beban_lebih'      => 'Beban kerja cleaning melebihi kapasitas',
    'i_jadwal_buruk'     => 'Penjadwalan & cakupan shift tidak efektif',
    'i_kompetensi_rendah'=> 'Kompetensi & retensi staf rendah',
    'i_dokumen_lemah'    => 'Sistem dokumen (SOP / daftar periksa) belum ada',
    'i_monitoring_lemah' => 'Monitoring reaktif, tanpa inspeksi & pencatatan',
    'i_hama_tinggi'      => 'Risiko hama tinggi',
    'i_udara_buruk'      => 'Kualitas udara & bau tidak terkendali',
    'i_kimia_tidak_aman' => 'Penyimpanan & penggunaan kimia tidak aman',
    'i_eksposur_mutu'    => 'Dampak mutu sudah terealisasi (komplain / temuan / buang produk)',
];

// ============================================================
// 3. BASIS ATURAN (forward chaining) — 52 kaidah
//    cf = kekuatan kaidah (certainty factor) 0..1
// ============================================================
$ATURAN = [
    // --- Lapis 1: gejala -> fakta antara -------------------------------
    ['id' => 'R01', 'if' => ['lantai_berminyak', 'genangan_air'],        'then' => 'i_lantai_buruk',      'cf' => 0.70, 'dasar' => 'Permenkes 1096/2011: lantai harus kering, tidak licin, air tidak menggenang'],
    ['id' => 'R02', 'if' => ['lantai_berminyak', 'insiden_terpeleset'],  'then' => 'i_risiko_slip',       'cf' => 0.80, 'dasar' => 'K3: lantai licin + riwayat insiden = hazard nyata'],
    ['id' => 'R03', 'if' => ['drainase_tersumbat', 'genangan_air'],      'then' => 'i_drainase_buruk',    'cf' => 0.75, 'dasar' => 'Sistem pembuangan wajib lancar, tidak berbalik arah'],
    ['id' => 'R04', 'if' => ['drainase_tersumbat', 'bau_tidak_sedap'],   'then' => 'i_drainase_buruk',    'cf' => 0.60, 'dasar' => 'Bau dari saluran = penumpukan bahan organik'],

    ['id' => 'R05', 'if' => ['sampah_menumpuk', 'sampah_menginap'],      'then' => 'i_sampah_liar',       'cf' => 0.80, 'dasar' => 'Sampah harus diangkut tiap akhir shift (HACCP prinsip 5)'],
    ['id' => 'R06', 'if' => ['sampah_tidak_dipisah', 'tong_tanpa_tutup'],'then' => 'i_pemilahan_lemah',    'cf' => 0.70, 'dasar' => 'Pemilahan & wadah tertutup wajib'],
    ['id' => 'R07', 'if' => ['sampah_menginap', 'sampah_dekat_masak'],   'then' => 'i_sampah_liar',       'cf' => 0.65, 'dasar' => 'Sampah dekat area masak memperbesar risiko cemaran'],

    ['id' => 'R08', 'if' => ['alat_tidak_3bak', 'alat_belum_kering'],    'then' => 'i_alat_buruk',        'cf' => 0.80, 'dasar' => 'Pencucian 3 bak + pengeringan = syarat sanitasi alat'],
    ['id' => 'R09', 'if' => ['kain_lap_serbaguna', 'talenan_campur'],    'then' => 'i_silang_cemar',      'cf' => 0.85, 'dasar' => 'Kode warna alat & lap mencegah kontaminasi silang'],
    ['id' => 'R10', 'if' => ['meja_tanpa_sanitasi', 'kain_lap_serbaguna'],'then' => 'i_permukaan_buruk',  'cf' => 0.70, 'dasar' => 'Permukaan kontak pangan wajib disanitasi antar proses'],
    ['id' => 'R11', 'if' => ['meja_tanpa_sanitasi', 'alat_belum_kering'],'then' => 'i_permukaan_buruk',   'cf' => 0.55, 'dasar' => 'Permukaan lembap + alat lembap = biofilm'],

    ['id' => 'R12', 'if' => ['apd_tidak_lengkap', 'belum_pelatihan'],    'then' => 'i_higiene_rendah',    'cf' => 0.75, 'dasar' => 'APD & pelatihan higiene personel wajib'],
    ['id' => 'R13', 'if' => ['sabun_habis'],                             'then' => 'i_higiene_rendah',    'cf' => 0.55, 'dasar' => 'Fasilitas cuci tangan wajib tersedia & terisi'],
    ['id' => 'R14', 'if' => ['staf_sakit_masuk', 'apd_tidak_lengkap'],   'then' => 'i_higiene_rendah',    'cf' => 0.60, 'dasar' => 'Staf sakit dilarang menangani pangan'],
    ['id' => 'R15', 'if' => ['toilet_jauh', 'belum_pelatihan'],          'then' => 'i_higiene_rendah',    'cf' => 0.45, 'dasar' => 'Akses toilet jauh menurunkan kepatuhan cuci tangan'],

    ['id' => 'R16', 'if' => ['staf_kurang', 'tugas_rangkap'],            'then' => 'i_beban_lebih',       'cf' => 0.80, 'dasar' => 'Perhitungan beban kerja & formasi minimum'],
    ['id' => 'R17', 'if' => ['staf_kurang', 'jadwal_tumpang'],           'then' => 'i_jadwal_buruk',      'cf' => 0.70, 'dasar' => 'Kekurangan tenaga memicu jadwal bolong'],
    ['id' => 'R18', 'if' => ['jadwal_tumpang', 'tidak_ada_shift_malam'], 'then' => 'i_jadwal_buruk',      'cf' => 0.80, 'dasar' => 'Sanitasi pra-produksi wajib ada sebelum shift masak'],
    ['id' => 'R19', 'if' => ['turnover_tinggi', 'belum_pelatihan'],      'then' => 'i_kompetensi_rendah', 'cf' => 0.75, 'dasar' => 'Tanpa jalur pelatihan, staf baru tidak kompeten & cepat keluar'],
    ['id' => 'R20', 'if' => ['turnover_tinggi', 'tugas_rangkap'],        'then' => 'i_kompetensi_rendah', 'cf' => 0.60, 'dasar' => 'Beban rangkap mempercepat pengunduran diri'],

    ['id' => 'R21', 'if' => ['tanpa_sop', 'tanpa_daftar periksa'],            'then' => 'i_dokumen_lemah',     'cf' => 0.85, 'dasar' => 'Sistem HACCP mensyaratkan prosedur tertulis & rekaman'],
    ['id' => 'R22', 'if' => ['inspeksi_tidak_rutin', 'reaktif_saja'],    'then' => 'i_monitoring_lemah',  'cf' => 0.80, 'dasar' => 'Verifikasi (HACCP prinsip 6) wajib terjadwal'],
    ['id' => 'R23', 'if' => ['log_kosong', 'tanpa_daftar periksa'],           'then' => 'i_monitoring_lemah',  'cf' => 0.70, 'dasar' => 'Tanpa rekaman, pengendalian tidak dapat dibuktikan'],
    ['id' => 'R24', 'if' => ['tanpa_sop', 'inspeksi_tidak_rutin'],       'then' => 'i_dokumen_lemah',     'cf' => 0.55, 'dasar' => 'Tidak ada acuan baku untuk inspeksi'],

    ['id' => 'R25', 'if' => ['hama_terlihat', 'sampah_dekat_masak'],     'then' => 'i_hama_tinggi',       'cf' => 0.80, 'dasar' => 'Pest control & penempatan titik sampah'],
    ['id' => 'R26', 'if' => ['hama_terlihat', 'sampah_menginap'],        'then' => 'i_hama_tinggi',       'cf' => 0.65, 'dasar' => 'Sampah menginap = sumber pakan hama'],
    ['id' => 'R27', 'if' => ['ventilasi_kurang', 'bau_tidak_sedap'],     'then' => 'i_udara_buruk',       'cf' => 0.70, 'dasar' => 'Ventilasi & exhaust wajib memadai'],
    ['id' => 'R28', 'if' => ['kimia_dekat_bahan', 'dosis_tanpa_takaran'],'then' => 'i_kimia_tidak_aman',  'cf' => 0.85, 'dasar' => 'Bahan kimia wajib terpisah & dosis terukur'],
    ['id' => 'R29', 'if' => ['tanpa_msds', 'kimia_dekat_bahan'],         'then' => 'i_kimia_tidak_aman',  'cf' => 0.55, 'dasar' => 'MSDS & label wajib tersedia'],

    ['id' => 'R30', 'if' => ['komplain_penerima', 'temuan_audit'],       'then' => 'i_eksposur_mutu',     'cf' => 0.80, 'dasar' => 'Komplain + temuan audit = risiko mutu terealisasi'],
    ['id' => 'R31', 'if' => ['produk_dibuang'],                          'then' => 'i_eksposur_mutu',     'cf' => 0.65, 'dasar' => 'Pembuangan produk = kerugian bahan baku'],
    ['id' => 'R32', 'if' => ['temuan_audit', 'inspeksi_tidak_rutin'],    'then' => 'i_eksposur_mutu',     'cf' => 0.55, 'dasar' => 'Temuan berulang karena tidak ada verifikasi internal'],

    // --- Lapis 2: fakta antara -> diagnosis ----------------------------
    ['id' => 'R33', 'if' => ['i_lantai_buruk'],                          'then' => 'D01', 'cf' => 0.70, 'dasar' => 'Kaidah diagnosis DP-01'],
    ['id' => 'R34', 'if' => ['i_risiko_slip'],                           'then' => 'D01', 'cf' => 0.80, 'dasar' => 'Kaidah diagnosis DP-01'],
    ['id' => 'R35', 'if' => ['i_drainase_buruk'],                        'then' => 'D01', 'cf' => 0.70, 'dasar' => 'Kaidah diagnosis DP-01'],
    ['id' => 'R36', 'if' => ['i_sampah_liar'],                           'then' => 'D02', 'cf' => 0.75, 'dasar' => 'Kaidah diagnosis DP-02'],
    ['id' => 'R37', 'if' => ['i_pemilahan_lemah'],                       'then' => 'D02', 'cf' => 0.60, 'dasar' => 'Kaidah diagnosis DP-02'],
    ['id' => 'R38', 'if' => ['i_alat_buruk'],                            'then' => 'D03', 'cf' => 0.75, 'dasar' => 'Kaidah diagnosis DP-03'],
    ['id' => 'R39', 'if' => ['i_silang_cemar'],                          'then' => 'D03', 'cf' => 0.85, 'dasar' => 'Kaidah diagnosis DP-03'],
    ['id' => 'R40', 'if' => ['i_higiene_rendah'],                        'then' => 'D04', 'cf' => 0.75, 'dasar' => 'Kaidah diagnosis DP-04'],
    ['id' => 'R41', 'if' => ['i_beban_lebih'],                           'then' => 'D05', 'cf' => 0.80, 'dasar' => 'Kaidah diagnosis DP-05'],
    ['id' => 'R42', 'if' => ['i_jadwal_buruk'],                          'then' => 'D06', 'cf' => 0.75, 'dasar' => 'Kaidah diagnosis DP-06'],
    ['id' => 'R43', 'if' => ['i_kompetensi_rendah'],                     'then' => 'D07', 'cf' => 0.70, 'dasar' => 'Kaidah diagnosis DP-07'],
    ['id' => 'R44', 'if' => ['turnover_tinggi', 'tanpa_sop'],            'then' => 'D07', 'cf' => 0.55, 'dasar' => 'Kaidah diagnosis DP-07'],
    ['id' => 'R45', 'if' => ['i_dokumen_lemah'],                         'then' => 'D08', 'cf' => 0.80, 'dasar' => 'Kaidah diagnosis DP-08'],
    ['id' => 'R46', 'if' => ['i_monitoring_lemah'],                      'then' => 'D09', 'cf' => 0.75, 'dasar' => 'Kaidah diagnosis DP-09'],
    ['id' => 'R47', 'if' => ['i_eksposur_mutu', 'tanpa_daftar periksa'],      'then' => 'D09', 'cf' => 0.60, 'dasar' => 'Kaidah diagnosis DP-09'],
    ['id' => 'R48', 'if' => ['i_hama_tinggi'],                           'then' => 'D10', 'cf' => 0.75, 'dasar' => 'Kaidah diagnosis DP-10'],
    ['id' => 'R49', 'if' => ['i_udara_buruk'],                           'then' => 'D10', 'cf' => 0.65, 'dasar' => 'Kaidah diagnosis DP-10'],
    ['id' => 'R50', 'if' => ['i_kimia_tidak_aman'],                      'then' => 'D11', 'cf' => 0.80, 'dasar' => 'Kaidah diagnosis DP-11'],
    ['id' => 'R51', 'if' => ['i_permukaan_buruk'],                       'then' => 'D12', 'cf' => 0.75, 'dasar' => 'Kaidah diagnosis D12'],
    ['id' => 'R52', 'if' => ['i_silang_cemar', 'meja_tanpa_sanitasi'],   'then' => 'D12', 'cf' => 0.70, 'dasar' => 'Kaidah diagnosis D12'],
];

// ============================================================
// 4. BASIS DIAGNOSIS + PAKET SOLUSI + MODEL DAMPAK
//    severity    : 1-5 (keparahan bila masalah terjadi)
//    frekMax     : kejadian/bulan bila likelihood = 5
//    basisRp     : kerugian per kejadian (Rp). 'batch' = kelipatan nilai 1 batch produksi
//    efektivitas : proporsi penurunan frekuensi setelah paket aksi berjalan penuh
// ============================================================
$DIAGNOSIS = [
    'D01' => [
        'kode' => 'DP-01',
        'nama' => 'Sanitasi Lantai & Drainase Tidak Memenuhi Standar',
        'kategori' => 'Fisik & keselamatan kerja',
        'severity' => 4,
        'frekMax' => 3.0,
        'basisRp' => 1200000,
        'efektivitas' => 0.75,
        'akar' => 'Pembersihan hanya mopping basah tanpa pengeringan, drainase tidak pernah dibersihkan berkala. Air menggenang dan minyak terakumulasi sehingga lantai menjadi jalur penyebaran cemaran sekaligus sumber bahaya slip.',
        'dampak' => 'Insiden terpeleset (klaim pengobatan + hari kerja hilang), cemaran berpindah dari lantai ke sepatu dan peralatan, temuan audit kategori serius.',
        'kpi' => ['nama' => 'Insiden terpeleset / insiden lantai', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'SOP mopping 2 tahap + pengeringan squeegee tiap akhir batch, verifikasi 4x/hari', 'pic' => 'Penanggung jawab kebersihan', 'durasi' => '1 minggu', 'sekali' => 450000, 'rutin' => 200000],
            ['aksi' => 'Perbaikan kemiringan lantai, pembersihan drainase mingguan, pasang strainer', 'pic' => 'Teknisi / bagian fasilitas', 'durasi' => '2 minggu', 'sekali' => 2500000, 'rutin' => 250000],
            ['aksi' => 'Sepatu anti-slip untuk tim cleaning + rambu area basah', 'pic' => 'HRD / Admin', 'durasi' => '1 minggu', 'sekali' => 1900000, 'rutin' => 100000],
        ],
    ],
    'D02' => [
        'kode' => 'DP-02',
        'nama' => 'Pengelolaan Sampah Tidak Terkendali',
        'kategori' => 'Sanitasi lingkungan',
        'severity' => 3,
        'frekMax' => 4.0,
        'basisRp' => 900000,
        'efektivitas' => 0.70,
        'akar' => 'Tidak ada jadwal pengangkutan yang mengikat dan tidak ada pemilahan. Sampah menunggu sampai penuh, bukan sampai jam tertentu, sehingga sering menginap di area produksi.',
        'dampak' => 'Bau, lalat, dan sumber pakan hama; penanganan darurat di luar jam kerja; nilai audit sanitasi turun.',
        'kpi' => ['nama' => 'Penanganan sampah darurat', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'Pemilahan 3 kategori + tong bertutup injak berlabel warna', 'pic' => 'Petugas kebersihan', 'durasi' => '1 minggu', 'sekali' => 1650000, 'rutin' => 150000],
            ['aksi' => 'Jadwal pengangkutan 3x/hari, selesai sebelum akhir shift (larangan sampah menginap)', 'pic' => 'Penanggung jawab kebersihan', 'durasi' => '3 hari', 'sekali' => 0, 'rutin' => 300000],
            ['aksi' => 'Titik penampungan sementara >= 15 m dari area masak, tertutup', 'pic' => 'Bagian fasilitas', 'durasi' => '2 minggu', 'sekali' => 2200000, 'rutin' => 0],
        ],
    ],
    'D03' => [
        'kode' => 'DP-03',
        'nama' => 'Sanitasi Peralatan & Risiko Kontaminasi Silang Tinggi',
        'kategori' => 'Keamanan pangan (kritis)',
        'severity' => 5,
        'frekMax' => 2.0,
        'basisRp' => 'batch:0.5',
        'efektivitas' => 0.80,
        'akar' => 'Pencucian satu bak, alat disimpan lembap, lap dan talenan dipakai lintas area. Tidak ada pemisahan alat bahan mentah dan matang sehingga cemaran berpindah tanpa terdeteksi.',
        'dampak' => 'Produk terkontaminasi harus dibuang, risiko kejadian keracunan pangan pada penerima manfaat, penangguhan layanan.',
        'kpi' => ['nama' => 'Kejadian produk tercemar / dibuang', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'Wajibkan pencucian 3 bak (cuci–bilas–sanitasi) + rak pengering alat', 'pic' => 'Penanggung jawab kebersihan', 'durasi' => '1 minggu', 'sekali' => 1400000, 'rutin' => 200000],
            ['aksi' => 'Kode warna kain lap & talenan (merah = mentah, hijau = matang)', 'pic' => 'Petugas kebersihan', 'durasi' => '1 minggu', 'sekali' => 850000, 'rutin' => 120000],
            ['aksi' => 'Sanitasi meja potong antar proses + uji usap (swab) bulanan', 'pic' => 'Petugas mutu (QC) / keamanan pangan', 'durasi' => '2 minggu', 'sekali' => 2600000, 'rutin' => 400000],
        ],
    ],
    'D04' => [
        'kode' => 'DP-04',
        'nama' => 'Kepatuhan Higiene Personel & APD Rendah',
        'kategori' => 'Higiene personel',
        'severity' => 4,
        'frekMax' => 2.0,
        'basisRp' => 2500000,
        'efektivitas' => 0.70,
        'akar' => 'APD tidak lengkap, fasilitas cuci tangan kosong, staf bergejala tetap bekerja, dan belum pernah ada pelatihan formal. Kepatuhan bergantung pada kebiasaan, bukan prosedur.',
        'dampak' => 'Temuan audit higiene personel (kategori kritis), cemaran dari tangan/rambut, penularan penyakit ke produk.',
        'kpi' => ['nama' => 'Temuan higiene saat audit', 'satuan' => 'temuan/bulan'],
        'aksi' => [
            ['aksi' => 'Paket APD lengkap (celemek, hairnet, masker, sarung tangan) + kontrol pemakaian', 'pic' => 'HRD', 'durasi' => '1 minggu', 'sekali' => 1200000, 'rutin' => 350000],
            ['aksi' => 'Wastafel + sabun + disinfektan di 3 titik, isi ulang harian via daftar periksa', 'pic' => 'Petugas kebersihan', 'durasi' => '1 minggu', 'sekali' => 1800000, 'rutin' => 200000],
            ['aksi' => 'Skrining kesehatan harian & larangan masuk bila bergejala', 'pic' => 'HRD / Klinik', 'durasi' => '2 minggu', 'sekali' => 300000, 'rutin' => 150000],
        ],
    ],
    'D05' => [
        'kode' => 'DP-05',
        'nama' => 'Formasi & Beban Kerja Tenaga Cleaning Tidak Seimbang',
        'kategori' => 'Manajemen tenaga kerja',
        'severity' => 3,
        'frekMax' => 4.0,
        'basisRp' => 1800000,
        'efektivitas' => 0.65,
        'akar' => 'Jumlah cleaning di bawah kebutuhan luas area dan frekuensi produksi, ditambah rangkap tugas non-cleaning. Target kebersihan tidak mungkin dicapai dengan jam kerja yang ada.',
        'dampak' => 'Area kritis terlewat, lembur, kelelahan, mutu kebersihan tidak konsisten antar shift.',
        'kpi' => ['nama' => 'Area tidak tercover / lembur darurat', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'Hitung ulang beban kerja per area (m2/menit) untuk menetapkan formasi minimum', 'pic' => 'Manajer Operasional', 'durasi' => '2 minggu', 'sekali' => 500000, 'rutin' => 0],
            ['aksi' => 'Tambah 1 tenaga cleaning shift produksi (atau realokasi dari fungsi lain)', 'pic' => 'Manajer / HRD', 'durasi' => '4 minggu', 'sekali' => 750000, 'rutin' => 2900000],
            ['aksi' => 'Kembalikan fungsi cleaning murni, lepas tugas rangkap', 'pic' => 'Manajer Operasional', 'durasi' => '2 minggu', 'sekali' => 0, 'rutin' => 0],
        ],
    ],
    'D06' => [
        'kode' => 'DP-06',
        'nama' => 'Penjadwalan & Cakupan Shift Tidak Efektif',
        'kategori' => 'Manajemen tenaga kerja',
        'severity' => 3,
        'frekMax' => 4.0,
        'basisRp' => 1500000,
        'efektivitas' => 0.70,
        'akar' => 'Jadwal disusun per orang, bukan per area dan jam sibuk. Tidak ada shift pra-produksi sehingga sanitasi awal dapur dikerjakan sambil jalan.',
        'dampak' => 'Jam kritis (sebelum produksi dan setelah pencucian) tidak tercover, kebersihan bergantung pada sisa waktu.',
        'kpi' => ['nama' => 'Jam kritis tanpa cleaning', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'Matriks jadwal 3 shift berbasis area & jam sibuk (bukan per orang)', 'pic' => 'Penanggung jawab kebersihan', 'durasi' => '1 minggu', 'sekali' => 0, 'rutin' => 150000],
            ['aksi' => 'Tambah shift pra-produksi 04.00–07.00 untuk sanitasi awal', 'pic' => 'Manajer Operasional', 'durasi' => '2 minggu', 'sekali' => 300000, 'rutin' => 1450000],
        ],
    ],
    'D07' => [
        'kode' => 'DP-07',
        'nama' => 'Kompetensi & Retensi Staf Cleaning Rendah',
        'kategori' => 'SDM',
        'severity' => 3,
        'frekMax' => 2.0,
        'basisRp' => 4500000,
        'efektivitas' => 0.70,
        'akar' => 'Tidak ada pelatihan, jenjang, maupun insentif. Staf baru belajar dari staf lama yang juga belum terlatih, dan yang tidak betah langsung keluar.',
        'dampak' => 'Biaya rekrut dan latih berulang, kualitas kerja tidak pernah stabil, pengetahuan higiene tidak terakumulasi.',
        'kpi' => ['nama' => 'Siklus rekrut & latih ulang', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'Modul pelatihan higiene sanitasi 8 jam + sertifikat internal', 'pic' => 'HRD / petugas mutu (QC)', 'durasi' => '3 minggu', 'sekali' => 2000000, 'rutin' => 250000],
            ['aksi' => 'Insentif kehadiran & jenjang karier cleaning', 'pic' => 'HRD', 'durasi' => '4 minggu', 'sekali' => 500000, 'rutin' => 1200000],
            ['aksi' => 'Onboarding 3 hari + buddy system untuk staf baru', 'pic' => 'Penanggung jawab kebersihan', 'durasi' => '2 minggu', 'sekali' => 350000, 'rutin' => 150000],
        ],
    ],
    'D08' => [
        'kode' => 'DP-08',
        'nama' => 'Sistem Dokumen (SOP & Daftar periksa) Belum Ada',
        'kategori' => 'Sistem manajemen',
        'severity' => 3,
        'frekMax' => 2.0,
        'basisRp' => 2000000,
        'efektivitas' => 0.80,
        'akar' => 'Tidak ada prosedur tertulis dan daftar periksa, sehingga cara kerja bergantung pada siapa yang bertugas hari itu. Tidak ada dasar untuk menilai benar atau salah.',
        'dampak' => 'Temuan audit dokumen, corrective action berulang, hasil kerja tidak dapat direproduksi antar shift.',
        'kpi' => ['nama' => 'Temuan audit dokumen', 'satuan' => 'temuan/bulan'],
        'aksi' => [
            ['aksi' => 'Susun 12 SOP cleaning per area + instruksi kerja bergambar', 'pic' => 'Penanggung jawab kebersihan / petugas mutu', 'durasi' => '4 minggu', 'sekali' => 1500000, 'rutin' => 150000],
            ['aksi' => 'Daftar periksa harian per area dengan tanda tangan supervisor', 'pic' => 'Penanggung jawab kebersihan', 'durasi' => '1 minggu', 'sekali' => 350000, 'rutin' => 100000],
            ['aksi' => 'Digitalisasi daftar periksa (form/QR per titik) agar terekam', 'pic' => 'Admin', 'durasi' => '2 minggu', 'sekali' => 400000, 'rutin' => 100000],
        ],
    ],
    'D09' => [
        'kode' => 'DP-09',
        'nama' => 'Monitoring Reaktif, Tanpa Inspeksi & Pencatatan',
        'kategori' => 'Sistem manajemen',
        'severity' => 4,
        'frekMax' => 3.0,
        'basisRp' => 1500000,
        'efektivitas' => 0.80,
        'akar' => 'Kebersihan dinilai dari keluhan, bukan dari verifikasi. Tidak ada jadwal inspeksi, log tidak diisi, sehingga penyimpangan baru ketahuan setelah menjadi masalah.',
        'dampak' => 'Masalah berulang tanpa pembelajaran, tidak ada bukti pengendalian saat audit, biaya perbaikan selalu darurat.',
        'kpi' => ['nama' => 'Temuan susulan / corrective action', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'Inspeksi terjadwal: self-check harian, audit internal mingguan', 'pic' => 'Petugas mutu (QC)', 'durasi' => '2 minggu', 'sekali' => 300000, 'rutin' => 250000],
            ['aksi' => 'Log sanitasi wajib (jam bersih, dosis kimia, suhu) + arsip 6 bulan', 'pic' => 'Petugas mutu (QC)', 'durasi' => '2 minggu', 'sekali' => 250000, 'rutin' => 150000],
            ['aksi' => 'Review KPI kebersihan bulanan bersama manajemen', 'pic' => 'Manajer Operasional', 'durasi' => '4 minggu', 'sekali' => 500000, 'rutin' => 200000],
        ],
    ],
    'D10' => [
        'kode' => 'DP-10',
        'nama' => 'Pengendalian Hama & Sanitasi Lingkungan Lemah',
        'kategori' => 'Sanitasi lingkungan',
        'severity' => 4,
        'frekMax' => 1.5,
        'basisRp' => 4000000,
        'efektivitas' => 0.75,
        'akar' => 'Titik sampah terlalu dekat area masak, ventilasi kurang, dan tidak ada program pest control berkala. Hama mendapat pakan dan jalur masuk yang tetap.',
        'dampak' => 'Temuan hama pada audit (kategori kritis), penanganan fumigasi darurat, potensi penghentian produksi sementara.',
        'kpi' => ['nama' => 'Temuan / tindakan hama', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'Kontrak pest control bulanan + monitoring titik (bait station)', 'pic' => 'Vendor / bagian fasilitas', 'durasi' => '2 minggu', 'sekali' => 500000, 'rutin' => 900000],
            ['aksi' => 'Perbaikan ventilasi & exhaust, kontrol kelembapan ruang', 'pic' => 'Bagian fasilitas', 'durasi' => '4 minggu', 'sekali' => 3500000, 'rutin' => 200000],
            ['aksi' => 'Sealing celah, kasa jendela, insect killer di pintu masuk', 'pic' => 'Bagian fasilitas', 'durasi' => '2 minggu', 'sekali' => 1200000, 'rutin' => 100000],
        ],
    ],
    'D11' => [
        'kode' => 'DP-11',
        'nama' => 'Penyimpanan & Penggunaan Bahan Kimia Tidak Aman',
        'kategori' => 'Keamanan pangan (kritis)',
        'severity' => 5,
        'frekMax' => 1.0,
        'basisRp' => 5000000,
        'efektivitas' => 0.80,
        'akar' => 'Bahan kimia disimpan berdekatan dengan bahan pangan, dosis tanpa takaran, tanpa label dan MSDS. Risiko tertukar dan residu berlebih tidak terdeteksi.',
        'dampak' => 'Cemaran kimia pada produk (risiko keracunan), residu di atas batas, temuan audit kategori kritis.',
        'kpi' => ['nama' => 'Kejadian cemaran / residu kimia', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'Gudang kimia terpisah + rak berlabel, jauh dari bahan pangan', 'pic' => 'Bagian fasilitas', 'durasi' => '2 minggu', 'sekali' => 1800000, 'rutin' => 100000],
            ['aksi' => 'Takaran dosis standar (dispenser/measuring cup) + MSDS terpasang', 'pic' => 'Petugas mutu (QC)', 'durasi' => '1 minggu', 'sekali' => 450000, 'rutin' => 150000],
            ['aksi' => 'Pelatihan penanganan kimia + APD khusus', 'pic' => 'HRD', 'durasi' => '2 minggu', 'sekali' => 350000, 'rutin' => 100000],
        ],
    ],
    'D12' => [
        'kode' => 'DP-12',
        'nama' => 'Kebersihan Permukaan Kontak Pangan Buruk',
        'kategori' => 'Keamanan pangan (kritis)',
        'severity' => 5,
        'frekMax' => 2.0,
        'basisRp' => 'batch:0.6',
        'efektivitas' => 0.80,
        'akar' => 'Meja potong tidak disanitasi antar proses dan lap yang sama dipakai untuk meja, alat, bahkan lantai. Permukaan menjadi titik akumulasi cemaran yang langsung kontak dengan pangan.',
        'dampak' => 'Produk tercemar harus dibuang, risiko keracunan pangan, temuan kritis pada audit keamanan pangan.',
        'kpi' => ['nama' => 'Kejadian produk tercemar permukaan', 'satuan' => 'kejadian/bulan'],
        'aksi' => [
            ['aksi' => 'Cuci lalu disinfeksi meja potong setiap ganti jenis bahan (2 tahap) + disinfektan aman kontak makanan', 'pic' => 'Petugas kebersihan', 'durasi' => '1 minggu', 'sekali' => 700000, 'rutin' => 350000],
            ['aksi' => 'Pembersihan menyeluruh tiap akhir shift dengan daftar periksa per area', 'pic' => 'Penanggung jawab kebersihan', 'durasi' => '1 minggu', 'sekali' => 250000, 'rutin' => 150000],
            ['aksi' => 'Tes usap meja & alat sebulan sekali, hasilnya ditindaklanjuti', 'pic' => 'Petugas mutu (QC)', 'durasi' => '3 minggu', 'sekali' => 1100000, 'rutin' => 300000],
        ],
    ],
];

// ============================================================
// 5. ASUMSI MODEL (dapat diubah pengguna di antarmuka)
// ============================================================
$ASUMSI_DEFAULT = [
    'porsi'      => 3000,      // porsi/hari
    'hari_kerja' => 26,        // hari/bulan
    'nilai_bahan'=> 10000,     // Rp/porsi (nilai bahan baku)
];

// Tahap penurunan risiko per bulan setelah aksi dijalankan (kurva adopsi)
$RAMP_EFEKTIVITAS = [0.15, 0.30, 0.45, 0.55, 0.62, 0.68];

// Skenario contoh (preset) untuk demo
$PRESET = [
    'audit' => [
        'nama' => 'Dapur baru — belum ada sistem, hasil audit buruk',
        'fakta' => ['lantai_berminyak', 'genangan_air', 'sampah_menumpuk', 'sampah_tidak_dipisah', 'alat_tidak_3bak',
                    'alat_belum_kering', 'meja_tanpa_sanitasi', 'kain_lap_serbaguna', 'apd_tidak_lengkap', 'belum_pelatihan',
                    'tanpa_sop', 'tanpa_daftar periksa', 'inspeksi_tidak_rutin', 'log_kosong', 'reaktif_saja', 'temuan_audit'],
    ],
    'beban' => [
        'nama' => 'Staf cleaning kurang — jadwal bolong, pergantian staf tinggi',
        'fakta' => ['staf_kurang', 'tugas_rangkap', 'jadwal_tumpang', 'tidak_ada_shift_malam', 'turnover_tinggi',
                    'belum_pelatihan', 'lantai_berminyak', 'insiden_terpeleset', 'komplain_penerima'],
    ],
    'cemar' => [
        'nama' => 'Risiko tinggi — kontaminasi pangan & bahan kimia',
        'fakta' => ['talenan_campur', 'kain_lap_serbaguna', 'alat_tidak_3bak', 'alat_belum_kering', 'meja_tanpa_sanitasi',
                    'sabun_habis', 'apd_tidak_lengkap', 'kimia_dekat_bahan', 'dosis_tanpa_takaran', 'tanpa_msds',
                    'hama_terlihat', 'sampah_dekat_masak', 'sampah_menginap', 'sampah_menumpuk', 'tong_tanpa_tutup',
                    'produk_dibuang', 'komplain_penerima'],
    ],
];

// Daftar pertanyaan (mode Tanya) — satu pertanyaan = satu klaim yang bisa dijawab Ya/Tidak
$DAFTAR_TANYA = [
    ['k' => 'bocor', 'text' => 'Ada kebocoran pipa / saluran di dapur?'],
    ['k' => 'lembur', 'text' => 'Staf cleaning kerja lembur lebih dari 2 jam/hari?'],
    ['k' => 'komplain', 'text' => 'Sudah ada komplain mutu dari penerima manfaat?'],
    ['k' => 'audit', 'text' => 'Auditor / inspektor menemukan temuan di dapur?'],
    ['k' => 'cemar', 'text' => 'Produk dibuang karena dugaan cemaran?'],
    ['k' => 'klaim', 'text' => 'Telah ada klaim ke vendor / perusahaan?'],

    ['k' => 'belum_sop', 'text' => 'Belum ada SOP cleaning tertulis per area?'],
    ['k' => 'log_kosong', 'text' => 'Log sanitasi tidak diisi — tidak ada bukti kerja?'],
    ['k' => 'inositol', 'text' => 'Inspeksi sanitasi tidak terjadwal / tidak rutin?'],
    ['k' => 'tanpa_sop', 'text' => 'Tidak ada daftar periksa kebersihan harian?'],
    ['k' => 'reaktif', 'text' => 'Pembersihan hanya dilakukan saat kotor atau ada komplain?'],
    ['k' => 'rotation', 'text' => 'Pergantian staf kebersihan lebih dari 3 orang per 6 bulan?'],

    ['k' => 'staf_kurang', 'text' => 'Jumlah cleaning di bawah rasio kebutuhan area?'],
    ['k' => 'tugas_rangkap', 'text' => 'Staf cleaning merangkap tugas lain (packing, cuci alat)?'],
    ['k' => 'jadwal_tumpang', 'text' => 'Jadwal shift cleaning tumpang tindih / bolong?'],
    ['k' => 'tidak_ada_sham', 'text' => 'Tidak ada cleaning shift malam / pra-produksi?'],
    ['k' => 'turnover', 'text' => 'Pergantian staf lebih dari 3 orang per 6 bulan?'],
    ['k' => 'belum_pelatihan', 'text' => 'Belum ada pelatihan higiene sanitasi formal?'],

    ['k' => 'kain_serbaguna', 'text' => 'Kain lap dipakai lintas area (meja, lantai, alat)?'],
    ['k' => 'alat_tidak_3bak', 'text' => 'Pencucian alat tidak 3 bak (cuci–bilas–sanitasi)?'],
    ['k' => 'alat_belum_kering', 'text' => 'Alat disimpan sebelum kering sempurna?'],
    ['k' => 'talenan_campur', 'text' => 'Talenan bahan mentah & matang tidak dipisah?'],
    ['k' => 'meja_tanpa_sanitasi', 'text' => 'Meja potong tidak disanitasi antar proses?'],
    ['k' => 'sabun_habis', 'text' => 'Sabun / hand disinfektan habis di wastafel?'],
    ['k' => 'apd_tidak_lengkap', 'text' => 'Staf tanpa celemek / hairnet / sarung tangan?'],
    ['k' => 'kimia_dekat', 'text' => 'Bahan kimia disimpan dekat bahan pangan?'],
    ['k' => 'dosis_tanpa_takaran', 'text' => 'Dosis bahan kimia tanpa takaran (over-dosing)?'],
    ['k' => 'tanpa_msds', 'text' => 'Tidak ada label / lembar MSDS bahan kimia?'],
    ['k' => 'hama_terlihat', 'text' => 'Hama (lalat / tikus / kecoa) terlihat di area?'],
    ['k' => 'ventilasi_kurang', 'text' => 'Ventilasi / exhaust kurang, ruang lembap?'],
    ['k' => 'bau_tidak_sedap', 'text' => 'Bau tidak sedap di dekat sampah / saluran?'],
    ['k' => 'sampah_dekat_masak', 'text' => 'Titik sampah < 5 m dari area masak?'],
    ['k' => 'lantai_berminyak', 'text' => 'Lantai berminyak / becek setelah pembersihan?'],
    ['k' => 'genangan_air', 'text' => 'Genangan air di area cuci & jalur produksi?'],
    ['k' => 'drainase_tersumbat', 'text' => 'Saluran air tersumbat, aliran lambat?'],
    ['k' => 'insiden_terpeleset', 'text' => 'Sudah ada staf terpeleset / terjatuh?'],
    ['k' => 'sampah_menumpuk', 'text' => 'Sampah menumpuk lebih dari satu shift?'],
    ['k' => 'sampah_tidak_dipisah', 'text' => 'Sampah organik & anorganik tidak dipisah?'],
    ['k' => 'sampah_menginap', 'text' => 'Sampah dibiarkan menginap di area produksi?'],
    ['k' => 'tong_tanpa_tutup', 'text' => 'Tempat sampah tanpa tutup?'],
    ['k' => 'komplain', 'text' => 'Sudah ada komplain mutu / cemaran dari penerima manfaat?'],
    ['k' => 'temuan_audit', 'text' => 'Sudah ada temuan audit / inspeksi sanitasi?'],
    ['k' => 'produk_dibuang', 'text' => 'Produk dibuang karena dugaan cemaran?'],
];

// ============================================================
// 4. INPUT / PRODUCTION RULES (forward chaining rules + diagnoses)
// ============================================================
?>