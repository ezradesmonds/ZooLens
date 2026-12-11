# EXP-04 Hasil: Data Lebih Banyak vs Data Negatif

PIC: Joseph. Dijalankan 11 Desember 2026 sesuai `docs/ABLATION_PROTOKOL.md` (ditulis sebelum training).
A, B, C, D dilatih di Google Colab (T4) dengan setting cand5; E = cand5. Uji: 500 foto beku (491 dihitung),
confidence >= 0,5, deteksi `non_class` dihitung "bukan satwa target".

## Hasil utama

| | Tanpa data negatif | Dengan data negatif (non_class + tanpa hewan) |
|---|---|---|
| **Data sedikit (v1)** | **A**: recall 59,8%, alarm palsu 32,0% | **B**: recall 40,2%, alarm palsu 0,4% |
| **Data banyak (v3)** | **D**: recall 97,5%, alarm palsu 36,8% | **E (cand5)**: recall 96,3%, alarm palsu 2,0% |

| Efek (poin persen) | Pada recall | Pada alarm palsu (FPR) |
|---|---|---|
| **Tambah data** (rata-rata D−A dan E−B) | **+46,9** | +3,2 (tidak membantu) |
| **Tambah data negatif** (rata-rata B−A dan E−D) | −10,4 | **−33,2** |
| Interaksi | +18,3 | −3,2 |

Semua pasangan berbeda nyata (McNemar: A vs B p = 0,01; D vs E p < 0,001; A vs D p < 0,001; B vs E p < 0,001).
Rincian per kelas dan per jenis negatif: `ml/uji500/ablation/hasil_ablation.md`.

## Jawaban untuk pertanyaan Bu Liliana

**Keduanya berpengaruh, tetapi pada masalah yang berbeda, dan hanya gabungan keduanya yang berhasil.**

1. **Menambah data** memperbaiki **recall** (satwa ditemukan): +47 poin. Badak 11% → 94%, gajah 47% → 98%.
   Tetapi tidak menurunkan alarm palsu: D masih mengira 73 dari 100 foto hewan lain sebagai satwa target.
2. **Menambah data negatif** memperbaiki **alarm palsu**: −33 poin. Foto hewan lain yang dikira satwa
   65% → 1% (data sedikit) dan 73% → 2% (data banyak). Tetapi tidak menaikkan recall.
3. **Interaksi:** data negatif **merugikan** bila data satwa masih sedikit. Di B, recall turun 20 poin: 42 dari
   49 foto gajah malah dilabeli `non_class`, karena di B ada 586 foto hewan lain sementara gajah hanya 219 dan
   badak 123. Di data banyak, data negatif hampir tidak mengurangi recall (−1,2 poin).

Jadi urutannya penting: **perbanyak dan seimbangkan data satwa dulu, baru tambah `non_class`.**

## Titik tengah: varian C (v1 + tambahan seimbang ~600 per satwa + data negatif)

| Ukuran | A | B | **C** | E |
|---|---|---|---|---|
| Gambar train | 2.076 | 2.949 | **4.396** | 10.579 |
| Recall | 59,8% | 40,2% | **78,4%** | 96,3% |
| Precision | 64,3% | 99,0% | **95,0%** | 97,9% |
| Alarm palsu | 32,0% | 0,4% | **4,0%** | 2,0% |
| Gajah | 46,9% | 0% | **100%** | 98,0% |
| Badak | 10,6% | 4,3% | **83,0%** | 91,5% |
| Harimau | 72,0% | 28,0% | **40,0%** | 100% |

B vs C: C benar di 97 foto yang salah di B, sebaliknya 14 (p < 0,001). C vs E: 51 vs 3 (p < 0,001).

- Menambah gajah dan badak sampai ~600 foto sudah **memulihkan kedua kelas itu** (gajah 0% → 100%, badak 4% → 83%)
  sambil mempertahankan alarm palsu rendah (4%). Jadi sedikit tambahan yang seimbang sudah cukup untuk kelas yang
  ditambah.
- Tetapi **harimau tetap rendah (40%)**. Harimau tidak ditambah di C (tetap 679 foto dari v1), sedangkan foto hewan
  lain naik ke 910. Dari 30 foto harimau yang gagal, 18 dilabeli `non_class`. Dugaan (belum dicek per foto): foto
  hewan lain berisi kucing besar lain (singa, macan tutul) yang mirip harimau. Di v3, harimau 1.608 foto dan recall
  100%.
- Kesimpulan tambahan: jumlah data satwa yang "cukup" bukan angka tetap, tetapi **bergantung pada seberapa mirip
  satwa itu dengan hewan di kelas `non_class`**. Satwa yang punya "saudara mirip" di `non_class` butuh data lebih
  banyak.

## Dugaan awal (protokol)

- H5 (data terutama menaikkan recall, terbesar untuk badak dan gajah): **didukung**.
- H6 (data negatif terutama menurunkan FP pada foto hewan lain): **didukung**.
- H7 (B lebih baik dari A dalam FP, tetapi recall tidak lebih baik): **didukung**, dan recall B malah turun.

## Batasan

- Satu kali training per varian (seed 0). Selisihnya jauh di atas 3 poin dan p McNemar kecil, jadi kesimpulan
  utama tidak bergantung pada keberuntungan satu run.
- Skor test v1 menyesatkan untuk pertanyaan ini: A mendapat mAP50 0,937 di test v1 tetapi recall 59,8% di uji
  500 foto, karena test v1 mirip dengan data training v1.
- Batasan uji 500 tetap berlaku (6 foto zebra kembar dengan data v1, 89% foto dari Open Images).
- Penjelasan kucing besar untuk harimau di C masih dugaan; belum dicek isi foto `non_class` per jenis hewan.

## Lokasi

- Model: `D:\Project\models\ablation\{A_v1,B_v1_neg,C_v1plus_neg,D_v3_noneg}\best.pt`; log training di Google Drive
  `MyDrive/ZooLens/hasil_ablation/ABL_*`.
- Hasil uji per foto: `ml/uji500/ablation/<varian>/hasil_uji500.csv`.
