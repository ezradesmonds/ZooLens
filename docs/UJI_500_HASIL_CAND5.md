# Uji Ulang 500 Foto: cand5 dibanding cand1

PIC: Joseph (Dataset & Evaluation). Dijalankan 1 Desember 2026 atas permintaan Ezra, untuk verifikasi model final
`T3_W6_cand5_yolo11s_adamw_lr001` (cand5) sebelum migrasi aplikasi ke 6 kelas.

## Yang diuji

| | cand1 (model aplikasi sekarang) | cand5 (model final yang di-ACC) |
|---|---|---|
| Nama | `W6_cand1_yolo11n_adamw_lr0005` | `T3_W6_cand5_yolo11s_adamw_lr001` |
| Arsitektur | YOLO11n, 5,5 MB | YOLO11s, 19,2 MB |
| Data training | ZooLens_final_v2, 5 kelas | ZooLens_final_v3, 6 kelas (+ `non_class`, + foto tanpa hewan) |
| Training | (lihat laporan Bryan) | AdamW, lr0 0,001, 35 epoch, imgsz 640, batch 32 (dari `train_args` di checkpoint, 26 Nov 2026) |
| Waktu deteksi CPU laptop Joseph (50 foto) | sekitar 96 ms/foto | sekitar 88 ms/foto |

Subset, kondisi visual hasil tinjauan (`ml/uji500/kondisi_final.csv`), kriteria H1-H4, dan confidence >= 0,5 sama
untuk kedua model. Aturan untuk kelas ke-6 ditulis sebelum cand5 dijalankan (adendum di `docs/UJI_500_PROTOKOL.md`):
deteksi `non_class` dihitung "bukan satwa target". 491 foto dihitung (241 positif, 250 negatif), 9 foto sudah
dikeluarkan sejak tinjauan kondisi.

## Hasil utama

| Ukuran | cand1 | cand5 |
|---|---|---|
| TP / FN / FP / TN | 158 / 83 / 66 / 184 | 232 / 9 / 5 / 245 |
| Precision | 70,5% | 97,9% |
| Recall | 65,6% | 96,3% |
| Accuracy | 69,7% | 97,1% |
| False positive rate | 26,4% | 2,0% |

Per foto: cand5 benar tetapi cand1 salah = 140 foto, sebaliknya 5 foto (uji McNemar eksak, p < 0,001).

| Recall per kelas | Foto | cand1 | cand5 |
|---|---|---|---|
| elephant | 49 | 44,9% | 98,0% |
| giraffe | 48 | 93,8% | 97,9% |
| zebra | 47 | 95,7% | 93,6% |
| tiger | 50 | 64,0% | 100% |
| rhinoceros | 47 | 29,8% | 91,5% |

| Tingkat FP per jenis negatif | Foto | cand1 | cand5 |
|---|---|---|---|
| vegetasi rimbun | 46 | 6,5% | 6,5% |
| vegetasi lain | 54 | 13,0% | 0% |
| hewan lain | 100 | 50,0% | 2,0% |
| objek/bangunan/orang | 50 | 12,0% | 0% |

Perbaikan terbesar ada di dua masalah lama: badak dan gajah sekarang terdeteksi (recall 30% dan 45% menjadi
92% dan 98%), dan hewan lain tidak lagi dikira satwa target (FP 50% menjadi 2%). Pada 93 dari 100 foto hewan
lain, cand5 memberi deteksi `non_class`. Artinya kelas `non_class` bekerja seperti yang diminta Bu Liliana.

Detail lengkap: `ml/uji500/cand5/perbandingan_cand1_cand5.md` (perbandingan), `ml/uji500/cand5/conf0.5/ringkasan_uji500.md`
(ringkasan cand5 dengan format yang sama seperti cand1), `ml/uji500/cand5/conf0.5/hasil_uji500.csv` (per foto).

## Kesalahan cand5 yang tersisa

- FN (9): 4 badak (3 dikira gajah, 1 tidak terdeteksi), 3 zebra terpotong atau tertutup, 1 gajah dan 1 jerapah
  Occlusion berat. Kebingungan badak -> gajah adalah satu-satunya salah kelas.
- FP (5): 3 foto vegetasi rimbun (dikira gajah 2, badak 1), kambing dikira badak, jaguar dikira zebra.

## Hipotesa H1-H4 untuk cand5

| | cand1 | cand5 | Keterangan cand5 |
|---|---|---|---|
| H1 occlusion berat menaikkan FN | Didukung | Belum pasti | FN berat 12,9% (4/31) vs Full 0% (0/43), p = 0,027; arah sama tetapi FN berat jauh di bawah syarat 50% |
| H2 zebra lebih tahan truncation | Didukung | Tidak didukung | zebra 84,6% (11/13) vs badak + gajah 95,2% (20/21) |
| H3 vegetasi rimbun memicu FP harimau | Tidak didukung | Tidak didukung | 0 dari 5 FP berlabel tiger |
| H4 truncation lebih mudah dari occlusion sedang/berat | Didukung | Belum pasti | 95,4% vs 92,2%, p = 0,34 |

Pola H1 dan H4 masih searah (occlusion berat tetap kondisi tersulit, rata-rata confidence benar 0,831 vs 0,903
pada Full), tetapi selisihnya mengecil sehingga tidak lagi memenuhi kriteria. H2 berubah karena badak dan gajah
yang terpotong sekarang terdeteksi.

## Batasan yang harus disebut di laporan

1. **6 foto uji ternyata kembar dengan data training lama.** Pemeriksaan ulang dengan ambang longgar (pHash <= 10)
   menemukan `P_zebra_014`, `015`, `019`, `031`, `037`, `048` adalah foto yang sama (atau jepretan beruntun) dengan
   gambar zebra di data v1 yang sudah diedit Roboflow (crop, kontras, hitam-putih), sehingga lolos dari cek awal
   (pHash <= 5). Gambar itu ada di data v1, v2, dan v3, jadi **cand1 dan cand5 sama-sama pernah melihatnya**. Subset
   beku tidak diubah. Analisis sensitivitas tanpa 6 foto ini: cand1 recall 65,1%, precision 69,9%; cand5 recall
   96,6%, precision 97,8%. Kesimpulan tidak berubah.
2. **Sebagian besar foto uji (445 dari 500) berasal dari Open Images**, sumber yang sama dengan sebagian besar data
   tambahan v3. Foto uji tidak pernah dipakai training (dicek per ID dan pHash), tetapi gaya fotonya mirip.
   Per sumber, cand5 tetap jauh lebih baik di luar Open Images: foto pilot tim (foto kebun binatang asli) recall
   33,3% -> 100% (18 foto), iNaturalist 38,2% -> 88,2% (34 foto). Jumlahnya kecil, jadi ini petunjuk, bukan bukti kuat.
3. cand5 memakai YOLO11s, sedangkan keputusan tim 21 November adalah mulai dari `yolo11n.pt`. Ukuran file
   3,5 kali lebih besar, tetapi waktu deteksi di CPU laptop tidak lebih lambat (sekitar 90 ms/foto). Alasan pemilihan
   YOLO11s perlu dicatat di laporan Bryan.
4. Training 35 epoch (panduan Ultralytics sampai 300 dengan patience 50). Hasilnya sudah baik; catatan untuk Bryan
   bila ingin mencoba lebih lama.

## Confidence 0,45 (saran produksi Bryan)

Pada confidence >= 0,45: TP/FN/FP/TN 233 / 8 / 5 / 245, recall 96,7%, precision 97,9%, FPR 2,0%. Hanya 1 foto
jerapah tambahan yang terdeteksi dan tidak ada FP baru. Jadi rentang 0,45-0,50 aman; perbedaannya sangat kecil.
Detail: `ml/uji500/cand5/conf0.45/`.

## Catatan untuk migrasi aplikasi (Felix, Ivy)

- `ai-service/app/main.py:111` masih mengharuskan model 5 kelas; cand5 punya 6 kelas dengan `non_class` = ID 5.
- Pada uji ini tidak ada foto positif yang deteksi teratasnya `non_class`, jadi aturan "tampilkan deteksi satwa
  target teratas, abaikan `non_class`" dan "tampilkan deteksi teratas" memberi hasil yang sama. Aturan pertama
  lebih aman untuk foto yang berisi satwa target dan hewan lain sekaligus.

## Kesimpulan

cand5 jauh lebih baik dari cand1 pada 500 foto beku: recall 65,6% -> 96,3%, precision 70,5% -> 97,9%, false
positive rate 26,4% -> 2,0%, dengan perbaikan yang jelas pada badak, gajah, harimau, dan foto hewan lain.
Uji ulang ini **mendukung ACC cand5 sebagai model final**, dengan batasan nomor 1-2 di atas dicantumkan di laporan.
