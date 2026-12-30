@php
    $isAdmin = auth()->check() && auth()->user()->isAdmin();
    $brandUrl = $isAdmin ? route('panel.index') : route('beranda');
    $unreadCount = auth()->check() ? auth()->user()->unreadNotifications()->count() : 0;
@endphp

<header class="sticky top-0 z-30 hidden border-b border-slate-200/80 bg-white/90 backdrop-blur-md md:block">
    <nav aria-label="Navigasi utama" class="mx-auto flex max-w-6xl items-center justify-between gap-6 px-6 py-3.5">
        <a href="{{ $brandUrl }}"
            class="flex items-center gap-3 rounded-full pr-2 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E]">
            <img src="{{ asset('images/logo-rapma.webp') . '?v=2' }}" width="40" height="40" alt="Logo Rapma FM"
                decoding="async" fetchpriority="high" class="h-10 w-10 shrink-0 rounded-full object-cover shadow-xs">
            <div class="leading-tight">
                <span class="block text-sm font-extrabold tracking-tight text-[#141816]">Rapma FM</span>
                <span class="block text-[11px] font-medium text-[#0B5D2E]">Peminjaman Alat</span>
            </div>
        </a>

        <div class="flex items-center gap-2 text-sm font-semibold">
            @unless ($isAdmin)
                <a href="{{ route('beranda') }}"
                    class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('beranda') ? 'bg-[#DDF08A] text-[#141816]' : 'text-slate-700 hover:bg-slate-100' }}">
                    Beranda
                </a>
            @endunless
            <a href="{{ route('katalog') }}"
                class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('katalog', 'detail', 'pinjam') ? 'bg-[#DDF08A] text-[#141816]' : 'text-slate-700 hover:bg-slate-100' }}">
                Katalog
            </a>
            @auth
                @if ($isAdmin)
                    <a href="{{ route('panel.index') }}"
                        class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.*') && ! request()->routeIs('panel.akun.*') ? 'bg-[#0B5D2E] text-white' : 'text-[#0B5D2E] hover:bg-[#0B5D2E]/10' }}">
                        Panel Admin
                    </a>
                    <a href="{{ route('panel.akun.show') }}"
                        class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.akun.*') ? 'bg-[#DDF08A] text-[#141816]' : 'text-slate-700 hover:bg-slate-100' }}">
                        Akun Saya
                    </a>
                    <a href="{{ route('keamanan.sesi.index') }}"
                        class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('keamanan.*') ? 'bg-[#DDF08A] text-[#141816]' : 'text-slate-700 hover:bg-slate-100' }}">
                        Keamanan
                    </a>
                @else
                    <a href="{{ route('profil.show') }}"
                        class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('profil.*') ? 'bg-[#DDF08A] text-[#141816]' : 'text-slate-700 hover:bg-slate-100' }}">
                        Profil
                    </a>
                    <a href="{{ route('keamanan.sesi.index') }}"
                        class="rounded-full px-4 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('keamanan.*') ? 'bg-[#DDF08A] text-[#141816]' : 'text-slate-700 hover:bg-slate-100' }}">
                        Keamanan
                    </a>
                @endif
            @endauth
        </div>

        <div class="flex items-center gap-3 text-sm">
            @auth
                <a href="{{ route('notifikasi.index') }}"
                    class="relative inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600 transition hover:border-[#0B5D2E] hover:text-[#0B5D2E]"
                    aria-label="Notifikasi{{ $unreadCount > 0 ? ' ('.$unreadCount.' belum dibaca)' : '' }}"
                    title="Notifikasi">
                    <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0m6 0H9" />
                    </svg>
                    @if ($unreadCount > 0)
                        <span class="absolute -right-1 -top-1 flex h-4.5 min-w-[18px] items-center justify-center rounded-full bg-red-600 px-1 text-[10px] font-bold leading-none text-white">
                            {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                        </span>
                    @endif
                </a>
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
    <a href="{{ $brandUrl }}" class="flex items-center gap-2.5">
        <img src="{{ asset('images/logo-rapma.webp') . '?v=2' }}" width="36" height="36" alt="Logo Rapma FM"
            decoding="async" fetchpriority="high" class="h-9 w-9 shrink-0 rounded-full object-cover">
        <div class="leading-tight">
            <span class="block text-sm font-extrabold text-[#141816]">Rapma FM</span>
            <span class="block text-[11px] font-medium text-[#0B5D2E]">Peminjaman Alat</span>
        </div>
    </a>
    @auth
        <div class="flex items-center gap-2">
            <a href="{{ route('notifikasi.index') }}"
                class="relative inline-flex h-8 w-8 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-600"
                aria-label="Notifikasi{{ $unreadCount > 0 ? ' ('.$unreadCount.' belum dibaca)' : '' }}">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0m6 0H9" />
                </svg>
                @if ($unreadCount > 0)
                    <span class="absolute -right-1 -top-1 flex h-4 min-w-[16px] items-center justify-center rounded-full bg-red-600 px-1 text-[9px] font-bold leading-none text-white">
                        {{ $unreadCount > 99 ? '99+' : $unreadCount }}
                    </span>
                @endif
            </a>
            <form method="POST" action="{{ route('keluar') }}">
                @csrf
                <button type="submit"
                    class="cursor-pointer rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-[#141816] hover:bg-slate-100">
                    Keluar
                </button>
            </form>
        </div>
    @else
        <x-button :href="route('masuk')" size="sm" variant="brand">Masuk</x-button>
    @endauth
</header>
