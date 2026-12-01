# Perbandingan cand1 vs cand5 pada uji 500 foto

Foto, kondisi visual (`kondisi_final.csv`), aturan TP/FN/FP/TN, dan confidence >= 0,5 sama untuk kedua model.
Untuk cand5 (6 kelas), deteksi `non_class` dihitung "bukan satwa target" (adendum protokol 1 Des 2026).

## Semua foto yang dihitung (491 foto)

| Ukuran | cand1 | cand5 |
|---|---|---|
| TP / FN / FP / TN | 158 / 83 / 66 / 184 | 232 / 9 / 5 / 245 |
| Precision | 70.5% | 97.9% |
| Recall | 65.6% | 96.3% |
| Accuracy | 69.7% | 97.1% |
| False positive rate | 26.4% | 2.0% |

Uji McNemar (eksak, per foto): cand5 benar tetapi cand1 salah = 140 foto; cand1 benar tetapi cand5 salah = 5 foto; p = 2.3e-35.

## Tanpa 6 foto uji yang kembar dengan data training (sensitivitas) (485 foto)

| Ukuran | cand1 | cand5 |
|---|---|---|
| TP / FN / FP / TN | 153 / 82 / 66 / 184 | 227 / 8 / 5 / 245 |
| Precision | 69.9% | 97.8% |
| Recall | 65.1% | 96.6% |
| Accuracy | 69.5% | 97.3% |
| False positive rate | 26.4% | 2.0% |

Uji McNemar (eksak, per foto): cand5 benar tetapi cand1 salah = 140 foto; cand1 benar tetapi cand5 salah = 5 foto; p = 2.3e-35.

## Recall per kelas (foto positif)

| Kelas | Foto | cand1 | cand5 |
|---|---|---|---|
| elephant | 49 | 44.9% (22) | 98.0% (48) |
| giraffe | 48 | 93.8% (45) | 97.9% (47) |
| zebra | 47 | 95.7% (45) | 93.6% (44) |
| tiger | 50 | 64.0% (32) | 100.0% (50) |
| rhinoceros | 47 | 29.8% (14) | 91.5% (43) |

## Tingkat FP per jenis foto negatif

| Jenis | Foto | cand1 | cand5 |
|---|---|---|---|
| vegetasi rimbun | 46 | 6.5% (3) | 6.5% (3) |
| vegetasi lain | 54 | 13.0% (7) | 0.0% (0) |
| hewan lain | 100 | 50.0% (50) | 2.0% (2) |
| objek/bangunan/orang | 50 | 12.0% (6) | 0.0% (0) |

## Per sumber foto

Sebagian besar data tambahan v3 juga dari Open Images, jadi foto uji dari sumber lain lebih menguji kemampuan umum.

| Sumber | Kelompok | Foto | Ukuran | cand1 | cand5 |
|---|---|---|---|---|---|
| Foto pilot tim | Positif | 18 | Recall | 33.3% (6) | 100.0% (18) |
| Open Images V7 | Positif | 189 | Recall | 73.5% (139) | 97.4% (184) |
| Open Images V7 | Negatif | 250 | Tingkat FP | 26.4% (66) | 2.0% (5) |
| iNaturalist | Positif | 34 | Recall | 38.2% (13) | 88.2% (30) |

## Kelas `non_class` pada cand5

- Foto "hewan lain" (negatif) yang mendapat deteksi `non_class`: 93 dari 100.
- Foto yang deteksi teratasnya `non_class`: 96 (96 negatif, 0 positif). Jadi aturan "abaikan non_class" dan "tampilkan deteksi teratas" memberi hasil yang sama pada subset ini.
