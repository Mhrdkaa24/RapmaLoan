@php($isAdmin = auth()->check() && auth()->user()->isAdmin())

<nav aria-label="Navigasi bawah mobile"
    class="fixed inset-x-0 bottom-0 z-40 border-t border-slate-200 bg-white/95 px-2 py-1.5 backdrop-blur-md md:hidden">
    <div class="mx-auto flex max-w-md items-center justify-around gap-1">
        @unless ($isAdmin)
            <a href="{{ route('beranda') }}"
                aria-current="{{ request()->routeIs('beranda') ? 'page' : 'false' }}"
                class="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-0.5 rounded-2xl px-2 py-1 text-[11px] font-semibold transition {{ request()->routeIs('beranda') ? 'bg-[#DDF08A]/70 text-[#141816]' : 'text-slate-600' }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1v-9.5Z" />
                </svg>
                <span>Beranda</span>
            </a>
        @endunless

        <a href="{{ route('katalog') }}"
            aria-current="{{ request()->routeIs('katalog', 'detail', 'pinjam') ? 'page' : 'false' }}"
            class="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-0.5 rounded-2xl px-2 py-1 text-[11px] font-semibold transition {{ request()->routeIs('katalog', 'detail', 'pinjam') ? 'bg-[#DDF08A]/70 text-[#141816]' : 'text-slate-600' }}">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <rect x="3" y="3" width="7" height="7" rx="1.5" />
                <rect x="14" y="3" width="7" height="7" rx="1.5" />
                <rect x="3" y="14" width="7" height="7" rx="1.5" />
                <rect x="14" y="14" width="7" height="7" rx="1.5" />
            </svg>
            <span>Katalog</span>
        </a>

        @auth
            @if ($isAdmin)
                <a href="{{ route('panel.index') }}"
                    aria-current="{{ request()->routeIs('panel.*') && ! request()->routeIs('panel.akun.*') ? 'page' : 'false' }}"
                    class="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-0.5 rounded-2xl px-2 py-1 text-[11px] font-semibold transition {{ request()->routeIs('panel.*') && ! request()->routeIs('panel.akun.*') ? 'bg-[#0B5D2E] text-white' : 'text-[#0B5D2E]' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 1 0 0 4m0-4a2 2 0 1 1 0 4m-6 8a2 2 0 1 0 0-4m0 4a2 2 0 1 1 0-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 1 0 0-4m0 4a2 2 0 1 1 0-4m0 4v2m0-6V4" />
                    </svg>
                    <span>Admin</span>
                </a>

                <a href="{{ route('panel.akun.show') }}"
                    aria-current="{{ request()->routeIs('panel.akun.*') ? 'page' : 'false' }}"
                    class="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-0.5 rounded-2xl px-2 py-1 text-[11px] font-semibold transition {{ request()->routeIs('panel.akun.*') ? 'bg-[#DDF08A]/70 text-[#141816]' : 'text-slate-600' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                    <span>Akun</span>
                </a>
            @else
                <a href="{{ route('profil.show') }}"
                    aria-current="{{ request()->routeIs('profil.*') ? 'page' : 'false' }}"
                    class="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-0.5 rounded-2xl px-2 py-1 text-[11px] font-semibold transition {{ request()->routeIs('profil.*') ? 'bg-[#DDF08A]/70 text-[#141816]' : 'text-slate-600' }}">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2" />
                        <circle cx="12" cy="7" r="4" />
                    </svg>
                    <span>Profil</span>
                </a>
            @endif
        @else
            <a href="{{ route('masuk') }}"
                aria-current="{{ request()->routeIs('masuk', 'daftar') ? 'page' : 'false' }}"
                class="flex min-h-[48px] flex-1 flex-col items-center justify-center gap-0.5 rounded-2xl px-2 py-1 text-[11px] font-semibold transition {{ request()->routeIs('masuk', 'daftar') ? 'bg-[#DDF08A]/70 text-[#141816]' : 'text-slate-600' }}">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4" />
                    <polyline points="10 17 15 12 10 7" />
                    <line x1="15" x2="3" y1="12" y2="12" />
                </svg>
                <span>Masuk</span>
            </a>
        @endauth
    </div>
</nav>
