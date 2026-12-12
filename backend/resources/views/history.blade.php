@extends('layouts.app')

@section('title', 'Riwayat Deteksi')

@section('content')
@php
    /*
     * Jika HistoryController mengirim $histories, view memakainya.
     * Field yang dibaca: animal, name, confidence (0..1), detected_at, fact, image_url (opsional).
     * Jika tidak ada, tampil data DUMMY di bawah ini.
     */
    $histories = $histories ?? [
        ['animal' => 'zebra',      'name' => 'Zebra',   'confidence' => 0.94, 'detected_at' => '2026-10-15 09:41:00', 'fact' => 'Pola belang setiap zebra unik, seperti sidik jari manusia.'],
        ['animal' => 'giraffe',    'name' => 'Jerapah', 'confidence' => 0.88, 'detected_at' => '2026-10-13 14:05:00', 'fact' => 'Jerapah hanya tidur sekitar 30 menit hingga 2 jam per hari.'],
        ['animal' => 'elephant',   'name' => 'Gajah',   'confidence' => 0.91, 'detected_at' => '2026-10-12 10:24:00', 'fact' => 'Gajah adalah mamalia darat terbesar dan punya ingatan yang sangat kuat.'],
        ['animal' => 'elephant',   'name' => 'Gajah',   'confidence' => 0.73, 'detected_at' => '2026-10-12 10:19:00', 'fact' => 'Belalai gajah memiliki lebih dari 40.000 otot.'],
    ];

    $knownIcons = ['elephant', 'giraffe', 'zebra', 'tiger', 'rhinoceros'];
@endphp

<section class="mb-8 flex flex-col justify-between gap-4 border-b border-stone-200 pb-8 sm:mb-10 sm:flex-row sm:items-end">
    <div>
        <p class="text-xs font-semibold uppercase tracking-widest text-stone-500">Riwayat</p>
        <h1 class="mt-3 font-extrabold tracking-tight text-4xl leading-[1.05] text-stone-900 sm:text-5xl">Riwayat Deteksi</h1>
        <p class="mt-4 max-w-xl leading-relaxed text-stone-600">Satwa yang pernah kamu pindai beserta waktu dan fakta singkatnya.</p>
    </div>
    @if (count($histories) > 0)
        <span class="inline-flex w-fit items-center rounded-md border border-stone-300 bg-white px-3.5 py-2 text-sm font-semibold text-stone-800">{{ count($histories) }} deteksi</span>
    @endif
</section>

@if (count($histories) === 0)
    <div class="grid place-items-center rounded-xl border border-dashed border-stone-300 bg-white p-10 text-center">
        <i class="fa-solid fa-binoculars text-5xl text-stone-300" aria-hidden="true"></i>
        <h2 class="mt-4 font-extrabold tracking-tight text-2xl text-stone-900">Belum ada riwayat</h2>
        <p class="mt-2 max-w-sm text-sm leading-relaxed text-stone-500">Pindai satwa pertamamu dan hasilnya akan tersimpan di sini.</p>
        <a href="{{ url('/') }}" class="mt-5 rounded-lg bg-forest px-5 py-3 text-sm font-semibold text-white hover:bg-forest-dark"><i class="fa-solid fa-camera mr-1" aria-hidden="true"></i> Mulai Pindai</a>
    </div>
@else
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($histories as $h)
            @php
                $when = \Carbon\Carbon::parse($h['detected_at'])->locale('id');
                $pct  = (int) round(($h['confidence'] ?? 0) * 100);
            @endphp
            <article data-history-index="{{ $loop->index }}" role="button" tabindex="0" aria-label="Lihat factsheet {{ $h['name'] }}"
                     class="flex cursor-pointer overflow-hidden rounded-xl border border-stone-200 bg-white transition hover:border-stone-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-forest focus-visible:ring-offset-2 sm:flex-col">
                {{-- Thumbnail --}}
                <div class="relative grid w-28 shrink-0 place-items-center border-r border-stone-200 bg-stone-100 sm:h-40 sm:w-full sm:border-b sm:border-r-0">
                    @if (!empty($h['image_url']))
                        <img src="{{ $h['image_url'] }}" alt="Foto {{ $h['name'] }}" class="absolute inset-0 h-full w-full object-cover" loading="lazy">
                    @elseif (in_array($h['animal'] ?? '', $knownIcons, true))
                        @include('partials.animal-icon', ['key' => $h['animal'], 'class' => 'h-16 w-16 sm:h-24 sm:w-24'])
                    @else
                        <i class="fa-solid fa-paw text-5xl text-stone-400 sm:text-6xl" aria-hidden="true"></i>
                    @endif
                    <span class="absolute left-2 top-2 rounded-md border border-stone-200 bg-white px-2 py-0.5 text-[11px] font-bold text-stone-900">{{ $pct }}%</span>
                </div>

                {{-- Info --}}
                <div class="flex min-w-0 flex-1 flex-col p-4">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="truncate font-extrabold tracking-tight text-xl leading-tight text-stone-900">{{ $h['name'] }}</h2>
                    </div>
                    <p class="mt-1 text-xs font-medium text-stone-500">
                        <i class="fa-solid fa-calendar-days mr-1" aria-hidden="true"></i> {{ $when->copy()->timezone('Asia/Jakarta')->translatedFormat('d F Y') }} · {{ $when->copy()->timezone('Asia/Jakarta')->format('H:i') }} WIB
                        <span class="text-stone-400">({{ $when->diffForHumans() }})</span>
                    </p>
                    <p class="mt-3 border-l-2 border-stone-300 pl-3 text-sm leading-snug text-stone-600">
                        <span class="font-semibold text-stone-800"><i class="fa-solid fa-lightbulb mr-1 text-amber-700" aria-hidden="true"></i> Fakta:</span> {{ $h['fact'] }}
                    </p>
                    <p class="mt-auto pt-3 text-xs font-bold text-forest">Ketuk untuk lihat factsheet <i class="fa-solid fa-arrow-right ml-0.5" aria-hidden="true"></i></p>
                </div>
            </article>
        @endforeach
    </div>
@endif

@include('partials.factsheet')
@endsection

@push('scripts')
<div id="historyData" class="hidden" data-items="{{ json_encode(collect($histories)->values()) }}"></div>
<script>
(function () {
    var items = JSON.parse(document.getElementById('historyData').dataset.items);

    function openItem(card) {
        var h = items[card.dataset.historyIndex];
        if (!h) return;
        window.ZooFactsheet.open({ class: h.animal, confidence: h.confidence, image: h.image_url || null });
    }

    document.querySelectorAll('[data-history-index]').forEach(function (card) {
        card.addEventListener('click', function () { openItem(card); });
        card.addEventListener('keydown', function (e) {
            if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); openItem(card); }
        });
    });
})();
</script>
@endpush