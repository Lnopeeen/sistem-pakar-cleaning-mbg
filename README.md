# Sistem Pakar Analisis Cleaning Service — Dapur SPPG (MBG)

Aplikasi PHP tanpa framework dan tanpa basis data. Fungsinya menganalisis masalah
cleaning service pada dapur produksi SPPG (program Makan Bergizi Gratis), menentukan
diagnosis lewat **forward chaining + certainty factor**, lalu menghitung nilai rupiah
dari paket penanganan: biaya risiko, penghematan, investasi, balik modal, ROI.

## Cara menjalankan

```bash
cd sistem-pakar-cleaning-mbg
php -S 127.0.0.1:8080 -t .
```

Buka `http://127.0.0.1:8080`. Butuh PHP 8.0 atau lebih baru (dites di PHP 8.3).

## Isi berkas

```
index.php                 formulir observasi + empat panel hasil (server-rendered)
laporan.php               unduh laporan .md (menjalankan ulang mesin, bukan menyalin HTML)
partials/basis.php        tabel kaidah, fakta, dan parameter diagnosis
app/knowledge_base.php    data murni: fakta, kaidah, diagnosis, preset, asumsi
app/engine.php            mesin inferensi + model nilai
assets/style.css          tampilan (gaya formulir inspeksi, ada stylesheet cetak A4)
assets/app.js             tab, penghitung fakta, pilih-semua per grup
```

## Cara kerja mesin

1. Fakta yang dicentang masuk dengan CF = 1,00.
2. Tiap putaran: kumpulkan semua kaidah yang premisnya terpenuhi (**conflict set**),
   pilih kaidah dengan CF terbesar, jalankan, tambahkan konklusinya sebagai fakta baru.
3. Konklusi yang sama dari beberapa kaidah digabung dengan noisy-OR:
   `CF = CF1 + CF2 × (1 − CF1)`.
4. Berhenti saat tidak ada kaidah yang cocok, atau setelah 80 putaran.
5. Kaidah berlapis dua: gejala → fakta antara (hipotesis kerja) → diagnosis.
   Lapisan tengah inilah yang membuat tabel penelusuran terbaca.

## Model nilai

```
biaya risiko / bulan = kerugian per kejadian × frekuensi ekspektasi × CF × pengali eksposur
frekuensi ekspektasi = frekMaks × CF
pengali eksposur    = 1 + 0,25 × CF eksposur mutu   (maks 1,25)
```

Simulasi enam bulan memakai kurva adopsi `15% → 30% → 45% → 55% → 62% → 68%` dari
efektivitas maksimum tiap paket aksi; investasi dikeluarkan di bulan pertama.
Balik modal diinterpolasi di dalam bulan berjalan.

Semua angka adalah **asumsi awal**, bukan data lapangan. Ubah di formulir:

| Input | Default | Arti |
| --- | --- | --- |
| Porsi per hari | 3.000 | skala produksi dapur |
| Hari kerja per bulan | 26 | jumlah hari produksi |
| Nilai bahan per porsi | Rp 10.000 | dasar nilai satu batch (porsi ÷ 3) |

## Skenario contoh

- **Dapur baru** — belum ada sistem, hasil audit buruk (16 fakta).
- **Beban kerja** — staf kurang, jadwal bolong, turnover tinggi (9 fakta).
- **Kontaminasi** — risiko pangan dan bahan kimia (17 fakta).

Pilih skenario di panel kiri atau centang gejala sendiri, lalu tekan
**Jalankan inferensi**.

## Panel hasil

| Panel | Isi |
| --- | --- |
| Hasil analisis | strip nilai, kartu diagnosis (akar masalah, dampak, KPI, biaya, tabel aksi), matriks risiko 5×5, ringkasan |
| Penelusuran | conflict set, kaidah terpilih, fakta baru, CF tiap putaran; daftar fakta awal dan turunan |
| Simulasi & nilai | grafik enam bulan, tabel arus kas, perbandingan sebelum vs sesudah, dasar perhitungan |
| Basis pengetahuan | 52 kaidah produksi, 38 fakta, parameter 12 diagnosis |

Centang/hapus centang **ikut simulasi** pada kartu diagnosis untuk menghitung ulang
nilai hanya dari diagnosis yang dipilih. Perhitungan tetap di PHP: kotak centang
dikirim ke `#formSim` lalu halaman dimuat ulang.

## Ekspor

- **Unduh laporan (.md)** — `laporan.php` menjalankan ulang mesin pada fakta yang
  sama dan mengirim markdown delapan bagian: asumsi, fakta, ringkasan nilai,
  diagnosis + paket aksi, jejak inferensi, simulasi, kesimpulan, batas model.
- **Cetak / PDF** — stylesheet `@page A4` menyembunyikan panel input dan tab,
  menampilkan seluruh panel hasil.

## Verifikasi cepat

```bash
php -l index.php && php -l app/engine.php && php -l laporan.php

php -r "require 'app/engine.php';
\$a = sp_analyze(['lantai_berminyak','genangan_air','sampah_menumpuk','tanpa_sop'],
  ['porsi'=>3000,'hari_kerja'=>26,'nilai_bahan'=>10000]);
echo count(\$a['diagnoses']), ' diagnosis, ', \$a['iterasi'], ' putaran', PHP_EOL;"
```

Yang perlu dicek: jumlah kaidah dijalankan tidak melebihi jumlah kaidah, semua CF
di rentang 0–1, total diagnosis sama dengan penjumlahan komponennya, dan nomor
putaran naik monoton.

## Rujukan isi kaidah

HACCP, Permenkes 1096/2011 (higiene sanitasi jasa boga), Permenkes 2/2023,
prinsip 5R. Teks kaidah dan paket aksi ditulis sebagai pendapat pakar, bukan kutipan
regulasi.