<div class="mb-6 space-y-4">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <span class="inline-block rounded-full bg-[#DDF08A] px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#141816]">
                Panel Admin
            </span>
            <h1 class="mt-2 text-left text-2xl font-extrabold tracking-tight text-[#141816] sm:text-3xl">
                {{ $title ?? 'Kelola Data' }}
            </h1>
        </div>
        @isset($actionUrl, $actionLabel)
            <x-button :href="$actionUrl" variant="brand" size="md" class="w-fit">
                <span aria-hidden="true">+</span>
                <span>{{ $actionLabel }}</span>
            </x-button>
        @endisset
    </div>

    <div class="flex flex-wrap gap-2 border-b border-slate-200/80 pb-4 text-sm">
        <a href="{{ route('panel.index') }}"
            class="rounded-full px-4 py-2 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.index') ? 'bg-[#141816] text-white shadow-sm' : 'border border-slate-200 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]' }}">
            Dashboard
        </a>
        <a href="{{ route('panel.barang.index') }}"
            class="rounded-full px-4 py-2 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.barang.*') ? 'bg-[#141816] text-white shadow-sm' : 'border border-slate-200 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]' }}">
            Barang
        </a>
        <a href="{{ route('panel.stok.index') }}"
            class="rounded-full px-4 py-2 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.stok.*') ? 'bg-[#141816] text-white shadow-sm' : 'border border-slate-200 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]' }}">
            Riwayat Stok
        </a>
        <a href="{{ route('panel.kategori.index') }}"
            class="rounded-full px-4 py-2 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.kategori.*') ? 'bg-[#141816] text-white shadow-sm' : 'border border-slate-200 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]' }}">
            Kategori
        </a>
        <a href="{{ route('panel.peminjaman.index') }}"
            class="rounded-full px-4 py-2 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.peminjaman.*') ? 'bg-[#141816] text-white shadow-sm' : 'border border-slate-200 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]' }}">
            Peminjaman
        </a>
        <a href="{{ route('panel.user.index') }}"
            class="rounded-full px-4 py-2 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.user.*') ? 'bg-[#141816] text-white shadow-sm' : 'border border-slate-200 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]' }}">
            User
        </a>
        <a href="{{ route('panel.log.index') }}"
            class="rounded-full px-4 py-2 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.log.*') ? 'bg-[#141816] text-white shadow-sm' : 'border border-slate-200 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]' }}">
            Log Aktivitas
        </a>
        <a href="{{ route('panel.akun.show') }}"
            class="rounded-full px-4 py-2 text-xs font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0B5D2E] {{ request()->routeIs('panel.akun.*') ? 'bg-[#141816] text-white shadow-sm' : 'border border-slate-200 bg-white text-[#141816] hover:border-[#0B5D2E] hover:bg-[#F1F8F2]' }}">
            Akun Saya
        </a>
    </div>

    <div id="panel-feedback" role="status" class="hidden rounded-2xl border px-4 py-3 text-sm font-medium"></div>
</div>

@once
    @push('scripts')
        <script>
            window.panelApi = {
                csrfToken: () => document.querySelector('meta[name="csrf-token"]')?.content || '',
                showFeedback(type, message) {
                    const box = document.getElementById('panel-feedback');
                    if (!box) return;
                    box.textContent = message;
                    box.className = 'rounded-2xl border px-4 py-3 text-sm font-medium ' + (
                        type === 'error'
                            ? 'border-red-200 bg-red-50 text-red-800'
                            : 'border-[#0B5D2E]/20 bg-[#DDF08A]/60 text-[#141816]'
                    );
                    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                },
                clearFieldErrors(form) {
                    form.querySelectorAll('[data-error-for]').forEach((el) => {
                        el.textContent = '';
                        el.classList.add('hidden');
                    });
                    form.querySelectorAll('[data-field]').forEach((input) => {
                        input.classList.remove('border-red-500', 'bg-red-50/40');
                        input.classList.add('border-slate-200');
                    });
                },
                showFieldErrors(form, errors) {
                    Object.entries(errors || {}).forEach(([field, messages]) => {
                        const errEl = form.querySelector(`[data-error-for="${field}"]`);
                        const input = form.querySelector(`[data-field="${field}"]`);
                        if (errEl) {
                            errEl.textContent = Array.isArray(messages) ? messages[0] : messages;
                            errEl.classList.remove('hidden');
                        }
                        if (input) {
                            input.classList.remove('border-slate-200');
                            input.classList.add('border-red-500', 'bg-red-50/40');
                        }
                    });
                },
                async request(url, method, payload = null) {
                    const options = {
                        method,
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': this.csrfToken(),
                        },
                        credentials: 'same-origin',
                    };
                    if (payload instanceof FormData) {
                        options.body = payload;
                    } else if (payload !== null) {
                        options.headers['Content-Type'] = 'application/json';
                        options.body = JSON.stringify(payload);
                    }
                    const res = await fetch(url, options);
                    const data = await res.json().catch(() => ({}));
                    return { ok: res.ok, status: res.status, data };
                }
            };

            const pendingMsg = sessionStorage.getItem('panel_flash_success');
            if (pendingMsg) {
                sessionStorage.removeItem('panel_flash_success');
                window.panelApi.showFeedback('success', pendingMsg);
            }
        </script>
    @endpush
@endonce
