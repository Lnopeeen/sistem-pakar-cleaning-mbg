# Referensi Konsep Forward Chaining (untuk laporan SIM)

Dicek 19 Nov 2026. Status = hasil curl/cek langsung: 200 artinya halaman hidup saat dicek, 403/468 artinya server jurnal memblokir bot (tetap valid, buka manual).

## A. Web hidup yang bisa dibuka & dicoba sekarang

| # | Situs | Isi | Yang bisa dijadikan bukti | Status |
|---|-------|-----|---------------------------|--------|
| 1 | https://pakarlaptop.vercel.app | Sistem pakar diagnosa kerusakan laptop (Indonesia), tulis "Metode yang digunakan: Forward Chaining", 8 jenis kerusakan | Contoh aplikasi nyata senegeri, alur gejala → kerusakan, mirip struktur proyek kita | 200, teks "Forward Chaining" ada di beranda |
| 2 | https://www.openlabs.org.in/computer-science/ai-problem/forward-backward | Visualizer jalannya forward vs backward chaining | Bisa dipakai sebagai ilustrasi Bab II (animasi langkah demi langkah) | 200 |
| 3 | https://www.mysimulator.uk/ai-ml/2d-expert-system/ | Simulator jaringan aturan 2D, atur kecepatan & confidence | Analogi "rule firing" ke memori kerja | 200 |
| 4 | https://ai.williamtheisen.com/expert.html | Expert Systems Visualizer: definisi basis pengetahuan + mesin inferensi, demo firing | Definisi resmi forward chaining (data-driven) untuk kutipan | 200 |
| 5 | https://dhvl1992.github.io/Teaching/ai-practical-1.html | Virtual lab sistem pakar berbasis aturan | Contoh alur fakta → aturan → kesimpulan | 200 |
| 6 | https://rekomendasi-pemilihan-program-studi.vercel.app/rekomendasi | Sistem pakar rekomendasi prodi SNBP (Indonesia), input nilai/passion/prestasi | Contoh sistem pakar penunjang keputusan; metodenya tidak dinyatakan eksplisit di UI | 200 |

## B. Sistem produksi / skala industri yang memakai forward chaining

| Mesin | Catatan | Sumber |
|---|---|---|
| CLIPS | Dibuat NASA Johnson Space Center (1985-1996), bahasa produksi berbasis aturan | https://www.clipsrules.net/ (200), https://spinoff.nasa.gov/node/9610 (200) |
| Drools (JBoss/Red Hat) | Rule engine Rete, forward chaining; dipakai industri keuangan/telekomunikasi | https://docs.drools.org/latest/drools-docs/drools/rule-engine (200), studi kasus Jar: https://www.myjar.app/blog/engineering/drools-a-business-rules-management-tool/ (200) |
| Apache Jena | Reasoner + rule engine, ada bagian "Forward chaining engine" dan "Backward chaining engine" | https://jena.apache.org/documentation/inference (200) |
| owlrl (Python) | Inferensi OWL2 RL/RDFS di atas RDFLib, "based mechanical forward chaining" | https://pypi.org/project/owlrl/ (200) |

## C. Rujukan akademik Indonesia (sistem pakar berbasis web, forward chaining)

1. Sistem pakar forward chaining berbasis web, akurasi 93,33% — Kinetik UMM: https://kinetik.umm.ac.id/index.php/kinetik/article/view/123
2. Sistem pakar pemilihan kamera DSLR, forward chaining — JOECY: https://joecy.org/index.php/joecy/article/view/1168
3. Sistem pakar gangguan kejiwaan, forward chaining — Jurnal Algoritma ITG: https://jurnal.itg.ac.id/index.php/algoritma/article/view/1169
4. Diagnosa penyakit kulit, berbasis web — Informatics UNPER: https://e-journal.unper.ac.id/index.php/informatics/article/view/2430
5. Deteksi ras kecoa, berbasis web, forward chaining — IKRAITH Informatika UPI-YAI: https://journals.upi-yai.ac.id/index.php/ikraith-informatika/article/view/1584
6. Troubleshooting komputer & software, forward chaining — JIKOM UNPAM: https://openjournal.unpam.ac.id/index.php/jikom/article/view/62967 (403 saat curl, buka manual)
7. Sistem pakar penyakit hewan peliharaan, forward chaining — Petra: https://publication.petra.ac.id/index.php/teknik-informatika/article/download/3324/3007 (403 saat curl)
8. Deteksi kerusakan komputer, forward chaining — Infortech BSI: https://ejournal.bsi.ac.id/ejurnal/index.php/infortech/article/view/11801 (403 saat curl)
9. Penerapan forward chaining untuk sistem pakar — JSI UNSRI: https://jsi.ejournal.unsri.ac.id/index.php/jsi/article/view/191 (468 saat curl)
10. Diagnosa penyakit anak bawah lima tahun — JISEBI UNAIR: https://e-journal.unair.ac.id/JISEBI/article/view/3613

## D. Contoh sumber kode / demo video (kalau butuh pembanding implementasi)

- https://github.com/topics/forward-chaining — kumpulan repo bertopik forward chaining
- https://github.com/topics/sistem-pakar — repo sistem pakar Indonesia (PHP/Laravel banyak di sini)
- https://github.com/Alfarobby27/PakarLaptop — sumber aplikasi pakarlaptop.vercel.app (PHP)
- https://github.com/ajisnts07/pSistemPakarWeb — sistem pakar berbasis web (PHP)
- https://mycoding.id/item/26/web-sistem-pakar-forward-chaining-v3 — template berbayar "Web Sistem Pakar Forward Chaining v3"
- https://www.youtube.com/watch?v=d8y05kIv7uE — demo aplikasi diagnosa forward chaining
- https://www.youtube.com/watch?v=56eiyUy2zF8 — demo sistem pakar kesulitan membaca (disleksia)

## E. Cara mengaitkan ke proyek kita

Proyek `sistem-pakar-cleaning-mbg` memakai alur yang sama dengan PakarLaptop dan visualizer OpenLabs:
1. Fakta = gejala (38 fakta) yang dicentang pengguna.
2. Aturan = 52 aturan `IF gejala THEN masalah` dengan bobot.
3. Mesin inferensi menyisir aturan dari fakta awal, menambahkan konklusi ke memori kerja (data-driven), lalu mengulang sampai tidak ada aturan yang bisa jalan (saturasi) — sama seperti definisi pada sumber A4 dan B1.
4. Output: daftar masalah + tingkat keyakinan + biaya, lalu dihitung jadi kerugian rupiah.
