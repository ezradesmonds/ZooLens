"""Bangun dataset varian untuk uji ablation: mana yang lebih berpengaruh, data lebih banyak atau data negatif
(kelas non_class + foto tanpa hewan)?  Permintaan Bu Liliana via Ezra, 4 Des 2026.

Varian (semua test = test v1, 259 gambar, identik dengan test v2; uji utama tetap uji 500 foto):
  A_v1           v1 apa adanya (5 kelas)                 -> tidak dibangun, pakai ZooLens_final langsung
  B_v1_neg       v1 + data negatif (non_class + tanpa hewan), proporsi sama dengan v3   (6 kelas)
  C_v1plus_neg   v1 + tambahan sedikit supaya tiap satwa ~600 gambar train + data negatif (6 kelas)
  D_v3_noneg     v3 tanpa data negatif: foto hanya-hewan-lain dan foto kosong dibuang,
                 kotak non_class di foto satwa target dihapus                              (5 kelas)
  E_v3_neg       v3 apa adanya = data cand5                -> tidak dibangun, pakai ZooLens_final_v3 langsung

Semua gambar diambil dari split yang sama di v1/v3 (train dari train, val dari val), jadi aturan anti-bocor
split v3 tetap berlaku. Dataset lama hanya dibaca: file disalin, label ditulis baru, dan MD5 semua file dataset
lama dicek sebelum dan sesudah.

  python ml/scripts/build_ablation.py --out D:/Project/DataSetZoo/ablation
"""
import argparse, collections, csv, hashlib, random, shutil, sys
from pathlib import Path

ap = argparse.ArgumentParser()
ap.add_argument('--v1', default='D:/Project/DataSetZoo/ZooLens_final')
ap.add_argument('--v3', default='D:/Project/DataSetZoo/ZooLens_final_v3')
ap.add_argument('--uji500', default='D:/Project/DataSetZoo/uji500')
ap.add_argument('--out', default='D:/Project/DataSetZoo/ablation')
ap.add_argument('--target-c', type=int, default=600, help='gambar train per satwa untuk varian C')
ap.add_argument('--seed', type=int, default=0)
a = ap.parse_args()
V1, V3, OUT = Path(a.v1), Path(a.v3), Path(a.out)
NAMES5 = ['elephant', 'giraffe', 'zebra', 'tiger', 'rhinoceros']
NC = 5


def md5_tree(*roots):
    h = {}
    for r in roots:
        for f in sorted(Path(r).rglob('*')):
            if f.is_file():
                h[str(f)] = hashlib.md5(f.read_bytes()).hexdigest()
    return h


def read_labels(root, split, stem):
    p = Path(root) / 'labels' / split / f'{stem}.txt'
    return [l.strip() for l in open(p, encoding='utf-8') if l.strip()] if p.exists() else []


def kind(lines):
    cl = {int(l.split()[0]) for l in lines}
    if not cl: return 'kosong'
    if cl == {NC}: return 'hanya_nc'
    return 'target+nc' if NC in cl else 'target'


def targets(lines): return {int(l.split()[0]) for l in lines} - {NC}


def index(root, split):
    """{nama file gambar: baris label} untuk satu split."""
    return {f.name: read_labels(root, split, f.stem) for f in sorted((Path(root) / 'images' / split).iterdir())}


if OUT.exists() and any(OUT.iterdir()):
    sys.exit(f'{OUT} sudah berisi; hapus/ganti nama dulu supaya tidak tercampur.')
OUT.mkdir(parents=True, exist_ok=True)
print('MD5 dataset lama (sebelum)...')
before = md5_tree(V1, V3)

uji = {f.name for f in Path(a.uji500).rglob('*.jpg')}
man = {r['file']: r for r in csv.DictReader(open(V3 / 'split_manifest_v3.csv', encoding='utf-8'))}
v1 = {s: index(V1, s) for s in ['train', 'val', 'test']}
v3 = {s: index(V3, s) for s in ['train', 'val']}
v1_names = {n for s in v1 for n in v1[s]}
# rasio data negatif v3 per split: berapa foto hanya_nc / kosong per foto satwa target
ratio = {}
for s in ['train', 'val']:
    k = collections.Counter(kind(l) for l in v3[s].values())
    tgt = k['target'] + k['target+nc']
    ratio[s] = (k['hanya_nc'] / tgt, k['kosong'] / tgt)


def write_variant(name, nc, splits, notes):
    """splits: {split: [(root, split_asal, file, label_lines, asal)]}"""
    d = OUT / name
    rows = []
    for s, items in splits.items():
        (d / 'images' / s).mkdir(parents=True); (d / 'labels' / s).mkdir(parents=True)
        for root, s0, fn, lines, asal in items:
            assert fn not in uji, f'{fn} ada di uji 500'
            if nc == 5: assert all(int(l.split()[0]) < 5 for l in lines)
            shutil.copy2(Path(root) / 'images' / s0 / fn, d / 'images' / s / fn)
            (d / 'labels' / s / (Path(fn).stem + '.txt')).write_text(''.join(l + '\n' for l in lines), encoding='utf-8')
            rows.append(dict(split=s, file=fn, asal=asal, jenis=kind(lines),
                             **{c: int(i in {int(l.split()[0]) for l in lines}) for i, c in enumerate(NAMES5 + ['non_class'])}))
    names = NAMES5 + (['non_class'] if nc == 6 else [])
    (d / 'data.yaml').write_text(f'# Varian ablation {name}. {notes}\npath: .\ntrain: images/train\nval: images/val\n'
                                 f'test: images/test\nnc: {nc}\nnames: {names}\n', encoding='utf-8')
    with open(d / 'manifest.csv', 'w', newline='', encoding='utf-8') as f:
        w = csv.DictWriter(f, fieldnames=list(rows[0])); w.writeheader(); w.writerows(rows)
    # ringkasan
    L = [f'{name}: {notes}', '', f"{'split':6}{'gambar':>8}" + ''.join(f'{c:>11}' for c in names) + f"{'tanpa hewan':>13}"]
    for s in splits:
        rs = [r for r in rows if r['split'] == s]
        L.append(f'{s:6}{len(rs):>8}' + ''.join(f'{sum(r[c] for r in rs):>11}' for c in names)
                 + f"{sum(r['jenis'] == 'kosong' for r in rs):>13}")
    tr = [r for r in rows if r['split'] == 'train']
    cnt = [sum(r[c] for r in tr) for c in NAMES5]
    L += ['', f'Rasio train satwa terbesar : terkecil = {max(cnt) / min(cnt):.2f} : 1',
          f"Asal gambar train: {dict(collections.Counter(r['asal'] for r in tr))}"]
    (d / 'ringkasan.txt').write_text('\n'.join(L) + '\n', encoding='utf-8')
    print('\n'.join(L), '\n')


def negatives(s, n_target, rng):
    """Ambil foto hanya_nc dan kosong dari split v3 yang sama, sebanding dengan jumlah foto satwa target."""
    r_nc, r_bg = ratio[s]
    pool_nc = sorted(f for f, l in v3[s].items() if kind(l) == 'hanya_nc')
    pool_bg = sorted(f for f, l in v3[s].items() if kind(l) == 'kosong')
    pick = rng.sample(pool_nc, round(n_target * r_nc)) + rng.sample(pool_bg, round(n_target * r_bg))
    return [(V3, s, f, v3[s][f], 'v3_negatif') for f in pick]


test_v1 = [(V1, 'test', f, l, 'v1') for f, l in v1['test'].items()]

# B: v1 + negatif
rng = random.Random(a.seed)
spl = {s: [(V1, s, f, l, 'v1') for f, l in v1[s].items()] for s in ['train', 'val']}
for s in ['train', 'val']: spl[s] += negatives(s, len(spl[s]), rng)
spl['test'] = test_v1
write_variant('B_v1_neg', 6, spl, 'v1 + data negatif (non_class + tanpa hewan) dengan proporsi sama seperti v3.')

# C: v1 + tambahan sampai ~target per satwa + negatif
rng = random.Random(a.seed)
spl = {}
for s in ['train', 'val']:
    goal = a.target_c if s == 'train' else round(a.target_c * len(v1['val']) / len(v1['train']))
    items = [(V1, s, f, l, 'v1') for f, l in v1[s].items()]
    cnt = collections.Counter(c for _, _, _, l, _ in items for c in targets(l))
    pool = [f for f, l in v3[s].items() if f not in v1_names and kind(l) in ('target', 'target+nc')]
    rng.shuffle(pool); chosen = set()
    for c in sorted(range(5), key=lambda c: cnt[c]):  # kelas paling kurang dulu
        for f in pool:
            if cnt[c] >= goal: break
            t = targets(v3[s][f])
            if c in t and f not in chosen:
                items.append((V3, s, f, v3[s][f], 'tambahan_' + man[f]['source'])); cnt.update(t); chosen.add(f)
    spl[s] = items + negatives(s, len(items), rng)
spl['test'] = test_v1
write_variant('C_v1plus_neg', 6, spl, f'v1 + tambahan seimbang (~{a.target_c} gambar train per satwa) + data negatif.')

# D: v3 tanpa data negatif
spl = {}
for s in ['train', 'val']:
    spl[s] = [(V3, s, f, [x for x in l if int(x.split()[0]) != NC], man[f]['asal'])
              for f, l in v3[s].items() if kind(l) in ('target', 'target+nc')]
spl['test'] = test_v1
write_variant('D_v3_noneg', 5, spl, 'v3 tanpa data negatif: foto hanya-hewan-lain dan foto kosong dibuang, kotak non_class dihapus.')

print('MD5 dataset lama (sesudah)...')
after = md5_tree(V1, V3)
assert before == after, 'DATASET LAMA BERUBAH!'
(OUT / 'md5_dataset_lama.txt').write_text(f'{len(before)} file di {V1} dan {V3}: MD5 sama sebelum dan sesudah build.\n',
                                          encoding='utf-8')
print(f'OK: {len(before)} file dataset lama tidak berubah.')
