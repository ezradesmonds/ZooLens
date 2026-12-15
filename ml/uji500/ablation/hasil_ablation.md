# EXP-04: uji ablation pada uji 500 foto

491 foto dihitung (241 positif, 250 negatif), confidence >= 0,5, deteksi `non_class` dihitung "bukan satwa target". Semua varian dilatih dengan setting cand5.

| Varian | Data |
|---|---|
| A | v1 (sedikit, tanpa negatif) |
| B | v1 + negatif |
| C | v1 + tambahan seimbang + negatif |
| D | v3 tanpa negatif (banyak) |
| E | v3 + negatif (cand5) |

## Hasil per varian (%)

| Ukuran | A | B | C | D | E |
|---|---|---|---|---|---|
| Recall | 59.8 | 40.2 | 78.4 | 97.5 | 96.3 |
| Precision | 64.3 | 99.0 | 95.0 | 71.9 | 97.9 |
| False positive rate | 32.0 | 0.4 | 4.0 | 36.8 | 2.0 |
| Accuracy | 64.0 | 70.5 | 87.4 | 80.0 | 97.1 |
| Recall elephant (49) | 46.9 | 0.0 | 100.0 | 98.0 | 98.0 |
| Recall giraffe (48) | 89.6 | 81.2 | 81.2 | 100.0 | 97.9 |
| Recall zebra (47) | 78.7 | 89.4 | 89.4 | 97.9 | 93.6 |
| Recall tiger (50) | 72.0 | 28.0 | 40.0 | 98.0 | 100.0 |
| Recall rhinoceros (47) | 10.6 | 4.3 | 83.0 | 93.6 | 91.5 |
| FP vegetasi rimbun (46) | 6.5 | 0.0 | 2.2 | 13.0 | 6.5 |
| FP vegetasi lain (54) | 13.0 | 0.0 | 0.0 | 14.8 | 0.0 |
| FP hewan lain (100) | 65.0 | 1.0 | 8.0 | 73.0 | 2.0 |
| FP objek/bangunan/orang (50) | 10.0 | 0.0 | 2.0 | 10.0 | 0.0 |

## Efek (poin persen; tanda + berarti naik)

Untuk false positive rate, angka negatif berarti **membaik** (alarm palsu turun).

| Ukuran | Data, tanpa negatif (D-A) | Data, dengan negatif (E-B) | **Efek data** | Negatif, data sedikit (B-A) | Negatif, data banyak (E-D) | **Efek negatif** | Interaksi |
|---|---|---|---|---|---|---|---|
| Recall | +37.8 | +56.0 | **+46.9** | -19.5 | -1.2 | **-10.4** | +18.3 |
| Precision | +7.6 | -1.1 | **+3.2** | +34.7 | +26.0 | **+30.4** | -8.7 |
| False positive rate | +4.8 | +1.6 | **+3.2** | -31.6 | -34.8 | **-33.2** | -3.2 |
| Accuracy | +16.1 | +26.7 | **+21.4** | +6.5 | +17.1 | **+11.8** | +10.6 |
| Recall elephant (49) | +51.0 | +98.0 | **+74.5** | -46.9 | +0.0 | **-23.5** | +46.9 |
| Recall giraffe (48) | +10.4 | +16.7 | **+13.5** | -8.3 | -2.1 | **-5.2** | +6.2 |
| Recall zebra (47) | +19.1 | +4.3 | **+11.7** | +10.6 | -4.3 | **+3.2** | -14.9 |
| Recall tiger (50) | +26.0 | +72.0 | **+49.0** | -44.0 | +2.0 | **-21.0** | +46.0 |
| Recall rhinoceros (47) | +83.0 | +87.2 | **+85.1** | -6.4 | -2.1 | **-4.3** | +4.3 |
| FP vegetasi rimbun (46) | +6.5 | +6.5 | **+6.5** | -6.5 | -6.5 | **-6.5** | +0.0 |
| FP vegetasi lain (54) | +1.9 | +0.0 | **+0.9** | -13.0 | -14.8 | **-13.9** | -1.9 |
| FP hewan lain (100) | +8.0 | +1.0 | **+4.5** | -64.0 | -71.0 | **-67.5** | -7.0 |
| FP objek/bangunan/orang (50) | +0.0 | +0.0 | **+0.0** | -10.0 | -10.0 | **-10.0** | +0.0 |

## Uji McNemar per pasangan (benar/salah per foto)

| Pasangan | Hanya kiri benar | Hanya kanan benar | p |
|---|---|---|---|
| A vs B | 57 | 89 | 0.01 |
| D vs E | 6 | 90 | 2.5e-20 |
| A vs D | 40 | 119 | 2.6e-10 |
| B vs E | 5 | 136 | 3.2e-34 |
| B vs D | 91 | 138 | 0.0023 |
| B vs C | 14 | 97 | 1.9e-16 |
| C vs E | 3 | 51 | 2.9e-12 |

Catatan: satu kali training per varian (seed 0). Selisih beberapa poin bisa karena acak; perhatikan p McNemar sebelum menyimpulkan.
