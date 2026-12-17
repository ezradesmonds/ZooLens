@extends('layouts.app')

@section('title', 'Scanner')

{{-- Override gaya yang di-set oleh JS (tab aktif & dropzone saat drag) agar selaras dengan palet baru, tanpa menyentuh blok JavaScript. --}}
@push('styles')
<style>
    #tabCamera[aria-selected="true"], #tabUpload[aria-selected="true"] { background-color: #14532D; color: #ffffff; box-shadow: none; }
    #dropzone.border-emerald-500 { border-color: #14532D; }
    #dropzone.bg-emerald-50 { background-color: #f5f5f4; }
</style>
@endpush

@section('content')
{{-- ===== HERO ===== --}}
<section class="mb-8 border-b border-stone-200 pb-8 sm:mb-10">
    <p class="text-xs font-semibold uppercase tracking-widest text-stone-500">Smart Animal Scanner</p>
    <h1 class="mt-3 max-w-3xl font-extrabold tracking-tight text-4xl leading-[1.05] text-stone-900 sm:text-5xl">Kenali satwa dari satu foto</h1>
    <p class="mt-4 max-w-2xl leading-relaxed text-stone-600">Jadikan kunjunganmu ke kebun binatang lebih seru. Cukup foto satwa yang kamu temui untuk melihat profil lengkap, status konservasi, dan menambah koleksi lencana Safarimu.</p>
</section>

<div class="grid gap-6 lg:grid-cols-5">
    {{-- ================= KOLOM INPUT ================= --}}
    <section class="lg:col-span-2">
        <div class="rounded-xl border border-stone-200 bg-white p-4 sm:p-5">
            {{-- Tabs --}}
            <div class="grid grid-cols-2 gap-1 rounded-lg bg-stone-100 p-1" role="tablist">
                <button id="tabCamera" type="button" role="tab" class="rounded-md px-3 py-2.5 text-sm font-semibold transition"><i class="fa-solid fa-camera mr-1" aria-hidden="true"></i> Ambil Foto</button>
                <button id="tabUpload" type="button" role="tab" class="rounded-md px-3 py-2.5 text-sm font-semibold transition"><i class="fa-solid fa-image mr-1" aria-hidden="true"></i> Unggah Galeri</button>
            </div>

            {{-- Panel Kamera --}}
            <div id="panelCamera" class="mt-4">
                <div class="relative aspect-[4/3] overflow-hidden rounded-lg bg-stone-900">
                    <video id="video" class="hidden h-full w-full object-cover" playsinline muted autoplay></video>

                    {{-- Tekan untuk membuka kamera --}}
                    <button id="camPlaceholder" type="button" aria-label="Tekan untuk buka kamera"
                            class="absolute inset-0 grid w-full place-items-center p-6 text-center text-stone-300 transition hover:bg-stone-800 hover:text-white focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-white/70">
                        <span>
                            <i class="fa-solid fa-camera text-4xl" aria-hidden="true"></i>
                            <span class="mt-3 block text-sm font-semibold">Tekan untuk buka kamera</span>
                        </span>
                    </button>

                    {{-- Efek kilat saat jepret --}}
                    <div id="camFlash" class="pointer-events-none absolute inset-0 bg-white opacity-0 transition-opacity duration-150"></div>

                    {{-- Tutup kamera (X, kanan atas) --}}
                    <button id="btnStopCam" type="button" aria-label="Tutup kamera"
                            class="absolute right-3 top-3 hidden h-9 w-9 place-items-center rounded-full bg-black/60 text-white transition hover:bg-black/80 active:scale-90">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>

                    {{-- Tombol jepret --}}
                    <button id="btnCapture" type="button" aria-label="Ambil foto"
                            class="group absolute bottom-4 left-1/2 hidden h-[76px] w-[76px] -translate-x-1/2 place-items-center rounded-full border-4 border-white transition duration-100 active:scale-90">
                        <span class="h-[50px] w-[50px] rounded-full bg-white transition-all duration-100 group-active:h-[42px] group-active:w-[42px] group-active:bg-stone-200"></span>
                    </button>

                    {{-- Balik kamera depan/belakang (di kanan tombol jepret) --}}
                    <button id="btnFlip" type="button" aria-label="Balik kamera" title="Balik kamera"
                            class="absolute bottom-8 left-1/2 ml-[56px] hidden h-11 w-11 place-items-center rounded-full bg-black/60 text-white transition hover:bg-black/80 active:scale-90">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 0 1 15-6.7L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-15 6.7L3 16"/><path d="M3 21v-5h5"/></svg>
                    </button>
                </div>
            </div>

            {{-- Panel Upload --}}
            <div id="panelUpload" class="mt-4 hidden">
                <label id="dropzone" for="fileInput"
                       class="flex aspect-[4/3] cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-stone-300 bg-paper p-6 text-center transition hover:border-stone-900 hover:bg-white">
                    <i class="fa-solid fa-image text-4xl text-stone-400" aria-hidden="true"></i>
                    <span class="mt-3 text-sm font-semibold text-stone-800">Klik untuk memilih gambar</span>
                    <span class="mt-1 text-xs text-stone-500">atau seret &amp; lepas di sini · JPG, PNG, WEBP · maks. 8 MB</span>
                </label>
                <input id="fileInput" type="file" accept="image/*" class="sr-only">
            </div>

            {{-- Simulasi (khusus pengembangan) --}}
            <div class="mt-5 hidden rounded-lg border border-dashed border-amber-700/40 bg-stone-50 p-3">
                <label for="simMode" class="text-xs font-bold uppercase tracking-widest text-amber-700">Mode simulasi (data dummy)</label>
                <select id="simMode" class="mt-1 w-full rounded-md border border-stone-300 bg-white px-3 py-2 text-sm">
                    <option value="random">Deteksi acak (berhasil)</option>
                    <option value="elephant">Paksa: Gajah</option>
                    <option value="giraffe">Paksa: Jerapah</option>
                    <option value="zebra">Paksa: Zebra</option>
                    <option value="tiger">Paksa: Harimau</option>
                    <option value="rhinoceros">Paksa: Badak</option>
                    <option value="low">Confidence rendah (di bawah threshold)</option>
                    <option value="none">Tidak ada satwa</option>
                </select>
                <p class="mt-1 text-xs text-amber-700">Hapus blok ini &amp; set <code>USE_REAL_API = true</code> saat API FastAPI siap.</p>
            </div>
        </div>

        {{-- Tips --}}
        <div class="mt-4 rounded-xl border border-stone-200 border-l-2 border-l-amber-700 bg-white p-4 text-sm text-stone-700">
            <p class="text-xs font-semibold uppercase tracking-widest text-stone-500"><i class="fa-solid fa-lightbulb mr-1 text-amber-700" aria-hidden="true"></i> Tips foto yang baik</p>
            <ul class="mt-2 list-disc space-y-1 pl-5 leading-relaxed text-stone-600">
                <li>Pastikan satwa terlihat jelas dan tidak terlalu tertutup.</li>
                <li>Gunakan pencahayaan yang cukup, hindari gambar buram.</li>
                <li>Satu gambar per pemindaian.</li>
            </ul>
        </div>
    </section>

    {{-- ================= KOLOM HASIL ================= --}}
    <section class="lg:col-span-3">
        {{-- Placeholder awal --}}
        <div id="idleBox" class="grid min-h-[20rem] place-items-center rounded-xl border border-dashed border-stone-300 bg-white p-8 text-center">
            <div>
                <i class="fa-solid fa-paw text-5xl text-stone-300" aria-hidden="true"></i>
                <h2 class="mt-4 font-extrabold tracking-tight text-2xl text-stone-900">Belum ada foto</h2>
                <p class="mx-auto mt-2 max-w-sm text-sm leading-relaxed text-stone-500">Hasil deteksi beserta Interactive Animal Factsheet akan muncul di sini setelah kamu mengambil atau mengunggah foto.</p>
            </div>
        </div>

        {{-- Error state --}}
        <div id="errorBox" class="hidden rounded-xl border border-red-200 bg-red-50 p-6 text-center" role="alert">
            <i class="fa-solid fa-triangle-exclamation text-4xl text-red-500" aria-hidden="true"></i>
            <h2 id="errorTitle" class="mt-2 text-lg font-bold text-red-800">Terjadi kendala</h2>
            <p id="errorMsg" class="mx-auto mt-1 max-w-md text-sm text-red-700"></p>
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                <button id="errRetry" type="button" class="rounded-lg bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-dark">Coba lagi</button>
                <button id="errUpload" type="button" class="rounded-lg bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-dark">Gunakan Unggah Galeri</button>
            </div>
        </div>

        {{-- Result --}}
        <div id="resultSection" class="hidden">
            <div class="overflow-hidden rounded-xl border border-stone-200 bg-white">
                <div class="relative bg-stone-900">
                    <canvas id="resultCanvas" class="block h-auto w-full"></canvas>
                    <div id="loadingOverlay" class="absolute inset-0 hidden place-items-center bg-stone-900/70">
                        <div class="text-center text-white">
                            <svg class="mx-auto h-10 w-10 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" class="opacity-25"/><path d="M4 12a8 8 0 018-8" stroke="currentColor" stroke-width="4" stroke-linecap="round"/></svg>
                            <p class="mt-3 text-sm font-semibold">Menganalisis gambar…</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-3 border-t border-stone-200 p-4 sm:p-5">
                    <div id="detList" class="flex flex-wrap gap-2"></div>

                    {{-- Empty (tidak terdeteksi) --}}
                    <div id="emptyBox" class="hidden rounded-lg border border-stone-200 border-l-2 border-l-amber-700 bg-stone-50 p-4">
                        <p class="font-bold text-stone-900"><i class="fa-solid fa-magnifying-glass mr-1 text-amber-700" aria-hidden="true"></i> Satwa belum terdeteksi</p>
                        <p id="emptyMsg" class="mt-1 text-sm leading-relaxed text-stone-600">Tidak ada satwa dengan tingkat keyakinan yang cukup. Coba foto lebih dekat, pastikan satwa terlihat jelas, atau gunakan pencahayaan yang lebih baik.</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button id="btnOpenFact" type="button" class="hidden rounded-lg bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-dark"><i class="fa-solid fa-book-open mr-1" aria-hidden="true"></i> Lihat Factsheet</button>
                        <button id="btnReset" type="button" class="rounded-lg bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-dark"><i class="fa-solid fa-rotate-left mr-1" aria-hidden="true"></i> Ulangi Foto</button>
                    </div>
                </div>
            </div>

            <a href="{{ url('/history') }}" class="mt-4 flex items-center justify-center gap-2 rounded-lg bg-forest px-4 py-3 text-sm font-semibold text-white transition hover:bg-forest-dark">
                <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Buka Riwayat Deteksi
            </a>
        </div>
    </section>
</div>

{{-- ================= POPUP: BUKAN SATWA ZOOLENS ================= --}}
<div id="unknownModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="unknownTitle">
    <div id="unknownBackdrop" class="absolute inset-0 bg-stone-900/60 backdrop-blur-sm"></div>
    <div class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl">
        <div class="relative bg-stone-900">
            <img id="unknownImg" alt="Foto yang dipindai" class="block max-h-64 w-full object-contain">
        </div>
        <div class="p-5 text-center">
            <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-amber-100 text-amber-600">
                <i class="fa-solid fa-circle-question text-2xl" aria-hidden="true"></i>
            </div>
            <h2 id="unknownTitle" class="mt-3 text-xl font-extrabold text-stone-900">Bukan satwa ZooLens</h2>
            <p class="mt-1 text-sm text-stone-600">Satwa pada foto ini tidak termasuk kelas satwa yang dikenali ZooLens (<span class="font-semibold">Unknown class</span>), jadi tidak ada hasil deteksi.</p>
            <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-stone-500">Satwa yang dikenali</p>
            <p id="unknownList" class="mt-1 text-sm font-semibold text-emerald-700"></p>
            <div class="mt-5 flex flex-wrap justify-center gap-2">
                <button id="unknownRetry" type="button" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-emerald-700"><i class="fa-solid fa-rotate-left mr-1" aria-hidden="true"></i> Ulangi Foto</button>
                <button id="unknownClose" type="button" class="rounded-xl border border-stone-300 px-4 py-2.5 text-sm font-semibold text-stone-700 hover:bg-stone-100">Tutup</button>
            </div>
        </div>
    </div>
</div>

{{-- ================= MODAL FACTSHEET ================= --}}
@include('partials.factsheet')
@endsection

@push('scripts')
<script>
(() => {
    /* =====================================================================
     * KONFIGURASI
     * ===================================================================== */
    const CONFIG = {
        USE_REAL_API: true,                  // true => kirim gambar ke POST /scan
        SCAN_URL: "/scan",
        THRESHOLD: 0.5,                      // confidence minimum
        MAX_W: 1024,                         // lebar maksimum canvas hasil
        MAX_FILE_MB: 8,
    };

    /* Data factsheet ada di partials/factsheet.blade.php (dipakai bersama halaman History). */
    const { FACTS } = window.ZooFactsheet;

    /* =====================================================================
     * ELEMEN
     * ===================================================================== */
    const $ = (id) => document.getElementById(id);
    const el = {
        tabCamera: $('tabCamera'), tabUpload: $('tabUpload'),
        panelCamera: $('panelCamera'), panelUpload: $('panelUpload'),
        video: $('video'), camPlaceholder: $('camPlaceholder'),
        camFlash: $('camFlash'), btnCapture: $('btnCapture'), btnStopCam: $('btnStopCam'), btnFlip: $('btnFlip'),
        dropzone: $('dropzone'), fileInput: $('fileInput'), simMode: $('simMode'),
        idleBox: $('idleBox'), errorBox: $('errorBox'), errorTitle: $('errorTitle'), errorMsg: $('errorMsg'),
        errRetry: $('errRetry'), errUpload: $('errUpload'),
        resultSection: $('resultSection'), canvas: $('resultCanvas'), loading: $('loadingOverlay'),
        detList: $('detList'), emptyBox: $('emptyBox'), emptyMsg: $('emptyMsg'),
        btnOpenFact: $('btnOpenFact'), btnReset: $('btnReset'),
        unknownModal: $('unknownModal'), unknownBackdrop: $('unknownBackdrop'),
        unknownImg: $('unknownImg'), unknownList: $('unknownList'),
        unknownRetry: $('unknownRetry'), unknownClose: $('unknownClose'),
    };

    let stream = null;
    let facing = 'environment';          // 'environment' = belakang, 'user' = depan
    let flipping = false;
    let currentImg = null;
    let currentBlob = null;
    let currentUrl = null;
    let activeTab = 'camera';
    let topDetection = null;
    let resultImage = null;
    let detecting = false;
    let lastErrorAction = null;
    let lastGroups = [];

    /* =====================================================================
     * UTIL TAMPILAN
     * ===================================================================== */
    const show = (n) => n.classList.remove('hidden');
    const hide = (n) => n.classList.add('hidden');

    function setTab(tab) {
        activeTab = tab;
        const on = 'bg-white text-emerald-700 shadow-sm';
        const off = 'text-stone-600 hover:text-stone-900';
        el.tabCamera.className = 'rounded-lg px-3 py-2.5 text-sm font-semibold transition ' + (tab === 'camera' ? on : off);
        el.tabUpload.className = 'rounded-lg px-3 py-2.5 text-sm font-semibold transition ' + (tab === 'upload' ? on : off);
        el.tabCamera.setAttribute('aria-selected', tab === 'camera');
        el.tabUpload.setAttribute('aria-selected', tab === 'upload');
        el.panelCamera.classList.toggle('hidden', tab !== 'camera');
        el.panelUpload.classList.toggle('hidden', tab !== 'upload');
        if (tab !== 'camera') stopCamera();
    }

    function showError(title, msg, retry) {
        el.errorTitle.textContent = title;
        el.errorMsg.textContent = msg;
        lastErrorAction = retry || null;
        el.errRetry.classList.toggle('hidden', !retry);
        hide(el.idleBox); hide(el.resultSection); show(el.errorBox);
    }
    function clearError() { hide(el.errorBox); }

    /* =====================================================================
     * KAMERA
     * ===================================================================== */
    async function startCamera() {
        if (stream) return;
        clearError();
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            return showError('Kamera tidak tersedia',
                'Browser tidak mendukung akses kamera, atau halaman tidak dibuka lewat HTTPS / localhost. Silakan gunakan Unggah Galeri.');
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: facing }, width: { ideal: 1280 }, height: { ideal: 720 } },
                audio: false,
            });
            el.video.srcObject = stream;
            await el.video.play();
            show(el.video); hide(el.camPlaceholder);
            show(el.btnCapture); show(el.btnStopCam);
            updateFlipButton();
        } catch (err) {
            stopCamera();
            const name = err && err.name;
            if (name === 'NotAllowedError' || name === 'SecurityError') {
                showError('Izin kamera ditolak',
                    'Aktifkan izin kamera untuk situs ini di pengaturan browser (ikon gembok di address bar), lalu coba lagi. Atau gunakan Unggah Galeri.', startCamera);
            } else if (name === 'NotFoundError' || name === 'OverconstrainedError') {
                showError('Kamera tidak ditemukan', 'Perangkat ini tidak memiliki kamera yang bisa digunakan. Silakan unggah gambar dari galeri.');
            } else if (name === 'NotReadableError') {
                showError('Kamera sedang dipakai', 'Tutup aplikasi lain yang memakai kamera, lalu coba lagi.', startCamera);
            } else {
                showError('Gagal membuka kamera', 'Terjadi kesalahan saat mengakses kamera. Silakan coba lagi atau gunakan Unggah Galeri.', startCamera);
            }
        }
    }

    function stopCamera() {
        if (stream) stream.getTracks().forEach((t) => t.stop());
        stream = null;
        el.video.srcObject = null;
        hide(el.video); show(el.camPlaceholder);
        hide(el.btnCapture); hide(el.btnStopCam); hide(el.btnFlip);
    }

    /* Tombol flip hanya muncul bila perangkat punya lebih dari satu kamera. */
    async function updateFlipButton() {
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            const cams = devices.filter((d) => d.kind === 'videoinput');
            if (stream && cams.length > 1) show(el.btnFlip); else hide(el.btnFlip);
            // if (stream) show(el.btnFlip); else hide(el.btnFlip);
        } catch (_) {
            if (stream) show(el.btnFlip);
        }
    }

    async function flipCamera() {
        if (!stream || detecting || flipping) return;
        flipping = true;
        facing = facing === 'environment' ? 'user' : 'environment';
        stopCamera();
        try { await startCamera(); } finally { flipping = false; }
    }

    function capture() {
        if (!stream || !el.video.videoWidth || detecting) return;
        const c = document.createElement('canvas');
        c.width = el.video.videoWidth;
        c.height = el.video.videoHeight;
        c.getContext('2d').drawImage(el.video, 0, 0, c.width, c.height);
        el.camFlash.classList.replace('opacity-0', 'opacity-100');
        setTimeout(() => el.camFlash.classList.replace('opacity-100', 'opacity-0'), 120);
        c.toBlob((blob) => {
            if (!blob) return showError('Gagal mengambil foto', 'Foto tidak berhasil diproses. Silakan coba lagi.', startCamera);
            loadBlob(blob);
        }, 'image/jpeg', 0.9);
    }

    /* =====================================================================
     * UNGGAH GALERI
     * ===================================================================== */
    function handleFile(file) {
        if (!file) return;
        if (!file.type.startsWith('image/')) {
            return showError('Berkas tidak valid', 'Hanya file gambar (JPG, PNG, WEBP) yang didukung.');
        }
        if (file.size > CONFIG.MAX_FILE_MB * 1024 * 1024) {
            return showError('Ukuran terlalu besar', 'Ukuran gambar maksimal ' + CONFIG.MAX_FILE_MB + ' MB.');
        }
        loadBlob(file);
    }

    /* =====================================================================
     * LOAD GAMBAR -> DETEKSI
     * ===================================================================== */
    function loadBlob(blob) {
        if (currentUrl) URL.revokeObjectURL(currentUrl);
        currentUrl = URL.createObjectURL(blob);
        currentBlob = blob;
        const img = new Image();
        img.onload = () => { currentImg = img; runDetection(); };
        img.onerror = () => showError('Gambar tidak dapat dibaca', 'File gambar rusak atau formatnya tidak didukung.');
        img.src = currentUrl;
    }

    function sizeCanvas() {
        const scale = Math.min(1, CONFIG.MAX_W / currentImg.naturalWidth);
        el.canvas.width = Math.round(currentImg.naturalWidth * scale);
        el.canvas.height = Math.round(currentImg.naturalHeight * scale);
    }

    function drawBase() {
        const ctx = el.canvas.getContext('2d');
        ctx.drawImage(currentImg, 0, 0, el.canvas.width, el.canvas.height);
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
            if (ly < 0) ly = y;                       // taruh di dalam bila mepet atas
            const lx = Math.min(Math.max(0, x - lw / 2), W - boxW);

            ctx.fillStyle = f.color;
            ctx.fillRect(lx, ly, boxW, boxH);
            ctx.fillStyle = '#ffffff';
            ctx.fillText(label, lx + padX, ly + boxH / 2 + 1);
        });
    }

    /* Label di tengah foto untuk gambar yang bukan satwa ZooLens (class 5 / unknown). */
    function drawUnknownLabel() {
        const ctx = el.canvas.getContext('2d');
        const W = el.canvas.width, H = el.canvas.height;
        const fs = Math.max(18, Math.round(W / 22));
        const sub = Math.max(12, Math.round(fs * 0.55));
        const title = 'Satwa tidak dikenal';

        ctx.save();
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.font = '800 ' + fs + 'px Inter, system-ui, sans-serif';
        const boxW = Math.min(W * 0.9, ctx.measureText(title).width + fs * 1.6);
        const boxH = fs * 2.6;
        const x = (W - boxW) / 2, y = (H - boxH) / 2;

        ctx.fillStyle = 'rgba(28, 25, 23, 0.75)';
        ctx.fillRect(x, y, boxW, boxH);
        ctx.fillStyle = '#ffffff';
        ctx.fillText(title, W / 2, y + boxH * 0.38);
        ctx.font = '600 ' + sub + 'px Inter, system-ui, sans-serif';
        ctx.fillStyle = '#fbbf24';
        ctx.fillText('Unknown class', W / 2, y + boxH * 0.76);
        ctx.restore();
    }

    /* Popup "bukan satwa ZooLens" */
    function openUnknownModal() {
        el.unknownModal.classList.remove('hidden');
        el.unknownModal.classList.add('flex');
    }
    function closeUnknownModal() {
        el.unknownModal.classList.add('hidden');
        el.unknownModal.classList.remove('flex');
    }

    function showUnknown() {
        drawBase();
        drawUnknownLabel();
        resultImage = null;

        const names = Object.values(FACTS).map((f) => f.name).join(', ');
        el.emptyMsg.textContent = 'Satwa pada foto ini belum bisa dikenali. ZooLens baru mengenali: ' + names + '.';
        show(el.emptyBox);

        el.unknownImg.src = el.canvas.toDataURL('image/jpeg', 0.85);
        el.unknownList.textContent = names;
        openUnknownModal();
    }

    function setLoading(on) {
        el.loading.classList.toggle('hidden', on === false);
        el.loading.classList.toggle('grid', on === true);
    }

    async function runDetection() {
        detecting = true;
        closeUnknownModal();
        clearError(); hide(el.idleBox); show(el.resultSection);
        hide(el.emptyBox); hide(el.btnOpenFact); el.detList.innerHTML = '';
        sizeCanvas(); drawBase(); setLoading(true);
        topDetection = null;

        try {
            const data = CONFIG.USE_REAL_API ? await detectViaApi(currentBlob) : await detectDummy();
            const dets = (data.detections || [])
                .filter((d) => d.confidence >= CONFIG.THRESHOLD && FACTS[d.class])
                .sort((a, b) => b.confidence - a.confidence);

            drawBase();
            drawOverlay(dets);
            resultImage = el.canvas.toDataURL('image/jpeg', 0.85);

            if (!dets.length) {
                const best = (data.detections || [])[0];
                el.emptyMsg.textContent = best
                    ? 'Model menemukan objek, tetapi keyakinannya (' + Math.round(best.confidence * 100) + '%) di bawah batas minimum ' + Math.round(CONFIG.THRESHOLD * 100) + '%. Coba foto lebih dekat atau dengan pencahayaan lebih baik.'
                    : 'Tidak ada satwa yang terdeteksi pada gambar ini. Pastikan satwa terlihat jelas (bukan hanya sebagian kecil tubuhnya), lalu coba lagi.';
                show(el.emptyBox);
                return;
            }

            /* PERUBAHAN: satu chip + satu factsheet per JENIS satwa.
             * dets sudah diurutkan dari confidence tertinggi, jadi kemunculan
             * pertama tiap kelas adalah yang terbaik. */
            const groups = [];
            dets.forEach((d) => {
                const g = groups.find((x) => x.class === d.class);
                if (g) g.count += 1;
                else groups.push({ class: d.class, confidence: d.confidence, count: 1 });
            });

                        groups.forEach((g, i) => {
                const f = FACTS[g.class];
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.title = 'Lihat factsheet ' + f.name;
                chip.className = 'inline-flex items-center gap-1.5 rounded-full bg-stone-100 px-3 py-1.5 text-sm font-semibold text-stone-700 transition hover:bg-stone-200';
                chip.innerHTML = '<i class="fa-solid fa-paw" style="color:' + f.color + '" aria-hidden="true"></i> '
                    + f.name + (g.count > 1 ? ' ×' + g.count : '') + ' · ' + Math.round(g.confidence * 100) + '%'
                    + ' <i class="fa-solid fa-book-open text-xs text-stone-400" aria-hidden="true"></i>';
                chip.addEventListener('click', () => openFactsheets(groups, i));
                el.detList.appendChild(chip);
            });

            topDetection = groups[0];
            lastGroups = groups;
            if (groups.length === 1) show(el.btnOpenFact); else hide(el.btnOpenFact);
            openFactsheets(groups, 0);
        } catch (err) {
            if (err && err.code === 'no_animal_detected') {
                showUnknown();
            } else {
                showError('Gagal memproses gambar', (err && err.message) || 'Terjadi kesalahan saat mendeteksi satwa.', runDetection);
            }
        } finally {
            detecting = false;
            setLoading(false);
        }
    }

    /* =====================================================================
     * DETEKSI: DUMMY & API ASLI
     *
     * Format JSON yang diharapkan (koordinat bbox ter-normalisasi 0..1):
     * { "detections": [ { "class": "elephant", "confidence": 0.92,
     *     "bbox": { "x": 0.2, "y": 0.25, "width": 0.5, "height": 0.6 } } ] }
     * Jika FastAPI mengembalikan piksel (x1,y1,x2,y2), konversi dulu di sini.
     * ===================================================================== */
    function rand(min, max) { return min + Math.random() * (max - min); }

    function detectDummy() {
        return new Promise((resolve) => {
            setTimeout(() => {
                const mode = el.simMode.value;
                if (mode === 'none') return resolve({ detections: [] });
                const keys = Object.keys(FACTS);
                const cls = (mode === 'random' || mode === 'low') ? keys[Math.floor(Math.random() * keys.length)] : mode;
                const w = rand(0.4, 0.6), h = rand(0.45, 0.6);
                resolve({
                    detections: [{
                        class: cls,
                        confidence: mode === 'low' ? rand(0.25, 0.45) : rand(0.78, 0.97),
                        bbox: { x: rand(0.05, 0.95 - w), y: rand(0.1, 0.9 - h), width: w, height: h },
                    }],
                });
            }, 900);
        });
    }

    async function detectViaApi(blob) {
        const fd = new FormData();
        fd.append('image', blob, 'capture.jpg');
        const res = await fetch(CONFIG.SCAN_URL, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                'Accept': 'application/json',
            },
            body: fd,
        });
        if (!res.ok) {
            let msg = 'Server mengembalikan status ' + res.status + '. Coba lagi beberapa saat.';
            let code = null;
            try {
                const errJson = await res.json();
                if (errJson.message) msg = errJson.message;
                if (errJson.code) code = errJson.code;
            } catch (_) {}
            const err = new Error(msg);
            err.code = code;
            throw err;
        }
        const data = await res.json();

        if (data.status === 'error') {
            const err = new Error(data.message || 'Satwa tidak dikenali.');
            err.code = data.code || null;
            throw err;
        }

        const CLASS_MAP = {
            0: 'elephant',
            1: 'giraffe',
            2: 'zebra',
            3: 'tiger',
            4: 'rhinoceros',
        };
        const imgW = (data.image && data.image.width) || currentImg.naturalWidth;
        const imgH = (data.image && data.image.height) || currentImg.naturalHeight;

        const convertedDets = (data.detections || []).map((d) => {
            const clsName = d.class || CLASS_MAP[d.class_id] || (d.animal && d.animal.common_name ? d.animal.common_name.toLowerCase() : null);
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
            return {
                class: clsName,
                confidence: d.confidence,
                bbox: bbox,
                animal: d.animal,
            };
        });

        return {
            ...data,
            detections: convertedDets,
        };
    }

    /* =====================================================================
     * FACTSHEET (modal ada di partial bersama)
     * ===================================================================== */
    function openFactsheet() {
        if (!topDetection) return;
        window.ZooFactsheet.open({ class: topDetection.class, confidence: topDetection.confidence, image: resultImage });
    }

    /* PERUBAHAN: buka factsheet untuk satu kelompok satwa tertentu (dipakai chip). */
    function openFactsheets(groups, start) {
        if (!groups || !groups.length) return;
        window.ZooFactsheet.openMany(
            groups.map((g) => ({ class: g.class, confidence: g.confidence, count: g.count, image: resultImage })),
            start || 0
        );
    }

    /* =====================================================================
     * RESET
     * ===================================================================== */
    function resetAll() {
        window.ZooFactsheet.close();
        closeUnknownModal();
        currentImg = null; currentBlob = null; topDetection = null; resultImage = null;
        if (currentUrl) { URL.revokeObjectURL(currentUrl); currentUrl = null; }
        el.fileInput.value = '';
        hide(el.resultSection); hide(el.errorBox); show(el.idleBox);
        if (activeTab === 'camera') startCamera();
    }

    /* =====================================================================
     * EVENT
     * ===================================================================== */
    el.tabCamera.addEventListener('click', () => setTab('camera'));
    el.tabUpload.addEventListener('click', () => setTab('upload'));
    el.camPlaceholder.addEventListener('click', startCamera);
    el.btnStopCam.addEventListener('click', stopCamera);
    el.btnFlip.addEventListener('click', flipCamera);
    el.btnCapture.addEventListener('click', capture);
    el.btnReset.addEventListener('click', resetAll);
    el.btnOpenFact.addEventListener('click', openFactsheet);

    el.unknownClose.addEventListener('click', closeUnknownModal);
    el.unknownBackdrop.addEventListener('click', closeUnknownModal);
    el.unknownRetry.addEventListener('click', resetAll);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') closeUnknownModal(); });

    el.fileInput.addEventListener('change', (e) => handleFile(e.target.files[0]));
    ['dragenter', 'dragover'].forEach((ev) => el.dropzone.addEventListener(ev, (e) => {
        e.preventDefault(); el.dropzone.classList.add('border-emerald-500', 'bg-emerald-50');
    }));
    ['dragleave', 'drop'].forEach((ev) => el.dropzone.addEventListener(ev, (e) => {
        e.preventDefault(); el.dropzone.classList.remove('border-emerald-500', 'bg-emerald-50');
    }));
    el.dropzone.addEventListener('drop', (e) => handleFile(e.dataTransfer.files[0]));

    el.errRetry.addEventListener('click', () => { if (lastErrorAction) { clearError(); lastErrorAction(); } });
    el.errUpload.addEventListener('click', () => { clearError(); setTab('upload'); show(el.idleBox); });

    window.addEventListener('beforeunload', stopCamera);

    setTab('camera');
})();
</script>
@endpush