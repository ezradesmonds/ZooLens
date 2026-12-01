@extends('layouts.app')

@section('title', 'Demo')

@section('content')
{{-- ===== HERO ===== --}}
<section class="mb-8 border-b border-stone-200 pb-8 sm:mb-10">
    <p class="text-xs font-semibold uppercase tracking-widest text-amber-700">Mode Demo</p>
    <h1 class="mt-3 max-w-3xl font-extrabold tracking-tight text-4xl leading-[1.05] text-stone-900 sm:text-5xl">Coba ZooLens tanpa AI</h1>
    <p class="mt-4 max-w-2xl leading-relaxed text-stone-600">Pilih satu satwa di bawah untuk melihat hasil deteksi dan factsheet-nya. Hasilnya adalah contoh yang sudah disiapkan, bukan deteksi AI, dan tidak disimpan ke History maupun koleksi Safari.</p>
</section>

{{-- ===== BANNER DEMO ===== --}}
<div class="mb-6 rounded-xl border border-stone-200 border-l-2 border-l-amber-700 bg-white p-4 text-sm text-stone-700" role="status">
    <p class="text-xs font-bold uppercase tracking-widest text-amber-700"><i class="fa-solid fa-flask mr-1" aria-hidden="true"></i> DEMO</p>
    <p class="mt-1 leading-relaxed text-stone-600">Halaman ini memakai hasil contoh, bukan deteksi AI. Unggah foto sembarang tetap membutuhkan layanan AI yang aktif.</p>
</div>

<div class="grid gap-6 lg:grid-cols-5">
    {{-- ================= KOLOM PILIHAN SATWA ================= --}}
    <section class="lg:col-span-2">
        <div class="rounded-xl border border-stone-200 bg-white p-4 sm:p-5">
            <p class="text-xs font-semibold uppercase tracking-widest text-stone-500">Pilih satwa contoh</p>
            <div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-2">
                @foreach ($samples as $sample)
                    <button type="button" data-sample="{{ $sample['key'] }}"
                            class="flex flex-col items-center gap-2 rounded-xl border border-stone-200 bg-paper p-4 text-center transition hover:border-stone-900 hover:bg-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-forest focus-visible:ring-offset-2 active:scale-95 disabled:cursor-wait disabled:opacity-60">
                        <i data-icon class="fa-solid fa-paw text-3xl text-stone-400" aria-hidden="true"></i>
                        <span class="text-sm font-bold text-stone-900">{{ $sample['name'] }}</span>
                        <span class="text-xs text-stone-500">Hasil contoh</span>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ================= KOLOM HASIL ================= --}}
    <section class="lg:col-span-3">
        {{-- Placeholder awal --}}
        <div id="idleBox" class="grid min-h-[20rem] place-items-center rounded-xl border border-dashed border-stone-300 bg-white p-8 text-center">
            <div>
                <i class="fa-solid fa-paw text-5xl text-stone-300" aria-hidden="true"></i>
                <h2 class="mt-4 font-extrabold tracking-tight text-2xl text-stone-900">Belum ada satwa dipilih</h2>
                <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-stone-500">Klik salah satu kartu satwa untuk menampilkan hasil contoh beserta Interactive Animal Factsheet.</p>
            </div>
        </div>

        {{-- Error state --}}
        <div id="errorBox" class="hidden rounded-xl border border-red-200 bg-red-50 p-6 text-center" role="alert">
            <i class="fa-solid fa-triangle-exclamation text-4xl text-red-500" aria-hidden="true"></i>
            <h2 class="mt-2 text-lg font-bold text-red-800">Gagal memuat demo</h2>
            <p id="errorMsg" class="mx-auto mt-1 max-w-md text-sm text-red-700"></p>
        </div>

        {{-- Result --}}
        <div id="resultSection" class="hidden">
            <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
                <div class="relative bg-stone-900">
                    <canvas id="resultCanvas" class="block h-auto w-full"></canvas>
                </div>

                <div class="space-y-3 border-t border-stone-200 p-4 sm:p-5">
                    <div id="detList" class="flex flex-wrap gap-2"></div>

                    <div class="flex flex-wrap gap-2">
                        <button id="btnOpenFact" type="button" class="rounded-lg bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-dark"><i class="fa-solid fa-book-open mr-1" aria-hidden="true"></i> Lihat Factsheet</button>
                        <button id="btnReset" type="button" class="rounded-lg bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-dark"><i class="fa-solid fa-rotate-left mr-1" aria-hidden="true"></i> Pilih Lagi</button>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

{{-- ================= MODAL FACTSHEET ================= --}}
@include('partials.factsheet')
@endsection

@push('scripts')
<script>
(() => {
    const CONFIG = {
        DEMO_URL: "/scan/demo",
        MAX_W: 1024,
    };
    const CLASS_MAP = { 0: 'elephant', 1: 'giraffe', 2: 'zebra', 3: 'tiger', 4: 'rhinoceros' };

    /* Data factsheet ada di partials/factsheet.blade.php (dipakai bersama Scanner dan History). */
    const { FACTS } = window.ZooFactsheet;

    const $ = (id) => document.getElementById(id);
    const el = {
        idleBox: $('idleBox'), errorBox: $('errorBox'), errorMsg: $('errorMsg'),
        resultSection: $('resultSection'), canvas: $('resultCanvas'),
        detList: $('detList'),
        btnOpenFact: $('btnOpenFact'), btnReset: $('btnReset'),
    };
    const cards = document.querySelectorAll('[data-sample]');

    let busy = false;
    let topDetection = null;
    let resultImage = null;

    const show = (n) => n.classList.remove('hidden');
    const hide = (n) => n.classList.add('hidden');

    /* Warna ikon kartu mengikuti warna satwa di factsheet */
    cards.forEach((btn) => {
        const f = FACTS[btn.dataset.sample];
        const icon = btn.querySelector('[data-icon]');
        if (f && icon) icon.style.color = f.color;
    });

    function showError(msg) {
        el.errorMsg.textContent = msg;
        hide(el.idleBox); hide(el.resultSection); show(el.errorBox);
    }

    /* ---------- Gambar kanvas ---------- */
    function drawPlaceholder(W, H) {
        const ctx = el.canvas.getContext('2d');
        const g = ctx.createLinearGradient(0, 0, W, H);
        g.addColorStop(0, '#1c1917');
        g.addColorStop(1, '#44403c');
        ctx.fillStyle = g;
        ctx.fillRect(0, 0, W, H);

        ctx.save();
        ctx.fillStyle = 'rgba(255,255,255,0.35)';
        ctx.font = '600 ' + Math.max(12, Math.round(W / 48)) + 'px Inter, system-ui, sans-serif';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText('Gambar contoh (bukan foto asli)', W / 2, H - Math.round(H / 14));
        ctx.restore();
    }

    function drawOverlay(dets) {
        const ctx = el.canvas.getContext('2d');
        const W = el.canvas.width, H = el.canvas.height;
        const lw = Math.max(3, W / 200);
        const fs = Math.max(14, Math.round(W / 38));
        ctx.lineJoin = 'round';
        ctx.font = '700 ' + fs + 'px Inter, system-ui, sans-serif';
        ctx.textBaseline = 'middle';

        dets.forEach((d) => {
            const f = FACTS[d.class];
            const x = d.bbox.x * W, y = d.bbox.y * H, w = d.bbox.width * W, h = d.bbox.height * H;

            ctx.strokeStyle = f.color;
            ctx.lineWidth = lw;
            ctx.strokeRect(x, y, w, h);

            const label = f.name + ' · ' + Math.round(d.confidence * 100) + '%';
            const padX = fs * 0.6, boxH = fs * 1.7;
            const boxW = ctx.measureText(label).width + padX * 2;
            let ly = y - boxH;
            if (ly < 0) ly = y;
            const lx = Math.min(Math.max(0, x - lw / 2), W - boxW);

            ctx.fillStyle = f.color;
            ctx.fillRect(lx, ly, boxW, boxH);
            ctx.fillStyle = '#ffffff';
            ctx.fillText(label, lx + padX, ly + boxH / 2 + 1);
        });
    }

    function drawDemoTag() {
        const ctx = el.canvas.getContext('2d');
        const W = el.canvas.width;
        const fs = Math.max(14, Math.round(W / 40));
        ctx.save();
        ctx.font = '800 ' + fs + 'px Inter, system-ui, sans-serif';
        ctx.textAlign = 'left';
        ctx.textBaseline = 'middle';
        const text = 'DEMO';
        const padX = fs * 0.7, boxH = fs * 1.8, m = fs * 0.6;
        const boxW = ctx.measureText(text).width + padX * 2;
        ctx.fillStyle = '#f59e0b';
        ctx.fillRect(m, m, boxW, boxH);
        ctx.fillStyle = '#1c1917';
        ctx.fillText(text, m + padX, m + boxH / 2 + 1);
        ctx.restore();
    }

    /* ---------- Tampilkan hasil ---------- */
    function render(key, data) {
        const d = (data.detections || [])[0];
        if (!d) throw new Error('Hasil contoh kosong.');

        const cls = CLASS_MAP[d.class_id] || key;
        const f = FACTS[cls];
        if (!f) throw new Error('Data factsheet untuk satwa ini tidak ditemukan.');

        const imgW = (data.image && data.image.width) || 1280;
        const imgH = (data.image && data.image.height) || 960;

        let bbox = d.bbox;
        if (Array.isArray(bbox) && bbox.length === 4) {
            const [x1, y1, x2, y2] = bbox;
            bbox = {
                x: Math.max(0, Math.min(1, x1 / imgW)),
                y: Math.max(0, Math.min(1, y1 / imgH)),
                width: Math.max(0, Math.min(1, (x2 - x1) / imgW)),
                height: Math.max(0, Math.min(1, (y2 - y1) / imgH)),
            };
        }

        const scale = Math.min(1, CONFIG.MAX_W / imgW);
        el.canvas.width = Math.round(imgW * scale);
        el.canvas.height = Math.round(imgH * scale);

        drawPlaceholder(el.canvas.width, el.canvas.height);
        drawOverlay([{ class: cls, confidence: d.confidence, bbox: bbox }]);
        drawDemoTag();
        resultImage = el.canvas.toDataURL('image/jpeg', 0.85);

        el.detList.innerHTML = '';
        const chip = document.createElement('span');
        chip.className = 'inline-flex items-center gap-1.5 rounded-full bg-stone-100 px-3 py-1.5 text-sm font-semibold text-stone-700';
        chip.innerHTML = '<i class="fa-solid fa-paw" style="color:' + f.color + '" aria-hidden="true"></i> ' + f.name + ' · ' + Math.round(d.confidence * 100) + '%';
        el.detList.appendChild(chip);

        topDetection = { class: cls, confidence: d.confidence };
        hide(el.idleBox); hide(el.errorBox); show(el.resultSection);
        openFactsheet();
    }

    async function runSample(key) {
        if (busy) return;
        busy = true;
        cards.forEach((c) => c.disabled = true);
        hide(el.errorBox);

        try {
            const res = await fetch(CONFIG.DEMO_URL, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({ sample: key }),
            });

            let data = null;
            try { data = await res.json(); } catch (_) {}

            if (!res.ok || !data || data.status === 'error') {
                throw new Error((data && data.message) || 'Server mengembalikan status ' + res.status + '.');
            }
            render(key, data);
        } catch (err) {
            showError((err && err.message) || 'Terjadi kesalahan saat memuat demo.');
        } finally {
            busy = false;
            cards.forEach((c) => c.disabled = false);
        }
    }

    function openFactsheet() {
        if (!topDetection) return;
        window.ZooFactsheet.open({ class: topDetection.class, confidence: topDetection.confidence, image: resultImage });
    }

    function resetAll() {
        window.ZooFactsheet.close();
        topDetection = null; resultImage = null;
        hide(el.resultSection); hide(el.errorBox); show(el.idleBox);
    }

    cards.forEach((btn) => btn.addEventListener('click', () => runSample(btn.dataset.sample)));
    el.btnOpenFact.addEventListener('click', openFactsheet);
    el.btnReset.addEventListener('click', resetAll);
})();
</script>
@endpush