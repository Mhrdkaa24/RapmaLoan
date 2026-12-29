<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title') - Rapma FM</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-800">
    <nav class="sticky top-0 z-30 bg-slate-900 text-white shadow-sm">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-4 py-3.5">
            <a href="{{ route('beranda') }}" class="flex items-center gap-2 text-base font-bold tracking-tight">
                <span>📻</span>
                <span>Rapma FM</span>
            </a>

            <div class="hidden items-center gap-5 text-sm sm:flex">
                <a href="{{ route('katalog') }}"
                    class="{{ request()->routeIs('katalog', 'detail', 'pinjam') ? 'font-semibold text-amber-400' : 'text-slate-200 hover:text-white' }}">
                    Katalog
                </a>
                @auth
                    <a href="{{ route('profil.show') }}"
                        class="{{ request()->routeIs('profil.*') ? 'font-semibold text-amber-400' : 'text-slate-200 hover:text-white' }}">
                        Profil
                    </a>
                    @if (in_array(auth()->user()->role, ['admin', 'developer'], true))
                        <a href="{{ route('panel.barang.index') }}"
                            class="{{ request()->routeIs('panel.*') ? 'font-semibold text-amber-400' : 'text-slate-200 hover:text-white' }}">
                            Panel Admin
                        </a>
                        <span class="rounded-full bg-amber-400/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300">
                            {{ ucfirst(auth()->user()->role) }}
                        </span>
                    @endif
                    <span class="text-slate-400">|</span>
                    <span class="max-w-[160px] truncate text-slate-300" title="{{ auth()->user()->name }}">
                        Hai, {{ auth()->user()->name }}
                    </span>
                    <form method="POST" action="{{ route('keluar') }}">
                        @csrf
                        <button type="submit"
                            class="cursor-pointer rounded-lg bg-amber-400 px-3.5 py-1.5 font-semibold text-slate-900 transition hover:bg-amber-300">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('daftar') }}"
                        class="{{ request()->routeIs('daftar') ? 'font-semibold text-amber-400' : 'text-slate-200 hover:text-white' }}">
                        Daftar
                    </a>
                    <a href="{{ route('masuk') }}"
                        class="rounded-lg bg-amber-400 px-3.5 py-1.5 font-semibold text-slate-900 transition hover:bg-amber-300">
                        Masuk
                    </a>
                @endauth
            </div>

            <button type="button" id="nav-toggle" aria-expanded="false" aria-controls="mobile-menu" aria-label="Buka menu navigasi"
                class="inline-flex items-center justify-center rounded-lg p-2 text-slate-200 hover:bg-slate-800 hover:text-white sm:hidden">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                </svg>
            </button>
        </div>

        <div id="mobile-menu" class="hidden border-t border-slate-800 bg-slate-900 px-4 py-3 text-sm sm:hidden">
            <div class="flex flex-col gap-3">
                <a href="{{ route('katalog') }}"
                    class="{{ request()->routeIs('katalog', 'detail', 'pinjam') ? 'font-semibold text-amber-400' : 'text-slate-200 hover:text-white' }}">
                    Katalog
                </a>
                @auth
                    <a href="{{ route('profil.show') }}"
                        class="{{ request()->routeIs('profil.*') ? 'font-semibold text-amber-400' : 'text-slate-200 hover:text-white' }}">
                        Profil ({{ auth()->user()->name }})
                    </a>
                    @if (in_array(auth()->user()->role, ['admin', 'developer'], true))
                        <a href="{{ route('panel.barang.index') }}"
                            class="{{ request()->routeIs('panel.*') ? 'font-semibold text-amber-400' : 'text-slate-200 hover:text-white' }}">
                            Panel Admin
                        </a>
                        <span class="w-fit rounded-full bg-amber-400/15 px-2.5 py-0.5 text-xs font-semibold text-amber-300">
                            Role: {{ ucfirst(auth()->user()->role) }}
                        </span>
                    @endif
                    <form method="POST" action="{{ route('keluar') }}" class="pt-1">
                        @csrf
                        <button type="submit"
                            class="w-full cursor-pointer rounded-lg bg-amber-400 px-3.5 py-2 text-center font-semibold text-slate-900 transition hover:bg-amber-300">
                            Keluar
                        </button>
                    </form>
                @else
                    <a href="{{ route('daftar') }}"
                        class="{{ request()->routeIs('daftar') ? 'font-semibold text-amber-400' : 'text-slate-200 hover:text-white' }}">
                        Daftar
                    </a>
                    <a href="{{ route('masuk') }}"
                        class="rounded-lg bg-amber-400 px-3.5 py-2 text-center font-semibold text-slate-900 transition hover:bg-amber-300">
                        Masuk
                    </a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="mx-auto w-full max-w-5xl flex-1 px-4 py-6">
        @if ($errors->any())
            <div role="alert" class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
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
            <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('status') }}
            </div>
        @endif

        @if (session('success'))
            <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                {{ session('success') }}
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="mt-8 border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl flex-col items-center justify-between gap-2 px-4 py-5 text-xs text-slate-500 sm:flex-row">
            <p>&copy; {{ date('Y') }} Rapma FM &mdash; Sistem Peminjaman Alat</p>
            <div class="flex items-center gap-4">
                <a href="{{ route('beranda') }}" class="hover:text-slate-900">Beranda</a>
                <a href="{{ route('katalog') }}" class="hover:text-slate-900">Katalog</a>
                @auth
                    <a href="{{ route('profil.show') }}" class="hover:text-slate-900">Profil</a>
                @else
                    <a href="{{ route('masuk') }}" class="hover:text-slate-900">Masuk</a>
                @endauth
            </div>
        </div>
    </footer>

    <script>
        document.getElementById('nav-toggle')?.addEventListener('click', function () {
            const menu = document.getElementById('mobile-menu');
            if (!menu) return;
            const expanded = this.getAttribute('aria-expanded') === 'true';
            this.setAttribute('aria-expanded', String(!expanded));
            menu.classList.toggle('hidden');
        });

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
