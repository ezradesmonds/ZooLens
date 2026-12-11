# Hasil Uji Ulang 500 Foto

Model `ABL_B_v1_neg`, confidence >= 0,5. Foto dihitung: 491 (241 positif, 250 negatif).
Kondisi visual: hasil tinjauan (ml/uji500/kondisi_final.csv).

## Ringkasan

| Ukuran | Nilai |
|---|---|
| TP / FN / FP / TN | 97 / 144 / 1 / 249 |
| Precision, TP / (TP + FP) | 99.0% |
| Recall, TP / (TP + FN) | 40.2% |
| Accuracy | 70.5% |
| False positive rate, FP / (FP + TN) | 0.4% |

## Per kelas (foto positif)

| Kelas | Foto | TP | FN tidak terdeteksi | FN salah kelas | Recall |
|---|---|---|---|---|---|
| elephant | 49 | 0 | 49 | 0 | 0.0% |
| giraffe | 48 | 39 | 9 | 0 | 81.2% |
| zebra | 47 | 42 | 5 | 0 | 89.4% |
| tiger | 50 | 14 | 36 | 0 | 28.0% |
| rhinoceros | 47 | 2 | 45 | 0 | 4.3% |

## Per kondisi visual (foto positif)

| Kondisi | Foto | TP | FN | Recall | Rata-rata confidence TP |
|---|---|---|---|---|---|
| Full | 43 | 16 | 27 | 37.2% | 0.874 |
| Occlusion ringan | 56 | 35 | 21 | 62.5% | 0.829 |
| Occlusion sedang | 46 | 17 | 29 | 37.0% | 0.843 |
| Occlusion berat | 31 | 5 | 26 | 16.1% | 0.781 |
| Truncation | 65 | 24 | 41 | 36.9% | 0.842 |

## Recall per kelas x kondisi (TP/foto)

| Kelas | Full | Occlusion ringan | Occlusion sedang | Occlusion berat | Truncation |
|---|---|---|---|---|---|
| elephant | 0/14 | 0/10 | 0/10 | 0/5 | 0/10 |
| giraffe | 3/3 | 14/15 | 6/7 | 3/7 | 13/16 |
| zebra | 8/8 | 16/16 | 8/9 | 1/1 | 9/13 |
| tiger | 5/7 | 4/10 | 3/12 | 0/6 | 2/15 |
| rhinoceros | 0/11 | 1/5 | 0/8 | 1/12 | 0/11 |

## Foto negatif per jenis

| Jenis | Foto | FP | Tingkat FP | Kelas FP |
|---|---|---|---|---|
| vegetasi rimbun | 46 | 0 | 0.0% | - |
| vegetasi lain | 54 | 0 | 0.0% | - |
| hewan lain | 100 | 1 | 1.0% | zebra 1 |
| objek/bangunan/orang | 50 | 0 | 0.0% | - |

FP pada hewan lain (hewan sebenarnya -> prediksi): jaguar -> zebra (1).

Salah kelas pada foto positif (sebenarnya -> prediksi): tidak ada.

## Hipotesa

Kriteria: `docs/UJI_500_PROTOKOL.md` (ditetapkan sebelum model dijalankan). Uji Fisher satu sisi.

- **H1: Didukung.** Tingkat FN Occlusion berat 83.9% (26 dari 31) vs Full 62.8% (27 dari 43); p = 0.0406. Rata-rata confidence deteksi benar: berat 0.781, Full 0.874.
- **H2: Didukung.** Recall Truncation zebra 69.2% (9 dari 13) vs badak + gajah 0.0% (0 dari 21; badak 0/11, gajah 0/10); p = 0.0000.
- **H3: Tidak didukung.** FP vegetasi rimbun 0.0% (0 dari 46), berlabel tiger 0. Tingkat FP jenis lain: vegetasi lain 0.0%, hewan lain 1.0%, objek/bangunan/orang 0.0%. Dari seluruh 1 FP, 0 berlabel tiger.
- **H4: Belum pasti.** Recall Truncation 36.9% (24 dari 65) vs Occlusion sedang + berat 28.6% (22 dari 77); p = 0.1895.
