"""Jalankan model pada subset uji 500 dan simpan prediksi per foto.

Aturan sama dengan sheet Panduan dan batch_test_200.py: deteksi dihitung bila confidence >= --conf,
dan kelas prediksi sebuah foto adalah deteksi dengan confidence tertinggi.
Untuk model 6 kelas: deteksi kelas di --ignore (default non_class) tidak dipakai sebagai kelas prediksi
(adendum protokol 1 Des 2026), tetapi tetap dicatat di kolom semua_deteksi dan kelas_teratas.

Contoh:
  python ml/scripts/uji500/run_uji500.py --model ai-service/models/best.pt \
      --root D:/Project/DataSetZoo/uji500 --manifest ml/uji500/manifest_uji500.csv --out ml/uji500/prediksi_uji500.csv
"""
import argparse, csv, hashlib
from pathlib import Path
from ultralytics import YOLO

ap = argparse.ArgumentParser()
ap.add_argument('--model', required=True); ap.add_argument('--root', required=True)
ap.add_argument('--manifest', required=True); ap.add_argument('--out', required=True)
ap.add_argument('--conf', type=float, default=0.5)
ap.add_argument('--ignore', nargs='*', default=['non_class'])
a = ap.parse_args()

model = YOLO(a.model)
rows = list(csv.DictReader(open(a.manifest, encoding='utf-8')))
with open(a.out, 'w', newline='', encoding='utf-8') as f:
    w = csv.writer(f)
    w.writerow(['no', 'file', 'kelas_prediksi', 'confidence', 'jumlah_deteksi', 'semua_deteksi', 'kelas_teratas'])
    for r in rows:
        p = Path(a.root) / r['folder'] / r['file']
        assert hashlib.md5(p.read_bytes()).hexdigest() == r['md5'], f'file berubah sejak dibekukan: {p}'
        res = model.predict(source=str(p), conf=a.conf, verbose=False)[0]
        dets = sorted(((float(b.conf[0]), res.names[int(b.cls[0])].lower()) for b in res.boxes), reverse=True)
        target = [d for d in dets if d[1] not in a.ignore]
        top = target[0] if target else (0.0, '')
        w.writerow([r['no'], r['file'], top[1], f'{top[0]:.4f}' if target else '', len(target),
                    '; '.join(f'{n} {c:.2f}' for c, n in dets), dets[0][1] if dets else ''])
print('selesai:', len(rows), 'foto')
