# EXP-04: Uji Ablation — Data Lebih Banyak vs Data Negatif

PIC dataset dan evaluasi: Joseph. Ditulis 4 Desember 2026, **sebelum training dijalankan**, supaya kriteria tidak
disesuaikan dengan hasil.

## Pertanyaan

Bu Liliana (via Ezra): cand5 jauh lebih baik dari cand1, tetapi ada dua perubahan sekaligus, yaitu data lebih
banyak dan kelas `non_class` (plus foto tanpa hewan). **Mana yang lebih berpengaruh?**

## Desain 2 x 2 (+ 1 titik tengah)

|  | Tanpa data negatif | Dengan data negatif |
|---|---|---|
| **Data sedikit (v1, 2.076 gambar train, 5,5 : 1)** | A_v1 | B_v1_neg |
| **Data banyak (v3, 7.447 gambar satwa, 1,11 : 1)** | D_v3_noneg | E_v3_neg = cand5 |

- **C_v1plus_neg**: v1 + tambahan sampai ~600 gambar train per satwa (1,13 : 1) + data negatif. Ini titik tengah
  untuk melihat apakah sedikit tambahan yang seimbang sudah cukup.
- **Data negatif** = foto hewan lain (kelas `non_class`) + foto tanpa hewan (label kosong). Proporsinya sama dengan
  v3: sekitar 0,28 foto hewan lain dan 0,14 foto kosong per foto satwa.
- **D tanpa negatif**: foto yang isinya hanya hewan lain dan foto kosong dibuang, kotak `non_class` di foto satwa
  target dihapus (diputuskan Joseph).
- Semua gambar tambahan diambil dari split yang sama di v3 (train dari train, val dari val), jadi aturan
  anti-bocor split v3 tetap berlaku. Tidak ada foto uji 500 di varian mana pun.
- Dataset lama tidak diubah: MD5 31.458 file v1 dan v3 sama sebelum dan sesudah varian dibangun.

| Varian | Kelas | Train | Val | Test |
|---|---|---|---|---|
| A_v1 | 5 | 2.076 | 261 | 259 (test v1) |
| B_v1_neg | 6 | 2.949 | 371 | 259 |
| C_v1plus_neg | 6 | 4.396 | 553 | 259 |
| D_v3_noneg | 5 | 7.447 | 933 | 259 |
| E_v3_neg (cand5) | 6 | 10.579 | 1.325 | (1.225) |

Dataset: `D:\Project\DataSetZoo\ablation\` (dibangun dengan `ml/scripts/build_ablation.py`, ringkasan per varian
di `ringkasan.txt`).

## Training

Semua varian memakai setting yang **sama persis dengan cand5** (disalin dari checkpoint): YOLO11s pretrained,
AdamW, lr0 0,001, 35 epoch, patience 15, imgsz 640, batch 32, seed 0, Ultralytics 8.4.219. Dilatih di Google Colab
(T4) dengan `ml/notebooks/exp04_ablation.ipynb`. E tidak dilatih ulang; cand5 dipakai apa adanya karena sudah
dilatih dengan setting yang sama.

## Pengujian

1. **Utama: uji 500 foto beku** (491 foto dihitung), aturan sama seperti `UJI_500_PROTOKOL.md` dan adendumnya:
   confidence >= 0,5, deteksi `non_class` dihitung "bukan satwa target".
2. Pendukung: mAP per kelas pada test v1 (259 gambar, sama untuk semua varian; dihitung di notebook).

## Cara membaca hasil (ditetapkan sekarang)

- **Efek data** = rata-rata (D − A) dan (E − B). **Efek negatif** = rata-rata (B − A) dan (E − D).
- Yang "lebih berpengaruh" dinilai terpisah untuk dua ukuran utama: **recall** (satwa ditemukan) dan **false
  positive rate** (alarm palsu). Faktor dengan efek mutlak lebih besar adalah yang lebih berpengaruh untuk ukuran
  itu. Jawaban bisa berbeda untuk keduanya, dan itu akan dilaporkan apa adanya.
- Selisih dianggap nyata bila uji McNemar pasangan terkait p < 0,05. Karena tiap varian hanya dilatih sekali,
  selisih di bawah sekitar 3 poin tidak disimpulkan.

### Dugaan awal (boleh salah)

- H5: tambahan data terutama menaikkan **recall**, terbesar untuk badak dan gajah.
- H6: data negatif terutama menurunkan **false positive rate pada foto hewan lain**.
- H7: B lebih baik dari A dalam false positive rate, tetapi recall-nya tidak lebih baik.

## Batasan yang sudah diketahui

- Menambah data negatif juga menambah jumlah gambar (A 2.076 → B 2.949), jadi "efek negatif" sedikit tercampur
  dengan jumlah gambar. Satwa targetnya sama persis, jadi pengaruh ini kecil.
- Satu kali training per varian. Ulangan dengan seed lain bisa dilakukan bila ada selisih yang tipis.
- Batasan uji 500 tetap berlaku: 6 foto zebra kembar dengan data v1 (dilaporkan sebagai sensitivitas), dan 89% foto
  uji dari Open Images.

## Langkah

1. Upload `B_v1_neg.zip`, `C_v1plus_neg.zip`, `D_v3_noneg.zip` (dari `D:\Project\DataSetZoo\ablation\`) dan
   `ZooLens_final.zip` ke `MyDrive/ZooLens/ablation/`.
2. Jalankan notebook sekali per varian (A, B, C, D). Hasil ada di `MyDrive/ZooLens/hasil_ablation/ABL_<varian>/`.
3. Unduh tiap `best.pt`, lalu di laptop:

```
D:/Project/zoolens-venv/Scripts/python ml/scripts/uji500/run_uji500.py --model <best.pt> --root D:/Project/DataSetZoo/uji500 --manifest ml/uji500/manifest_uji500.csv --out ml/uji500/ablation/<varian>/prediksi.csv
python ml/scripts/uji500/analyze_uji500.py --manifest ml/uji500/manifest_uji500.csv --pred ml/uji500/ablation/<varian>/prediksi.csv --kondisi ml/uji500/kondisi_final.csv --model-name ABL_<varian> --out ml/uji500/ablation/<varian>
python ml/scripts/uji500/compare_ablation.py --hasil A=ml/uji500/ablation/A_v1/hasil_uji500.csv B=... C=... D=... E=ml/uji500/cand5/conf0.5/hasil_uji500.csv --out ml/uji500/ablation/hasil_ablation.md
```
