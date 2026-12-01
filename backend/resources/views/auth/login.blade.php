@extends('layouts.app')

@section('title', 'Login')

@section('content')
<div class="mx-auto grid max-w-5xl items-stretch overflow-hidden rounded-2xl border border-stone-200 bg-white lg:grid-cols-2">

    {{-- Panel editorial (desktop) --}}
    <aside class="relative hidden flex-col justify-between bg-stone-900 p-10 text-stone-100 lg:flex">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-stone-400">Selamat datang kembali</p>
            <h2 class="mt-4 font-extrabold tracking-tight text-4xl leading-[1.05] text-white">Lanjutkan petualangan safari digitalmu</h2>
            <p class="mt-5 max-w-sm leading-relaxed text-stone-400">Masuk untuk menyimpan riwayat deteksi dan melanjutkan koleksi lencana satwamu.</p>
        </div>
        <div class="mt-10 border-t border-stone-700 pt-6" aria-hidden="true">
            <div class="flex gap-3">
                @foreach (['elephant', 'giraffe', 'zebra', 'tiger', 'rhinoceros'] as $k)
                    @include('partials.animal-icon', ['key' => $k, 'class' => 'h-12 w-12'])
                @endforeach
            </div>
            <p class="mt-4 text-xs font-semibold uppercase tracking-widest text-stone-500">Lima satwa menunggu koleksimu</p>
        </div>
    </aside>

    {{-- Form --}}
    <section class="p-6 sm:p-10">
        <h1 class="font-extrabold tracking-tight text-3xl leading-none text-stone-900 sm:text-4xl">Masuk ke ZooLens</h1>
        <p class="mt-3 text-sm text-stone-500">Belum punya akun? <a href="{{ url('/register') }}" class="font-semibold text-forest underline underline-offset-2 hover:text-forest-dark">Daftar sekarang</a></p>

        @if ($errors->any())
            <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <p class="font-semibold">Login gagal</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form id="loginForm" method="POST" action="{{ url('/login') }}" class="mt-8 space-y-5" novalidate>
            @csrf

            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-widest text-stone-600">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                       placeholder="nama@email.com"
                       class="mt-2 w-full rounded-lg border bg-white px-4 py-3 text-sm outline-none transition focus:ring-2
                              {{ $errors->has('email') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-stone-300 focus:border-forest focus:ring-forest/20' }}">
                @error('email')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <label for="password" class="block text-xs font-semibold uppercase tracking-widest text-stone-600">Password</label>
                </div>
                <div class="relative mt-2">
                    <input id="password" name="password" type="password" required autocomplete="current-password"
                           placeholder="Masukkan password"
                           class="w-full rounded-lg border bg-white px-4 py-3 pr-12 text-sm outline-none transition focus:ring-2
                                  {{ $errors->has('password') ? 'border-red-400 focus:border-red-500 focus:ring-red-100' : 'border-stone-300 focus:border-forest focus:ring-forest/20' }}">
                    <button type="button" data-toggle-password="password" aria-label="Tampilkan password"
                            class="absolute inset-y-0 right-0 grid w-12 place-items-center text-stone-400 hover:text-stone-800"><i class="fa-solid fa-eye" aria-hidden="true"></i></button>
                </div>
                @error('password')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <button id="submitBtn" type="submit"
                    class="w-full rounded-lg bg-forest px-4 py-3 text-sm font-semibold text-white transition hover:bg-forest-dark active:scale-[.99] disabled:cursor-not-allowed disabled:opacity-60">
                Masuk
            </button>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    // Tampilkan / sembunyikan password
    document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.dataset.togglePassword);
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.innerHTML = '<i class="fa-solid ' + (show ? 'fa-eye-slash' : 'fa-eye') + '" aria-hidden="true"></i>';
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
        });
    });

    // Cegah submit ganda
    var form = document.getElementById('loginForm');
    var btn = document.getElementById('submitBtn');
    form.addEventListener('submit', function (e) {
        if (!form.email.value.trim() || !form.password.value) {
            e.preventDefault();
            (form.email.value.trim() ? form.password : form.email).focus();
            return;
        }
        btn.disabled = true;
        btn.textContent = 'Memproses…';
    });
})();
</script>
@endpush