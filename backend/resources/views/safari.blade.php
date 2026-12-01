@extends('layouts.app')

@section('title', 'Zoo Digital Safari')

@section('content')
@php
    // Fallback agar view tetap bisa dibuka walau controller belum mengirim data.
    $animals  = $animals  ?? [];
    $total    = $total    ?? count($animals);
    $unlocked = $unlocked ?? count(array_filter($animals, fn ($a) => !empty($a['unlocked'])));
    $percent  = $percent  ?? ($total > 0 ? (int) round($unlocked / $total * 100) : 0);

    $radius = 52;
    $circ   = 2 * M_PI * $radius;
    $offset = $circ * (1 - $percent / 100);
@endphp

{{-- ===== HEADER PROGRES ===== --}}
<section class="overflow-hidden rounded-2xl bg-forest p-6 text-white sm:p-10">
    <div class="flex flex-col items-center gap-8 sm:flex-row sm:justify-between">
        <div class="text-center sm:text-left">
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-200/70">Zoo Digital Safari</p>
            <h1 class="mt-3 font-extrabold tracking-tight text-4xl leading-[1.05] text-white sm:text-5xl">Koleksi Lencana Safari</h1>
            <p class="mt-4 max-w-md leading-relaxed text-emerald-50/80">Temukan dan pindai semua satwa di kebun binatang untuk membuka lencana digitalmu.</p>

            <div class="mt-5 inline-flex items-center gap-2 rounded-md border border-white/25 px-3.5 py-2 text-sm font-semibold">
                <i class="fa-solid fa-star text-amber-400" aria-hidden="true"></i> {{ $unlocked }}/{{ $total }} Satwa ditemukan
            </div>

            <div class="mt-5 max-w-xs sm:max-w-sm">
                <div class="h-2 overflow-hidden rounded-full bg-white/20">
                    <div class="h-full rounded-full bg-paper transition-all duration-700" @style(["width: {$percent}%"])></div>
                </div>
            </div>
        </div>

        <div class="relative grid h-36 w-36 shrink-0 place-items-center">
            <svg class="-rotate-90" width="144" height="144" viewBox="0 0 120 120" aria-hidden="true">
                <circle cx="60" cy="60" r="{{ $radius }}" fill="none" stroke="rgba(255,255,255,.2)" stroke-width="8"/>
                <circle cx="60" cy="60" r="{{ $radius }}" fill="none" stroke="#FAF9F6" stroke-width="8" stroke-linecap="round"
                        stroke-dasharray="{{ $circ }}" stroke-dashoffset="{{ $offset }}"/>
            </svg>
            <div class="absolute text-center">
                <div class="font-extrabold tracking-tight text-4xl leading-none">{{ $percent }}<span class="text-xl">%</span></div>
                <div class="mt-1 text-[11px] font-semibold uppercase tracking-widest text-emerald-100/70">Terbuka</div>
            </div>
        </div>
    </div>
</section>

{{-- ===== GRID LENCANA ===== --}}
<section class="mt-10">
    <h2 class="font-extrabold tracking-tight text-2xl text-stone-900">Katalog Lencana</h2>

    @if (count($animals) === 0)
        <div class="mt-4 rounded-xl border border-dashed border-stone-300 bg-white p-10 text-center text-stone-500">
            Belum ada data lencana.
        </div>
    @else
        <div class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-5">
            @foreach ($animals as $a)
                @php
                    $isOpen = !empty($a['unlocked']);
                @endphp

                @if ($isOpen)
                    {{-- Badge TERBUKA --}}
                    <article class="group flex flex-col items-center rounded-xl border border-stone-200 bg-white p-4 text-center transition hover:border-stone-900">
                        <div class="relative grid h-24 w-24 place-items-center rounded-full bg-stone-100 text-5xl ring-1 ring-stone-300">
                            @include('partials.animal-icon', [
                                'key' => $a['key'],
                                'class' => 'h-20 w-20',
                            ])
                            <span class="absolute -bottom-1 -right-1 grid h-8 w-8 place-items-center rounded-full bg-forest text-sm font-bold text-white ring-2 ring-white"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                        </div>
                        <h3 class="mt-4 font-extrabold tracking-tight text-xl leading-none text-stone-900">{{ $a['name'] }}</h3>
                        <p class="mt-1 text-xs text-stone-500">{{ $a['en'] }}</p>
                        <p class="mt-3 rounded-md border border-stone-200 bg-stone-50 px-2.5 py-1 text-[11px] font-semibold text-stone-700">
                            Didapat {{ \Carbon\Carbon::parse($a['unlocked_at'])->locale('id')->translatedFormat('d M Y') }}
                        </p>
                    </article>
                @else
                    {{-- Badge TERKUNCI --}}
                    <article class="flex flex-col items-center rounded-xl border border-dashed border-stone-300 bg-stone-100/70 p-4 text-center" aria-label="{{ $a['name'] }} terkunci">
                        <div class="relative grid h-24 w-24 place-items-center rounded-full bg-stone-200 ring-1 ring-stone-300">
                            @include('partials.animal-icon',[
                                'key' => $a['key'],
                                'class' => 'h-20 w-20 grayscale opacity-40',
                            ])
                            <span class="absolute inset-0 grid place-items-center rounded-full bg-stone-400/30">
                                <svg class="h-9 w-9 text-stone-600" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a5 5 0 00-5 5v3H6a2 2 0 00-2 2v8a2 2 0 002 2h12a2 2 0 002-2v-8a2 2 0 00-2-2h-1V7a5 5 0 00-5-5zm-3 8V7a3 3 0 116 0v3H9z"/></svg>
                            </span>
                        </div>
                        <h3 class="mt-4 font-extrabold tracking-tight text-xl leading-none text-stone-500">{{ $a['name'] }}</h3>
                        <p class="mt-1 text-xs text-stone-400">{{ $a['en'] }}</p>
                        <p class="mt-3 rounded-md border border-stone-300 px-2.5 py-1 text-[11px] font-semibold text-stone-500"><i class="fa-solid fa-lock mr-1" aria-hidden="true"></i> Belum ditemukan</p>
                    </article>
                @endif
            @endforeach
        </div>
    @endif
</section>

{{-- ===== CTA ===== --}}
<section class="mt-10 flex flex-col items-center justify-between gap-4 rounded-xl border border-stone-200 border-l-2 border-l-amber-700 bg-white p-5 text-center sm:flex-row sm:text-left">
    <div>
        <p class="font-extrabold tracking-tight text-xl text-stone-900">
            @if ($unlocked >= $total && $total > 0)
                <i class="fa-solid fa-trophy mr-1 text-amber-700" aria-hidden="true"></i> Selamat! Semua lencana sudah terkumpul.
            @else
                Masih ada {{ max(0, $total - $unlocked) }} satwa lagi yang menunggu!
            @endif
        </p>
        <p class="mt-1 text-sm text-stone-600">Pindai satwa di sekitarmu untuk membuka lencana berikutnya.</p>
    </div>
    <a href="{{ url('/') }}" class="shrink-0 rounded-lg bg-forest px-5 py-3 text-sm font-semibold text-white hover:bg-forest-dark"><i class="fa-solid fa-camera mr-1" aria-hidden="true"></i> Mulai Pindai</a>
</section>
@endsection