# Hasil Uji Ulang 500 Foto

Model `ABL_D_v3_noneg`, confidence >= 0,5. Foto dihitung: 491 (241 positif, 250 negatif).
Kondisi visual: hasil tinjauan (ml/uji500/kondisi_final.csv).

## Ringkasan

| Ukuran | Nilai |
|---|---|
| TP / FN / FP / TN | 235 / 6 / 92 / 158 |
| Precision, TP / (TP + FP) | 71.9% |
| Recall, TP / (TP + FN) | 97.5% |
| Accuracy | 80.0% |
| False positive rate, FP / (FP + TN) | 36.8% |

## Per kelas (foto positif)

| Kelas | Foto | TP | FN tidak terdeteksi | FN salah kelas | Recall |
|---|---|---|---|---|---|
| elephant | 49 | 48 | 1 | 0 | 98.0% |
| giraffe | 48 | 48 | 0 | 0 | 100.0% |
| zebra | 47 | 46 | 1 | 0 | 97.9% |
| tiger | 50 | 49 | 1 | 0 | 98.0% |
| rhinoceros | 47 | 44 | 1 | 2 | 93.6% |

## Per kondisi visual (foto positif)

| Kondisi | Foto | TP | FN | Recall | Rata-rata confidence TP |
|---|---|---|---|---|---|
| Full | 43 | 43 | 0 | 100.0% | 0.884 |
| Occlusion ringan | 56 | 56 | 0 | 100.0% | 0.877 |
| Occlusion sedang | 46 | 44 | 2 | 95.7% | 0.850 |
| Occlusion berat | 31 | 27 | 4 | 87.1% | 0.766 |
| Truncation | 65 | 65 | 0 | 100.0% | 0.874 |

## Recall per kelas x kondisi (TP/foto)

| Kelas | Full | Occlusion ringan | Occlusion sedang | Occlusion berat | Truncation |
|---|---|---|---|---|---|
| elephant | 14/14 | 10/10 | 10/10 | 4/5 | 10/10 |
| giraffe | 3/3 | 15/15 | 7/7 | 7/7 | 16/16 |
| zebra | 8/8 | 16/16 | 8/9 | 1/1 | 13/13 |
| tiger | 7/7 | 10/10 | 12/12 | 5/6 | 15/15 |
| rhinoceros | 11/11 | 5/5 | 7/8 | 10/12 | 11/11 |

## Foto negatif per jenis

| Jenis | Foto | FP | Tingkat FP | Kelas FP |
|---|---|---|---|---|
| vegetasi rimbun | 46 | 6 | 13.0% | elephant 3, rhinoceros 2, tiger 1 |
| vegetasi lain | 54 | 8 | 14.8% | elephant 3, rhinoceros 3, giraffe 1, tiger 1 |
| hewan lain | 100 | 73 | 73.0% | elephant 28, rhinoceros 23, tiger 13, giraffe 7, zebra 2 |
| objek/bangunan/orang | 50 | 5 | 10.0% | elephant 3, rhinoceros 1, giraffe 1 |

FP pada hewan lain (hewan sebenarnya -> prediksi): pig -> rhinoceros (4), brown bear -> elephant (4), goat -> elephant (4), mule -> elephant (3), hippopotamus -> rhinoceros (3), leopard -> tiger (3), lynx -> tiger (3), lion -> tiger (3), deer -> rhinoceros (2), camel -> giraffe (2), antelope -> rhinoceros (2), goat -> rhinoceros (2), ostrich -> elephant (2), sheep -> elephant (2), bull -> elephant (2), camel -> elephant (2), cheetah -> tiger (2), bull -> rhinoceros (2), brown bear -> rhinoceros (2), pig -> elephant (2), monkey -> rhinoceros (2), lynx -> giraffe (1), deer -> zebra (1), kangaroo -> elephant (1), lion -> giraffe (1), cattle -> tiger (1), deer -> giraffe (1), horse -> elephant (1), mule -> rhinoceros (1), lion -> elephant (1), cattle -> rhinoceros (1), horse -> rhinoceros (1), hippopotamus -> elephant (1), jaguar -> giraffe (1), ostrich -> zebra (1), cattle -> giraffe (1), kangaroo -> rhinoceros (1), cattle -> elephant (1), ostrich -> tiger (1), monkey -> elephant (1), deer -> elephant (1).

Salah kelas pada foto positif (sebenarnya -> prediksi): rhinoceros -> elephant (2).

## Hipotesa

Kriteria: `docs/UJI_500_PROTOKOL.md` (ditetapkan sebelum model dijalankan). Uji Fisher satu sisi.

- **H1: Belum pasti.** Tingkat FN Occlusion berat 12.9% (4 dari 31) vs Full 0.0% (0 dari 43); p = 0.0273. Rata-rata confidence deteksi benar: berat 0.766, Full 0.884.
- **H2: Tidak didukung.** Recall Truncation zebra 100.0% (13 dari 13) vs badak + gajah 100.0% (21 dari 21; badak 11/11, gajah 10/10); p = 1.0000.
- **H3: Tidak didukung.** FP vegetasi rimbun 13.0% (6 dari 46), berlabel tiger 1. Tingkat FP jenis lain: vegetasi lain 14.8%, hewan lain 73.0%, objek/bangunan/orang 10.0%. Dari seluruh 92 FP, 15 berlabel tiger.
- **H4: Didukung.** Recall Truncation 100.0% (65 dari 65) vs Occlusion sedang + berat 92.2% (71 dari 77); p = 0.0232.
