# Hasil Uji Ulang 500 Foto

Model `ABL_A_v1`, confidence >= 0,5. Foto dihitung: 491 (241 positif, 250 negatif).
Kondisi visual: hasil tinjauan (ml/uji500/kondisi_final.csv).

## Ringkasan

| Ukuran | Nilai |
|---|---|
| TP / FN / FP / TN | 144 / 97 / 80 / 170 |
| Precision, TP / (TP + FP) | 64.3% |
| Recall, TP / (TP + FN) | 59.8% |
| Accuracy | 64.0% |
| False positive rate, FP / (FP + TN) | 32.0% |

## Per kelas (foto positif)

| Kelas | Foto | TP | FN tidak terdeteksi | FN salah kelas | Recall |
|---|---|---|---|---|---|
| elephant | 49 | 23 | 20 | 6 | 46.9% |
| giraffe | 48 | 43 | 5 | 0 | 89.6% |
| zebra | 47 | 37 | 4 | 6 | 78.7% |
| tiger | 50 | 36 | 7 | 7 | 72.0% |
| rhinoceros | 47 | 5 | 20 | 22 | 10.6% |

## Per kondisi visual (foto positif)

| Kondisi | Foto | TP | FN | Recall | Rata-rata confidence TP |
|---|---|---|---|---|---|
| Full | 43 | 30 | 13 | 69.8% | 0.822 |
| Occlusion ringan | 56 | 41 | 15 | 73.2% | 0.830 |
| Occlusion sedang | 46 | 26 | 20 | 56.5% | 0.746 |
| Occlusion berat | 31 | 7 | 24 | 22.6% | 0.725 |
| Truncation | 65 | 40 | 25 | 61.5% | 0.805 |

## Recall per kelas x kondisi (TP/foto)

| Kelas | Full | Occlusion ringan | Occlusion sedang | Occlusion berat | Truncation |
|---|---|---|---|---|---|
| elephant | 11/14 | 4/10 | 4/10 | 0/5 | 4/10 |
| giraffe | 3/3 | 15/15 | 6/7 | 3/7 | 16/16 |
| zebra | 8/8 | 12/16 | 6/9 | 0/1 | 11/13 |
| tiger | 7/7 | 10/10 | 9/12 | 4/6 | 6/15 |
| rhinoceros | 1/11 | 0/5 | 1/8 | 0/12 | 3/11 |

## Foto negatif per jenis

| Jenis | Foto | FP | Tingkat FP | Kelas FP |
|---|---|---|---|---|
| vegetasi rimbun | 46 | 3 | 6.5% | giraffe 2, elephant 1 |
| vegetasi lain | 54 | 7 | 13.0% | elephant 4, giraffe 3 |
| hewan lain | 100 | 65 | 65.0% | giraffe 32, elephant 20, tiger 9, zebra 2, rhinoceros 2 |
| objek/bangunan/orang | 50 | 5 | 10.0% | elephant 2, tiger 2, zebra 1 |

FP pada hewan lain (hewan sebenarnya -> prediksi): lynx -> giraffe (5), deer -> giraffe (4), mule -> elephant (3), lion -> giraffe (3), pig -> elephant (3), cattle -> tiger (3), leopard -> giraffe (2), kangaroo -> giraffe (2), camel -> giraffe (2), cattle -> giraffe (2), horse -> elephant (2), goat -> elephant (2), ostrich -> elephant (2), brown bear -> elephant (2), sheep -> elephant (2), goat -> tiger (2), camel -> elephant (2), cheetah -> giraffe (2), monkey -> giraffe (2), brown bear -> giraffe (2), hippopotamus -> elephant (1), lynx -> zebra (1), jaguar -> giraffe (1), deer -> elephant (1), bull -> giraffe (1), bull -> tiger (1), sheep -> tiger (1), kangaroo -> tiger (1), jaguar -> zebra (1), monkey -> rhinoceros (1), goat -> giraffe (1), ostrich -> giraffe (1), horse -> giraffe (1), antelope -> giraffe (1), pig -> rhinoceros (1), camel -> tiger (1).

Salah kelas pada foto positif (sebenarnya -> prediksi): rhinoceros -> elephant (12), rhinoceros -> tiger (6), zebra -> tiger (5), tiger -> giraffe (5), rhinoceros -> giraffe (4), elephant -> tiger (3), elephant -> giraffe (2), tiger -> zebra (2), elephant -> rhinoceros (1), zebra -> elephant (1).

## Hipotesa

Kriteria: `docs/UJI_500_PROTOKOL.md` (ditetapkan sebelum model dijalankan). Uji Fisher satu sisi.

- **H1: Didukung.** Tingkat FN Occlusion berat 77.4% (24 dari 31) vs Full 30.2% (13 dari 43); p = 0.0001. Rata-rata confidence deteksi benar: berat 0.725, Full 0.822.
- **H2: Didukung.** Recall Truncation zebra 84.6% (11 dari 13) vs badak + gajah 33.3% (7 dari 21; badak 3/11, gajah 4/10); p = 0.0044.
- **H3: Tidak didukung.** FP vegetasi rimbun 6.5% (3 dari 46), berlabel tiger 0. Tingkat FP jenis lain: vegetasi lain 13.0%, hewan lain 65.0%, objek/bangunan/orang 10.0%. Dari seluruh 80 FP, 11 berlabel tiger.
- **H4: Didukung.** Recall Truncation 61.5% (40 dari 65) vs Occlusion sedang + berat 42.9% (33 dari 77); p = 0.0199.
