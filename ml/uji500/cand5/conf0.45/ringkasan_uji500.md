# Hasil Uji Ulang 500 Foto

Model `T3_W6_cand5_yolo11s_adamw_lr001`, confidence >= 0,45. Foto dihitung: 491 (241 positif, 250 negatif).
Kondisi visual: hasil tinjauan (ml/uji500/kondisi_final.csv).

## Ringkasan

| Ukuran | Nilai |
|---|---|
| TP / FN / FP / TN | 233 / 8 / 5 / 245 |
| Precision, TP / (TP + FP) | 97.9% |
| Recall, TP / (TP + FN) | 96.7% |
| Accuracy | 97.4% |
| False positive rate, FP / (FP + TN) | 2.0% |

## Per kelas (foto positif)

| Kelas | Foto | TP | FN tidak terdeteksi | FN salah kelas | Recall |
|---|---|---|---|---|---|
| elephant | 49 | 48 | 1 | 0 | 98.0% |
| giraffe | 48 | 48 | 0 | 0 | 100.0% |
| zebra | 47 | 44 | 3 | 0 | 93.6% |
| tiger | 50 | 50 | 0 | 0 | 100.0% |
| rhinoceros | 47 | 43 | 1 | 3 | 91.5% |

## Per kondisi visual (foto positif)

| Kondisi | Foto | TP | FN | Recall | Rata-rata confidence TP |
|---|---|---|---|---|---|
| Full | 43 | 43 | 0 | 100.0% | 0.903 |
| Occlusion ringan | 56 | 56 | 0 | 100.0% | 0.882 |
| Occlusion sedang | 46 | 44 | 2 | 95.7% | 0.856 |
| Occlusion berat | 31 | 28 | 3 | 90.3% | 0.819 |
| Truncation | 65 | 62 | 3 | 95.4% | 0.889 |

## Recall per kelas x kondisi (TP/foto)

| Kelas | Full | Occlusion ringan | Occlusion sedang | Occlusion berat | Truncation |
|---|---|---|---|---|---|
| elephant | 14/14 | 10/10 | 10/10 | 4/5 | 10/10 |
| giraffe | 3/3 | 15/15 | 7/7 | 7/7 | 16/16 |
| zebra | 8/8 | 16/16 | 8/9 | 1/1 | 11/13 |
| tiger | 7/7 | 10/10 | 12/12 | 6/6 | 15/15 |
| rhinoceros | 11/11 | 5/5 | 7/8 | 10/12 | 10/11 |

## Foto negatif per jenis

| Jenis | Foto | FP | Tingkat FP | Kelas FP |
|---|---|---|---|---|
| vegetasi rimbun | 46 | 3 | 6.5% | elephant 2, rhinoceros 1 |
| vegetasi lain | 54 | 0 | 0.0% | - |
| hewan lain | 100 | 2 | 2.0% | rhinoceros 1, zebra 1 |
| objek/bangunan/orang | 50 | 0 | 0.0% | - |

FP pada hewan lain (hewan sebenarnya -> prediksi): goat -> rhinoceros (1), jaguar -> zebra (1).

Salah kelas pada foto positif (sebenarnya -> prediksi): rhinoceros -> elephant (3).

## Hipotesa

Kriteria: `docs/UJI_500_PROTOKOL.md` (ditetapkan sebelum model dijalankan). Uji Fisher satu sisi.

- **H1: Belum pasti.** Tingkat FN Occlusion berat 9.7% (3 dari 31) vs Full 0.0% (0 dari 43); p = 0.0693. Rata-rata confidence deteksi benar: berat 0.819, Full 0.903.
- **H2: Tidak didukung.** Recall Truncation zebra 84.6% (11 dari 13) vs badak + gajah 95.2% (20 dari 21; badak 10/11, gajah 10/10); p = 0.9522.
- **H3: Tidak didukung.** FP vegetasi rimbun 6.5% (3 dari 46), berlabel tiger 0. Tingkat FP jenis lain: vegetasi lain 0.0%, hewan lain 2.0%, objek/bangunan/orang 0.0%. Dari seluruh 5 FP, 0 berlabel tiger.
- **H4: Belum pasti.** Recall Truncation 95.4% (62 dari 65) vs Occlusion sedang + berat 93.5% (72 dari 77); p = 0.4572.
