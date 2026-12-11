# EXP-04 Hasil: Data Lebih Banyak vs Data Negatif

PIC: Joseph. Dijalankan 11 Desember 2026 sesuai `docs/ABLATION_PROTOKOL.md` (ditulis sebelum training).
A, B, D dilatih di Google Colab (T4) dengan setting cand5; E = cand5. Uji: 500 foto beku (491 dihitung),
confidence >= 0,5, deteksi `non_class` dihitung "bukan satwa target". Varian C belum dilatih.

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
- Varian C (v1 + tambahan seimbang ~600 per satwa + negatif) belum dilatih. C akan menunjukkan berapa banyak
  data satwa yang cukup supaya `non_class` tidak lagi merugikan.

## Lokasi

- Model: `D:\Project\models\ablation\{A_v1,B_v1_neg,D_v3_noneg}\best.pt`; log training di Google Drive
  `MyDrive/ZooLens/hasil_ablation/ABL_*`.
- Hasil uji per foto: `ml/uji500/ablation/<varian>/hasil_uji500.csv`.
