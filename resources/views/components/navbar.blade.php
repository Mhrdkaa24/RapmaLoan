<header class="sticky top-0 z-30 hidden border-b border-slate-200/80 bg-white/90 backdrop-blur-md md:block">
    <nav aria-label="Navigasi utama" class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-6 py-3.5">
        <a href="{{ route('beranda') }}"
            class="flex items-center gap-3 rounded-full pr-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E]">
            <img src="{{ asset('images/logo-rapma.webp') }}" width="40" height="40" alt="Logo Rapma FM"
                decoding="async" fetchpriority="high" class="h-10 w-10 shrink-0 rounded-full object-cover shadow-xs">
            <div class="leading-tight">
                <span class="block text-sm font-extrabold tracking-tight text-[#141816]">Rapma FM</span>
                <span class="block text-[11px] font-medium text-[#0B5D2E]">Peminjaman Alat</span>
            </div>
        </a>

        <div class="flex items-center gap-2 text-sm font-semibold">
            <a href="{{ route('beranda') }}"
                class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('beranda') ? 'bg-[#DDF08A] text-[#141816]' : 'text-slate-700 hover:bg-slate-100' }}">
                Beranda
            </a>
            <a href="{{ route('katalog') }}"
                class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('katalog', 'detail', 'pinjam') ? 'bg-[#DDF08A] text-[#141816]' : 'text-slate-700 hover:bg-slate-100' }}">
                Katalog
            </a>
            @auth
                <a href="{{ route('profil.show') }}"
                    class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('profil.*') ? 'bg-[#DDF08A] text-[#141816]' : 'text-slate-700 hover:bg-slate-100' }}">
                    Profil
                </a>
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('panel.barang.index') }}"
                        class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.*') ? 'bg-[#0B5D2E] text-white' : 'text-[#0B5D2E] hover:bg-[#0B5D2E]/10' }}">
                        Panel Admin
                    </a>
                @endif
            @endauth
        </div>

        <div class="flex items-center gap-3 text-sm">
            @auth
                <span class="max-w-[170px] truncate text-xs font-medium text-slate-600" title="{{ auth()->user()->name }}">
                    Hai, {{ auth()->user()->name }}
                </span>
                <form method="POST" action="{{ route('keluar') }}">
                    @csrf
                    <x-button type="submit" size="sm" variant="primary">Keluar</x-button>
                </form>
            @else
                <x-button :href="route('daftar')" size="sm" variant="outline">Daftar</x-button>
                <x-button :href="route('masuk')" size="sm" variant="brand">Masuk</x-button>
            @endauth
        </div>
    </nav>
</header>

<header class="sticky top-0 z-30 flex items-center justify-between border-b border-slate-200/80 bg-white/95 px-4 py-3 backdrop-blur-md md:hidden">
    <a href="{{ route('beranda') }}" class="flex items-center gap-2.5">
        <img src="{{ asset('images/logo-rapma.webp') }}" width="36" height="36" alt="Logo Rapma FM"
            decoding="async" fetchpriority="high" class="h-9 w-9 shrink-0 rounded-full object-cover">
        <div class="leading-tight">
            <span class="block text-sm font-extrabold text-[#141816]">Rapma FM</span>
            <span class="block text-[11px] font-medium text-[#0B5D2E]">Peminjaman Alat</span>
        </div>
    </a>
    @auth
        <form method="POST" action="{{ route('keluar') }}">
            @csrf
            <button type="submit"
                class="cursor-pointer rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-[#141816] hover:bg-slate-100">
                Keluar
            </button>
        </form>
    @else
        <x-button :href="route('masuk')" size="sm" variant="brand">Masuk</x-button>
    @endauth
</header>
