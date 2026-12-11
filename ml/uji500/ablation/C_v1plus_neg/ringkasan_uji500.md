# Hasil Uji Ulang 500 Foto

Model `ABL_C_v1plus_neg`, confidence >= 0,5. Foto dihitung: 491 (241 positif, 250 negatif).
Kondisi visual: hasil tinjauan (ml/uji500/kondisi_final.csv).

## Ringkasan

| Ukuran | Nilai |
|---|---|
| TP / FN / FP / TN | 189 / 52 / 10 / 240 |
| Precision, TP / (TP + FP) | 95.0% |
| Recall, TP / (TP + FN) | 78.4% |
| Accuracy | 87.4% |
| False positive rate, FP / (FP + TN) | 4.0% |

## Per kelas (foto positif)

| Kelas | Foto | TP | FN tidak terdeteksi | FN salah kelas | Recall |
|---|---|---|---|---|---|
| elephant | 49 | 49 | 0 | 0 | 100.0% |
| giraffe | 48 | 39 | 9 | 0 | 81.2% |
| zebra | 47 | 42 | 5 | 0 | 89.4% |
| tiger | 50 | 20 | 29 | 1 | 40.0% |
| rhinoceros | 47 | 39 | 5 | 3 | 83.0% |

## Per kondisi visual (foto positif)

| Kondisi | Foto | TP | FN | Recall | Rata-rata confidence TP |
|---|---|---|---|---|---|
| Full | 43 | 40 | 3 | 93.0% | 0.870 |
| Occlusion ringan | 56 | 53 | 3 | 94.6% | 0.852 |
| Occlusion sedang | 46 | 33 | 13 | 71.7% | 0.868 |
| Occlusion berat | 31 | 17 | 14 | 54.8% | 0.765 |
| Truncation | 65 | 46 | 19 | 70.8% | 0.865 |

## Recall per kelas x kondisi (TP/foto)

| Kelas | Full | Occlusion ringan | Occlusion sedang | Occlusion berat | Truncation |
|---|---|---|---|---|---|
| elephant | 14/14 | 10/10 | 10/10 | 5/5 | 10/10 |
| giraffe | 3/3 | 13/15 | 6/7 | 2/7 | 15/16 |
| zebra | 8/8 | 16/16 | 8/9 | 0/1 | 10/13 |
| tiger | 6/7 | 9/10 | 2/12 | 1/6 | 2/15 |
| rhinoceros | 9/11 | 5/5 | 7/8 | 9/12 | 9/11 |

## Foto negatif per jenis

| Jenis | Foto | FP | Tingkat FP | Kelas FP |
|---|---|---|---|---|
| vegetasi rimbun | 46 | 1 | 2.2% | elephant 1 |
| vegetasi lain | 54 | 0 | 0.0% | - |
| hewan lain | 100 | 8 | 8.0% | elephant 4, rhinoceros 3, zebra 1 |
| objek/bangunan/orang | 50 | 1 | 2.0% | elephant 1 |

FP pada hewan lain (hewan sebenarnya -> prediksi): bull -> elephant (2), pig -> rhinoceros (2), hippopotamus -> rhinoceros (1), goat -> elephant (1), brown bear -> elephant (1), jaguar -> zebra (1).

Salah kelas pada foto positif (sebenarnya -> prediksi): rhinoceros -> elephant (3), tiger -> zebra (1).

## Hipotesa

Kriteria: `docs/UJI_500_PROTOKOL.md` (ditetapkan sebelum model dijalankan). Uji Fisher satu sisi.

- **H1: Belum pasti.** Tingkat FN Occlusion berat 45.2% (14 dari 31) vs Full 7.0% (3 dari 43); p = 0.0002. Rata-rata confidence deteksi benar: berat 0.765, Full 0.870.
- **H2: Tidak didukung.** Recall Truncation zebra 76.9% (10 dari 13) vs badak + gajah 90.5% (19 dari 21; badak 9/11, gajah 10/10); p = 0.9414.
- **H3: Tidak didukung.** FP vegetasi rimbun 2.2% (1 dari 46), berlabel tiger 0. Tingkat FP jenis lain: vegetasi lain 0.0%, hewan lain 8.0%, objek/bangunan/orang 2.0%. Dari seluruh 10 FP, 0 berlabel tiger.
- **H4: Belum pasti.** Recall Truncation 70.8% (46 dari 65) vs Occlusion sedang + berat 64.9% (50 dari 77); p = 0.2882.
