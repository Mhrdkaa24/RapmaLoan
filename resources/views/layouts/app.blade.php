<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sistem peminjaman alat Rapma FM UMS 107.5 FM — lihat katalog, cek ketersediaan, dan ajukan peminjaman dengan mudah.">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - Rapma FM</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        {{-- Fallback pengembangan bila aset Vite belum dibuild (npm install && npm run build). --}}
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    @endif
    <style>
        body { font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; }
    </style>
</head>
<body class="flex min-h-screen flex-col bg-gradient-to-b from-[#F1F8F2] via-[#F7FAF7] to-[#FFFDF7] pb-20 text-[#141816] antialiased md:pb-0">
    <x-navbar />

    <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
        @if ($errors->any())
            <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                @if ($errors->count() === 1)
                    {{ $errors->first() }}
                @else
                    <p class="font-semibold">Mohon periksa kembali input berikut:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        @if (session('status'))
            <div role="status" class="mb-5 rounded-2xl border border-[#0B5D2E]/20 bg-[#DDF08A]/50 px-4 py-3 text-sm font-medium text-[#141816]">
                {{ session('status') }}
            </div>
        @endif

        @if (session('success'))
            <div role="status" class="mb-5 rounded-2xl border border-[#0B5D2E]/20 bg-[#DDF08A]/50 px-4 py-3 text-sm font-medium text-[#141816]">
                {{ session('success') }}
            </div>
        @endif

        @auth
            @if (! auth()->user()->hasVerifiedEmail() && ! request()->routeIs('verification.*'))
                <div role="alert" class="mb-5 flex flex-col justify-between gap-3 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center">
                    <p>Email Anda <strong>belum terverifikasi</strong>. Verifikasi diperlukan untuk mengajukan peminjaman.</p>
                    <a href="{{ route('verification.notice') }}" class="w-fit shrink-0 rounded-full bg-amber-900 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-800">Verifikasi Email</a>
                </div>
            @endif
            @if (auth()->user()->must_change_password && ! request()->routeIs('password.force*'))
                <div role="alert" class="mb-5 rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    Anda wajib mengganti password awal. <a href="{{ route('password.force') }}" class="font-semibold underline">Ganti password sekarang</a>.
                </div>
            @endif
        @endauth

        @yield('content')
    </main>

    <footer class="mt-10 border-t border-slate-200/80 bg-white/80">
        <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-3 px-4 py-6 text-xs text-slate-600 sm:flex-row sm:px-6">
            <div class="flex items-center gap-2.5">
                <img src="{{ asset('images/logo-rapma.webp') }}" width="28" height="28" alt="Logo Rapma FM"
                    loading="lazy" decoding="async" class="h-7 w-7 rounded-full object-cover">
                <span>&copy; {{ date('Y') }} Rapma FM &mdash; Peminjaman Alat</span>
            </div>
            <div class="flex items-center gap-5 font-medium">
                @unless (auth()->check() && auth()->user()->isAdmin())
                    <a href="{{ route('beranda') }}" class="hover:text-[#0B5D2E]">Beranda</a>
                @endunless
                <a href="{{ route('katalog') }}" class="hover:text-[#0B5D2E]">Katalog</a>
                @auth
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('panel.akun.show') }}" class="hover:text-[#0B5D2E]">Akun Saya</a>
                    @else
                        <a href="{{ route('profil.show') }}" class="hover:text-[#0B5D2E]">Profil</a>
                    @endif
                @else
                    <a href="{{ route('masuk') }}" class="hover:text-[#0B5D2E]">Masuk</a>
                @endauth
            </div>
        </div>
    </footer>

    <x-bottom-nav />

    <script>
        document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
            button.addEventListener('click', function () {
                const input = document.getElementById(this.dataset.togglePassword);
                if (!input) return;
                const isPassword = input.type === 'password';
                input.type = isPassword ? 'text' : 'password';
                this.textContent = isPassword ? 'Sembunyikan' : 'Lihat';
                this.setAttribute('aria-pressed', String(isPassword));
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
