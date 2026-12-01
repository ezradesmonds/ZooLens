@php
    $dbAnimals = \App\Models\Animal::all()->keyBy(fn ($a) => strtolower($a->common_name));
@endphp

{{-- Modal Factsheet (dipakai di Scanner & History). Panggil: ZooFactsheet.open({class, confidence, image}) --}}
<div id="factModal" data-animals="{{ $dbAnimals->toJson() }}" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="factTitle">
    <div id="factBackdrop" class="absolute inset-0 bg-stone-900/70"></div>
    <div class="absolute inset-x-0 bottom-0 max-h-[92vh] overflow-y-auto rounded-t-2xl border border-stone-200 bg-white sm:inset-0 sm:m-auto sm:h-fit sm:max-w-lg sm:rounded-2xl">
        <div class="relative bg-stone-900 px-6 pb-6 pt-7 text-white">
            <button id="factClose" type="button" aria-label="Tutup" class="absolute right-4 top-4 grid h-9 w-9 place-items-center rounded-full border border-stone-600 text-xl text-stone-200 hover:bg-white hover:text-stone-900">×</button>
            <p class="text-xs font-semibold uppercase tracking-widest text-stone-400">Interactive Animal Factsheet</p>
            <div class="mt-4 flex items-center gap-4">
                <div id="factEmoji" class="grid h-16 w-16 shrink-0 place-items-center rounded-lg border border-stone-700 text-3xl text-stone-200"><i class="fa-solid fa-paw" aria-hidden="true"></i></div>
                <div class="min-w-0">
                    <h2 id="factTitle" class="truncate font-extrabold tracking-tight text-3xl leading-none text-white">Gajah</h2>
                    <p id="factSci" class="mt-1 truncate text-sm italic text-stone-400">Elephas maximus</p>
                </div>
            </div>
            <div class="mt-5 border-t border-stone-700 pt-4">
                <div class="flex items-center justify-between text-xs font-semibold uppercase tracking-widest text-stone-400">
                    <span>Tingkat keyakinan model</span><span id="factConfText" class="text-white">0%</span>
                </div>
                <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-stone-700"><div id="factConfBar" class="h-full rounded-full bg-white transition-all duration-700" style="width:0%"></div></div>
            </div>
        </div>

        <div id="factPhotoWrap" class="hidden border-b border-stone-200 bg-stone-100">
            <img id="factPhoto" alt="Foto hasil pindai" class="mx-auto block max-h-64 w-full object-contain">
        </div>

        <div class="p-6">
            <div class="flex items-center justify-between gap-3 border-b border-stone-200 pb-4">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-widest text-stone-500">Status Konservasi IUCN</p>
                    <p id="factIucnLabel" class="mt-1 text-lg font-bold text-stone-900">Endangered</p>
                </div>
                <span id="factIucnBadge" class="rounded-full px-3 py-1.5 text-sm font-extrabold">EN</span>
            </div>

            <dl class="divide-y divide-stone-200 text-sm">
                <div class="py-4">
                    <dt class="text-xs font-semibold uppercase tracking-widest text-stone-500"><i class="fa-solid fa-earth-asia mr-1.5" aria-hidden="true"></i> Habitat</dt>
                    <dd id="factHabitat" class="mt-1.5 leading-relaxed text-stone-700"></dd>
                </div>
                <div class="py-4">
                    <dt class="text-xs font-semibold uppercase tracking-widest text-stone-500"><i class="fa-solid fa-leaf mr-1.5" aria-hidden="true"></i> Pola Makan</dt>
                    <dd id="factDiet" class="mt-1.5 leading-relaxed text-stone-700"></dd>
                </div>
            </dl>

            <div class="border-l-2 border-amber-700 bg-stone-50 px-4 py-3 text-sm text-stone-800">
                <i class="fa-solid fa-medal mr-1 text-amber-700" aria-hidden="true"></i> <span class="font-semibold">Lencana <span id="factBadgeName">Gajah</span> terbuka.</span>
                <a href="{{ url('/safari') }}" class="ml-1 font-bold text-forest underline underline-offset-2">Lihat koleksi Safari <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
            </div>

            <button id="factDone" type="button" class="mt-5 w-full rounded-lg bg-forest px-4 py-3 text-sm font-semibold text-white hover:bg-forest-dark">Tutup</button>
        </div>
    </div>
</div>

@push('scripts')
<script>
window.ZooFactsheet = (() => {
    const $ = (id) => document.getElementById(id);
    const modal = $('factModal');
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

    function render(d) {
        const f = FACTS[d.class];
        const a = Object.assign({}, DB_ANIMALS[d.class] || {}, d.animal || {});
        const iucnCode = a.iucn_status || 'LC';
        const iucn = IUCN[iucnCode] || { label: iucnCode, cls: 'bg-stone-100 text-stone-800' };

        $('factTitle').textContent = f.name;
        $('factSci').textContent = a.scientific_name || '-';
        $('factHabitat').textContent = a.habitat || '-';
        $('factDiet').textContent = a.diet || '-';
        $('factBadgeName').textContent = f.name;
        $('factIucnLabel').textContent = iucn.label;

        const badge = $('factIucnBadge');
        badge.textContent = iucnCode;
        badge.className = 'rounded-full px-3 py-1.5 text-sm font-extrabold ' + iucn.cls;

        const wrap = $('factPhotoWrap');
        if (d.image) { $('factPhoto').src = d.image; wrap.classList.remove('hidden'); }
        else { $('factPhoto').removeAttribute('src'); wrap.classList.add('hidden'); }

        const pct = Math.round((d.confidence || 0) * 100);
        $('factConfText').textContent = pct + '%';
        $('factConfBar').style.width = '0%';
        requestAnimationFrame(() => requestAnimationFrame(() => { $('factConfBar').style.width = pct + '%'; }));
    }

    function open(d) {
        if (!d || !FACTS[d.class]) return;
        render(d);
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        modal.querySelector('.overflow-y-auto').scrollTop = 0;
    }
    function close() { modal.classList.add('hidden'); document.body.style.overflow = ''; }

    $('factClose').addEventListener('click', close);
    $('factDone').addEventListener('click', close);
    $('factBackdrop').addEventListener('click', close);
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

    return { FACTS, IUCN, open, close };
})();
</script>
@endpush