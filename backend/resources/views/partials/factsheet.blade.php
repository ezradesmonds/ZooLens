@php
    $dbAnimals = \App\Models\Animal::all()->keyBy(fn ($a) => strtolower($a->common_name));
@endphp

@push('styles')
<style>
    @keyframes factIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: none; } }
    .fact-in { animation: factIn .3s ease both; }
    #factCards { scrollbar-width: thin; }
</style>
@endpush

{{-- Modal Factsheet (dipakai di Scanner & History).
     Satu satwa : ZooFactsheet.open({class, confidence, image})
     Banyak     : ZooFactsheet.openMany([{class, confidence, count?, image}, ...], indexAwal)
                  -> semua satwa tampil berdampingan dalam satu popup. --}}
<div id="factModal" data-animals="{{ $dbAnimals->toJson() }}" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="factHeading">
    <div id="factBackdrop" class="absolute inset-0 bg-stone-900/70 backdrop-blur-[2px]"></div>

    <div id="factPanel" class="absolute inset-x-0 bottom-0 max-h-[92vh] overflow-y-auto rounded-t-3xl bg-stone-100 shadow-2xl sm:inset-0 sm:m-auto sm:h-fit sm:max-w-lg sm:rounded-3xl">

        {{-- ===== BAR ATAS ===== --}}
        <div class="sticky top-0 z-10 flex items-center justify-between gap-3 bg-stone-900 px-5 py-3.5 text-white">
            <div class="min-w-0">
                <p id="factHeading" class="text-[11px] font-semibold uppercase tracking-widest text-stone-400">Interactive Animal Factsheet</p>
                <p id="factCount" class="mt-0.5 hidden text-sm font-semibold text-white"></p>
            </div>
            <button id="factClose" type="button" aria-label="Tutup" class="grid h-9 w-9 shrink-0 place-items-center rounded-full border border-stone-600 text-xl leading-none text-stone-200 transition hover:bg-white hover:text-stone-900">×</button>
        </div>

        {{-- ===== FOTO (satu foto untuk semua kartu) ===== --}}
        <div id="factPhotoWrap" class="hidden border-b border-stone-200 bg-stone-200">
            <img id="factPhoto" alt="Foto hasil pindai" class="mx-auto block max-h-64 w-full object-contain">
        </div>

        {{-- ===== KARTU FACTSHEET ===== --}}
        <div id="factCards"></div>

        <div class="px-4 pb-5 sm:px-5">
            <button id="factDone" type="button" class="w-full rounded-xl bg-forest px-4 py-3 text-sm font-semibold text-white transition hover:bg-forest-dark">Tutup</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
window.ZooFactsheet = (() => {
    const $ = (id) => document.getElementById(id);
    const modal = $('factModal');
    const panel = $('factPanel');
    const DB_ANIMALS = JSON.parse(modal.dataset.animals || '{}');

    /* Hanya simpan nama Indonesia & warna bounding box (yang tidak ada di tabel animals) */
    const FACTS = {
        elephant:   { name: 'Gajah',   color: '#10b981' },
        giraffe:    { name: 'Jerapah', color: '#f59e0b' },
        zebra:      { name: 'Zebra',   color: '#6366f1' },
        tiger:      { name: 'Harimau', color: '#ef4444' },
        rhinoceros: { name: 'Badak',   color: '#0ea5e9' },
    };

    const IUCN = {
        LC: { label: 'Least Concern',         cls: 'bg-green-100 text-green-800 ring-1 ring-green-300' },
        NT: { label: 'Near Threatened',       cls: 'bg-lime-100 text-lime-800 ring-1 ring-lime-300' },
        VU: { label: 'Vulnerable',            cls: 'bg-yellow-100 text-yellow-800 ring-1 ring-yellow-300' },
        EN: { label: 'Endangered',            cls: 'bg-orange-100 text-orange-800 ring-1 ring-orange-300' },
        CR: { label: 'Critically Endangered', cls: 'bg-red-100 text-red-800 ring-1 ring-red-300' },
    };

    /* Skala status konservasi (urut dari aman ke paling terancam) */
    const IUCN_ORDER = ['LC', 'NT', 'VU', 'EN', 'CR'];
    const IUCN_COLOR = { LC: '#22c55e', NT: '#84cc16', VU: '#eab308', EN: '#f97316', CR: '#dc2626' };

    /* Lebar popup mengikuti jumlah satwa (kelas ditulis utuh agar terbaca Tailwind). */
    const PANEL_W = ['sm:max-w-lg', 'sm:max-w-3xl', 'sm:max-w-5xl'];

    const esc = (s) => String(s == null ? '' : s)
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;').replace(/'/g, '&#39;');

    /* HTML satu kartu factsheet */
    function cardHTML(d, i, n) {
        const f = FACTS[d.class];
        const a = Object.assign({}, DB_ANIMALS[d.class] || {}, d.animal || {});
        const code = a.iucn_status || 'LC';
        const iucn = IUCN[code] || { label: code, cls: 'bg-stone-100 text-stone-800' };
        const pct = Math.round((d.confidence || 0) * 100);

        const scale = IUCN_ORDER.map((c) =>
            '<div class="flex-1 text-center">'
            + '<div class="h-2 rounded-full" style="background:' + (c === code ? IUCN_COLOR[c] : '#e7e5e4') + '"></div>'
            + '<p class="mt-1.5 text-[10px] tracking-wide ' + (c === code ? 'font-extrabold text-stone-900' : 'font-semibold text-stone-400') + '">' + c + '</p>'
            + '</div>'
        ).join('');

        const sizeCls = n > 1 ? 'w-[85%] shrink-0 snap-center md:w-auto' : 'w-full';
        const countLine = d.count > 1
            ? '<p class="mt-1.5 inline-flex items-center rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-semibold text-stone-200">' + d.count + ' ekor terdeteksi</p>'
            : '';

        return ''
        + '<article class="fact-in flex flex-col overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm ' + sizeCls + '" style="animation-delay:' + (i * 90) + 'ms">'
        +   '<div class="bg-stone-900 text-white">'
        +     '<div class="h-1.5 w-full" style="background:' + f.color + '"></div>'
        +     '<div class="px-5 pb-5 pt-4">'
        +       '<div class="flex items-center gap-3">'
        +         '<div class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl border text-2xl" style="background:' + f.color + '22;border-color:' + f.color + '55">'
        +           '<i class="fa-solid fa-paw" style="color:' + f.color + '" aria-hidden="true"></i>'
        +         '</div>'
        +         '<div class="min-w-0">'
        +           '<h3 class="truncate font-extrabold tracking-tight text-2xl leading-none text-white">' + esc(f.name) + '</h3>'
        +           '<p class="mt-1.5 truncate text-sm italic text-stone-400">' + esc(a.scientific_name || '-') + '</p>'
        +           countLine
        +         '</div>'
        +       '</div>'
        +       '<div class="mt-4">'
        +         '<div class="flex items-end justify-between">'
        +           '<span class="text-[11px] font-semibold uppercase tracking-widest text-stone-400">Keyakinan model</span>'
        +           '<span class="font-extrabold text-2xl leading-none text-white">' + pct + '%</span>'
        +         '</div>'
        +         '<div class="mt-2.5 h-2 overflow-hidden rounded-full bg-stone-700">'
        +           '<div class="fact-bar h-full rounded-full transition-all duration-700" data-pct="' + pct + '" style="width:0%;background:' + f.color + '"></div>'
        +         '</div>'
        +       '</div>'
        +     '</div>'
        +   '</div>'

        +   '<div class="flex flex-1 flex-col gap-3 p-4 sm:p-5">'
        +     '<div class="rounded-2xl border border-stone-200 p-4">'
        +       '<div class="flex items-start justify-between gap-3">'
        +         '<div>'
        +           '<p class="text-[11px] font-semibold uppercase tracking-widest text-stone-500">Status Konservasi IUCN</p>'
        +           '<p class="mt-1 text-base font-bold text-stone-900">' + esc(iucn.label) + '</p>'
        +         '</div>'
        +         '<span class="rounded-full px-3 py-1.5 text-sm font-extrabold ' + iucn.cls + '">' + esc(code) + '</span>'
        +       '</div>'
        +       '<div class="mt-4 flex gap-1.5">' + scale + '</div>'
        +     '</div>'

        +     '<div class="rounded-2xl border border-stone-200 bg-stone-50 p-4">'
        +       '<div class="flex items-center gap-2.5">'
        +         '<span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white text-stone-600 ring-1 ring-stone-200"><i class="fa-solid fa-earth-asia" aria-hidden="true"></i></span>'
        +         '<p class="text-[11px] font-semibold uppercase tracking-widest text-stone-500">Habitat</p>'
        +       '</div>'
        +       '<p class="mt-2.5 text-sm leading-relaxed text-stone-700">' + esc(a.habitat || '-') + '</p>'
        +     '</div>'

        +     '<div class="rounded-2xl border border-stone-200 bg-stone-50 p-4">'
        +       '<div class="flex items-center gap-2.5">'
        +         '<span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-white text-stone-600 ring-1 ring-stone-200"><i class="fa-solid fa-leaf" aria-hidden="true"></i></span>'
        +         '<p class="text-[11px] font-semibold uppercase tracking-widest text-stone-500">Pola Makan</p>'
        +       '</div>'
        +       '<p class="mt-2.5 text-sm leading-relaxed text-stone-700">' + esc(a.diet || '-') + '</p>'
        +     '</div>'

        +     '<div class="mt-auto flex items-center gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-stone-800">'
        +       '<span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-amber-100 text-amber-700"><i class="fa-solid fa-medal" aria-hidden="true"></i></span>'
        +       '<div class="min-w-0">'
        +         '<p class="font-semibold">Lencana ' + esc(f.name) + ' terbuka</p>'
        +         '<a href="{{ url('/safari') }}" class="mt-0.5 inline-block font-bold text-forest underline underline-offset-2">Lihat koleksi Safari <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>'
        +       '</div>'
        +     '</div>'
        +   '</div>'
        + '</article>';
    }

    /* Buka popup untuk satu atau banyak satwa; semua kartu tampil berdampingan. */
    function openMany(list, start) {
        const items = (list || []).filter((d) => d && FACTS[d.class]);
        if (!items.length) return;
        const n = items.length;

        /* lebar popup */
        PANEL_W.forEach((c) => panel.classList.remove(c));
        panel.classList.add(n === 1 ? PANEL_W[0] : (n === 2 ? PANEL_W[1] : PANEL_W[2]));

        /* judul jumlah satwa */
        const count = $('factCount');
        if (n > 1) { count.textContent = n + ' satwa terdeteksi'; count.classList.remove('hidden'); }
        else { count.textContent = ''; count.classList.add('hidden'); }

        /* foto bersama */
        const image = (items.find((d) => d.image) || {}).image;
        const wrap = $('factPhotoWrap');
        if (image) { $('factPhoto').src = image; wrap.classList.remove('hidden'); }
        else { $('factPhoto').removeAttribute('src'); wrap.classList.add('hidden'); }

        /* kartu: HP = geser ke samping, layar lebar = kolom berdampingan */
        const cards = $('factCards');
        let layout = 'p-4 sm:p-5';
        if (n > 1) {
            layout = 'flex snap-x snap-mandatory gap-4 overflow-x-auto p-4 sm:p-5 md:grid md:snap-none md:overflow-visible '
                + (n === 2 ? 'md:grid-cols-2' : 'md:grid-cols-3');
        }
        cards.className = layout;
        cards.innerHTML = items.map((d, i) => cardHTML(d, i, n)).join('');

        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        panel.scrollTop = 0;
        cards.scrollLeft = 0;

        /* animasi bar confidence */
        requestAnimationFrame(() => requestAnimationFrame(() => {
            cards.querySelectorAll('.fact-bar').forEach((b) => { b.style.width = b.dataset.pct + '%'; });
        }));

        /* di HP, geser ke kartu yang dipilih (mis. dari chip) */
        const first = Math.min(Math.max(start || 0, 0), n - 1);
        if (first > 0 && cards.children[first]) {
            cards.children[first].scrollIntoView({ behavior: 'auto', inline: 'center', block: 'nearest' });
        }
    }

    /* Tetap dipertahankan untuk halaman lain (History): satu satwa saja. */
    function open(d) {
        if (!d || !FACTS[d.class]) return;
        openMany([d], 0);
    }

    function close() { modal.classList.add('hidden'); document.body.style.overflow = ''; }

    $('factClose').addEventListener('click', close);
    $('factDone').addEventListener('click', close);
    $('factBackdrop').addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

    return { FACTS, IUCN, open, openMany, close };
})();
</script>
@endpush