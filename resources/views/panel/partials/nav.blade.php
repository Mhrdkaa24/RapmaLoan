<div class="mb-6 space-y-4">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-amber-600">Panel Admin</p>
            <h1 class="text-2xl font-bold text-slate-900">{{ $title ?? 'Kelola Data' }}</h1>
        </div>
        @isset($actionUrl, $actionLabel)
            <a href="{{ $actionUrl }}"
                class="inline-flex w-fit items-center gap-1.5 rounded-lg bg-amber-400 px-4 py-2 text-sm font-semibold text-slate-900 transition hover:bg-amber-300">
                <span>+</span>
                <span>{{ $actionLabel }}</span>
            </a>
        @endisset
    </div>

    <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3 text-sm">
        <a href="{{ route('panel.barang.index') }}"
            class="rounded-lg px-3.5 py-2 font-medium transition {{ request()->routeIs('panel.barang.*') ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
            Barang
        </a>
        <a href="{{ route('panel.kategori.index') }}"
            class="rounded-lg px-3.5 py-2 font-medium transition {{ request()->routeIs('panel.kategori.*') ? 'bg-slate-900 text-white' : 'bg-white text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
            Kategori
        </a>
        <span class="cursor-not-allowed rounded-lg bg-slate-100 px-3.5 py-2 text-slate-400" title="Belum tersedia">
            Peminjaman (Segera)
        </span>
        <span class="cursor-not-allowed rounded-lg bg-slate-100 px-3.5 py-2 text-slate-400" title="Belum tersedia">
            User (Segera)
        </span>
    </div>

    <div id="panel-feedback" class="hidden rounded-xl border px-4 py-3 text-sm"></div>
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
                    box.className = 'rounded-xl border px-4 py-3 text-sm ' + (
                        type === 'error'
                            ? 'border-red-200 bg-red-50 text-red-800'
                            : 'border-emerald-200 bg-emerald-50 text-emerald-800'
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
                        input.classList.add('border-slate-300');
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
                            input.classList.remove('border-slate-300');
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
                    if (payload !== null) {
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
