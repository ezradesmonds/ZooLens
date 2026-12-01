"""Bandingkan dua model pada uji 500 foto (foto yang sama, berpasangan).

Masukan: hasil_uji500.csv dari analyze_uji500.py untuk tiap model. Keluaran: tabel markdown ringkasan,
per kelas, per jenis negatif, uji McNemar (eksak) untuk benar/salah per foto, dan analisis sensitivitas
tanpa foto di --exclude (mis. foto uji yang ternyata kembar dengan data training).

Contoh:
  python ml/scripts/uji500/compare_models.py --a cand1=ml/uji500/hasil_uji500.csv \
      --b cand5=ml/uji500/cand5/conf0.5/hasil_uji500.csv --pred-b ml/uji500/cand5/prediksi_cand5_conf0.5.csv \
      --exclude P_zebra_014.jpg ... --out ml/uji500/cand5/perbandingan_cand1_cand5.md
"""
import argparse, collections, csv
from scipy.stats import binomtest

CLASSES = ['elephant', 'giraffe', 'zebra', 'tiger', 'rhinoceros']
NEG = ['vegetasi rimbun', 'vegetasi lain', 'hewan lain', 'objek/bangunan/orang']

ap = argparse.ArgumentParser()
ap.add_argument('--a', required=True); ap.add_argument('--b', required=True)
ap.add_argument('--pred-b', help='prediksi model B (untuk menghitung deteksi teratas non_class)')
ap.add_argument('--exclude', nargs='*', default=[]); ap.add_argument('--out', required=True)
a = ap.parse_args()
(na, fa), (nb, fb) = a.a.split('=', 1), a.b.split('=', 1)
A = {r['file']: r for r in csv.DictReader(open(fa, encoding='utf-8'))}
B = {r['file']: r for r in csv.DictReader(open(fb, encoding='utf-8'))}
assert A.keys() == B.keys(), 'foto yang dihitung berbeda'


def pct(x, y): return f'{100 * x / y:.1f}%' if y else '-'


def metrics(rs):
    n = collections.Counter(r['status'] for r in rs)
    tp, fn, fp, tn = n['TP'], n['FN'], n['FP'], n['TN']
    return dict(tp=tp, fn=fn, fp=fp, tn=tn, prec=pct(tp, tp + fp), rec=pct(tp, tp + fn), acc=pct(tp + tn, len(rs)),
                fpr=pct(fp, fp + tn), n=len(rs))


def ok(r): return r['status'] in ('TP', 'TN')


def mcnemar(files):
    b_only = sum(ok(B[f]) and not ok(A[f]) for f in files); a_only = sum(ok(A[f]) and not ok(B[f]) for f in files)
    p = binomtest(b_only, b_only + a_only, 0.5).pvalue if b_only + a_only else 1.0
    return a_only, b_only, p


L = [f'# Perbandingan {na} vs {nb} pada uji 500 foto', '',
     'Foto, kondisi visual (`kondisi_final.csv`), aturan TP/FN/FP/TN, dan confidence >= 0,5 sama untuk kedua model.',
     f'Untuk {nb} (6 kelas), deteksi `non_class` dihitung "bukan satwa target" (adendum protokol 1 Des 2026).', '']
for title, files in [('Semua foto yang dihitung', sorted(A)),
                     (f'Tanpa {len(a.exclude)} foto uji yang kembar dengan data training (sensitivitas)',
                      sorted(f for f in A if f not in a.exclude))]:
    if not files or (title.startswith('Tanpa') and not a.exclude): continue
    ma, mb = metrics([A[f] for f in files]), metrics([B[f] for f in files])
    ao, bo, p = mcnemar(files)
    L += [f'## {title} ({len(files)} foto)', '', f'| Ukuran | {na} | {nb} |', '|---|---|---|',
          f"| TP / FN / FP / TN | {ma['tp']} / {ma['fn']} / {ma['fp']} / {ma['tn']} | {mb['tp']} / {mb['fn']} / {mb['fp']} / {mb['tn']} |"]
    for k, lab in [('prec', 'Precision'), ('rec', 'Recall'), ('acc', 'Accuracy'), ('fpr', 'False positive rate')]:
        L.append(f'| {lab} | {ma[k]} | {mb[k]} |')
    L += ['', f'Uji McNemar (eksak, per foto): {nb} benar tetapi {na} salah = {bo} foto; {na} benar tetapi {nb} salah = {ao} foto; '
          f'p = {p:.2g}.', '']

files = sorted(A)
L += ['## Recall per kelas (foto positif)', '', f'| Kelas | Foto | {na} | {nb} |', '|---|---|---|---|']
for c in CLASSES:
    fs = [f for f in files if A[f]['kelompok'] == 'Positif' and A[f]['kelas'] == c]
    ta, tb = sum(A[f]['status'] == 'TP' for f in fs), sum(B[f]['status'] == 'TP' for f in fs)
    L.append(f'| {c} | {len(fs)} | {pct(ta, len(fs))} ({ta}) | {pct(tb, len(fs))} ({tb}) |')
L += ['', '## Tingkat FP per jenis foto negatif', '', f'| Jenis | Foto | {na} | {nb} |', '|---|---|---|---|']
for t in NEG:
    fs = [f for f in files if A[f]['kelompok'] == 'Negatif' and A[f]['jenis_negatif'] == t]
    xa, xb = sum(A[f]['status'] == 'FP' for f in fs), sum(B[f]['status'] == 'FP' for f in fs)
    L.append(f'| {t} | {len(fs)} | {pct(xa, len(fs))} ({xa}) | {pct(xb, len(fs))} ({xb}) |')

L += ['', '## Per sumber foto', '', 'Sebagian besar data tambahan v3 juga dari Open Images, jadi foto uji dari sumber lain lebih menguji kemampuan umum.', '',
      f'| Sumber | Kelompok | Foto | Ukuran | {na} | {nb} |', '|---|---|---|---|---|---|']
src = lambda f: A[f]['sumber_lisensi'].split(';')[0].split(' (')[0]
for s_ in sorted({src(f) for f in files}):
    for g, key, lab in [('Positif', 'TP', 'Recall'), ('Negatif', 'FP', 'Tingkat FP')]:
        fs = [f for f in files if src(f) == s_ and A[f]['kelompok'] == g]
        if not fs: continue
        xa, xb = sum(A[f]['status'] == key for f in fs), sum(B[f]['status'] == key for f in fs)
        L.append(f'| {s_} | {g} | {len(fs)} | {lab} | {pct(xa, len(fs))} ({xa}) | {pct(xb, len(fs))} ({xb}) |')

if a.pred_b:
    P = {r['file']: r for r in csv.DictReader(open(a.pred_b, encoding='utf-8'))}
    top_nc = [f for f in files if P[f].get('kelas_teratas') == 'non_class']
    neg_nc = [f for f in top_nc if A[f]['kelompok'] == 'Negatif']
    pos_nc = [f for f in top_nc if A[f]['kelompok'] == 'Positif']
    hl = [f for f in files if A[f]['jenis_negatif'] == 'hewan lain']
    hl_nc = sum('non_class' in P[f]['semua_deteksi'] for f in hl)
    L += ['', f'## Kelas `non_class` pada {nb}', '',
          f'- Foto "hewan lain" (negatif) yang mendapat deteksi `non_class`: {hl_nc} dari {len(hl)}.',
          f'- Foto yang deteksi teratasnya `non_class`: {len(top_nc)} ({len(neg_nc)} negatif, {len(pos_nc)} positif). '
          + (f'Bila aplikasi menampilkan deteksi teratas apa adanya, {len(pos_nc)} foto positif ini tampil "tidak dikenali" '
             f"walaupun satwa targetnya juga terdeteksi: {', '.join(pos_nc)}." if pos_nc else
             'Jadi aturan "abaikan non_class" dan "tampilkan deteksi teratas" memberi hasil yang sama pada subset ini.')]
open(a.out, 'w', encoding='utf-8').write('\n'.join(L) + '\n')
print('\n'.join(L))
