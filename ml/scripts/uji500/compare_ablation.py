"""Tabel uji ablation (EXP-04) pada uji 500 foto: mana yang lebih berpengaruh, data lebih banyak atau data negatif?

Masukan: hasil_uji500.csv (dari analyze_uji500.py) per varian. Varian A, B, D, E wajib (desain 2 x 2);
C opsional (titik tengah: data sedikit-seimbang + negatif).

          tanpa negatif   dengan negatif
  sedikit       A               B
  banyak        D               E   (E = cand5)

Efek data     = rata-rata (D - A) dan (E - B)
Efek negatif  = rata-rata (B - A) dan (E - D)
Interaksi     = (E - D) - (B - A): apakah data negatif lebih berguna saat datanya sudah banyak (atau sebaliknya).

Contoh:
  python ml/scripts/uji500/compare_ablation.py --hasil A=ml/uji500/ablation/A_v1/hasil_uji500.csv \
      B=... C=... D=... E=ml/uji500/cand5/conf0.5/hasil_uji500.csv --out ml/uji500/ablation/hasil_ablation.md
"""
import argparse, collections, csv
from scipy.stats import binomtest

CLASSES = ['elephant', 'giraffe', 'zebra', 'tiger', 'rhinoceros']
NEG = ['vegetasi rimbun', 'vegetasi lain', 'hewan lain', 'objek/bangunan/orang']
DESC = {'A': 'v1 (sedikit, tanpa negatif)', 'B': 'v1 + negatif', 'C': 'v1 + tambahan seimbang + negatif',
        'D': 'v3 tanpa negatif (banyak)', 'E': 'v3 + negatif (cand5)'}

ap = argparse.ArgumentParser()
ap.add_argument('--hasil', nargs='+', required=True, help='VARIAN=path/hasil_uji500.csv')
ap.add_argument('--out', required=True)
a = ap.parse_args()
H = {}
for x in a.hasil:
    k, p = x.split('=', 1)
    H[k] = {r['file']: r for r in csv.DictReader(open(p, encoding='utf-8'))}
V = [k for k in 'ABCDE' if k in H]
assert all(k in H for k in 'ABDE'), 'A, B, D, E wajib ada'
files = sorted(H['A'])
assert all(sorted(H[k]) == files for k in V), 'foto yang dihitung berbeda antar varian'


def rate(k, fs, key):
    return 100 * sum(H[k][f]['status'] == key for f in fs) / len(fs) if fs else float('nan')


pos = [f for f in files if H['A'][f]['kelompok'] == 'Positif']
neg = [f for f in files if H['A'][f]['kelompok'] == 'Negatif']


def metrics(k):
    n = collections.Counter(H[k][f]['status'] for f in files)
    tp, fp = n['TP'], n['FP']
    return {'Recall': rate(k, pos, 'TP'), 'Precision': 100 * tp / (tp + fp) if tp + fp else float('nan'),
            'False positive rate': rate(k, neg, 'FP'),
            'Accuracy': 100 * (n['TP'] + n['TN']) / len(files)}


def ok(k, f): return H[k][f]['status'] in ('TP', 'TN')


def mcnemar(x, y):
    xo = sum(ok(x, f) and not ok(y, f) for f in files); yo = sum(ok(y, f) and not ok(x, f) for f in files)
    return xo, yo, (binomtest(yo, xo + yo, 0.5).pvalue if xo + yo else 1.0)


rows = {}  # nama ukuran -> {varian: nilai}
for k in V:
    for m, v in metrics(k).items(): rows.setdefault(m, {})[k] = v
for c in CLASSES:
    fs = [f for f in pos if H['A'][f]['kelas'] == c]
    for k in V: rows.setdefault(f'Recall {c} ({len(fs)})', {})[k] = rate(k, fs, 'TP')
for t in NEG:
    fs = [f for f in neg if H['A'][f]['jenis_negatif'] == t]
    for k in V: rows.setdefault(f'FP {t} ({len(fs)})', {})[k] = rate(k, fs, 'FP')

f1 = lambda v: f'{v:.1f}'
sg = lambda v: f'{v:+.1f}'
L = ['# EXP-04: uji ablation pada uji 500 foto', '',
     f'{len(files)} foto dihitung ({len(pos)} positif, {len(neg)} negatif), confidence >= 0,5, deteksi `non_class` '
     'dihitung "bukan satwa target". Semua varian dilatih dengan setting cand5.', '',
     '| Varian | Data |', '|---|---|'] + [f'| {k} | {DESC[k]} |' for k in V] + ['',
     '## Hasil per varian (%)', '', '| Ukuran | ' + ' | '.join(V) + ' |', '|---|' + '---|' * len(V)]
for m, d in rows.items():
    L.append(f'| {m} | ' + ' | '.join(f1(d[k]) for k in V) + ' |')

L += ['', '## Efek (poin persen; tanda + berarti naik)', '',
      'Untuk false positive rate, angka negatif berarti **membaik** (alarm palsu turun).', '',
      '| Ukuran | Data, tanpa negatif (D-A) | Data, dengan negatif (E-B) | **Efek data** | Negatif, data sedikit (B-A) '
      '| Negatif, data banyak (E-D) | **Efek negatif** | Interaksi |', '|---|---|---|---|---|---|---|---|']
for m, d in rows.items():
    da, eb, ba, ed = d['D'] - d['A'], d['E'] - d['B'], d['B'] - d['A'], d['E'] - d['D']
    L.append(f'| {m} | {sg(da)} | {sg(eb)} | **{sg((da + eb) / 2)}** | {sg(ba)} | {sg(ed)} | **{sg((ba + ed) / 2)}** '
             f'| {sg(ed - ba)} |')

L += ['', '## Uji McNemar per pasangan (benar/salah per foto)', '', '| Pasangan | Hanya kiri benar | Hanya kanan benar | p |',
      '|---|---|---|---|']
pairs = [('A', 'B'), ('D', 'E'), ('A', 'D'), ('B', 'E'), ('B', 'D')] + ([('B', 'C'), ('C', 'E')] if 'C' in H else [])
for x, y in pairs:
    xo, yo, p = mcnemar(x, y)
    L.append(f'| {x} vs {y} | {xo} | {yo} | {p:.2g} |')
L += ['', 'Catatan: satu kali training per varian (seed 0). Selisih beberapa poin bisa karena acak; '
      'perhatikan p McNemar sebelum menyimpulkan.']
open(a.out, 'w', encoding='utf-8').write('\n'.join(L) + '\n')
print('\n'.join(L))
