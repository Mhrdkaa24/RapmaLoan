@extends('layouts.app')
@php($isEdit = $user !== null)
@php($isSelf = $isEdit && $user->id === auth()->id())
@section('title', $isEdit ? 'Edit User' : 'Tambah User')
@section('content')
    @include('panel.partials.nav', [
        'title' => $isEdit ? 'Edit User' : 'Tambah User',
    ])

    <div class="mx-auto max-w-xl rounded-3xl border border-slate-200/80 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-4">
            <p class="text-sm text-slate-600">
                {{ $isEdit ? 'Perbarui data akun, role, atau reset password user.' : 'Buat akun baru dan tentukan role-nya.' }}
            </p>
            <a href="{{ route('panel.user.index') }}" class="text-sm font-semibold text-[#0B5D2E] hover:underline">
                &larr; Kembali
            </a>
        </div>

        <form id="user-form" class="space-y-4">
            <div>
                <label for="name" class="block text-sm font-semibold text-[#141816]">Nama Lengkap</label>
                <input id="name" name="name" data-field="name" type="text" required maxlength="255"
                    value="{{ $user?->name }}" placeholder="Contoh: Budi Santoso"
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                <p data-error-for="name" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="email" class="block text-sm font-semibold text-[#141816]">Email</label>
                    <input id="email" name="email" data-field="email" type="email" required maxlength="255"
                        value="{{ $user?->email }}" placeholder="nama@email.com"
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                    <p data-error-for="email" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                </div>

                <div>
                    <label for="no_hp" class="block text-sm font-semibold text-[#141816]">Nomor WhatsApp</label>
                    <input id="no_hp" name="no_hp" data-field="no_hp" type="tel" maxlength="20" inputmode="tel"
                        value="{{ $user?->no_hp }}" placeholder="08xxxxxxxxxx"
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                    <p data-error-for="no_hp" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                </div>
            </div>

            <div>
                <label for="role" class="block text-sm font-semibold text-[#141816]">Role</label>
                <select id="role" name="role" data-field="role" @disabled($isSelf)
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15 disabled:cursor-not-allowed disabled:bg-slate-100">
                    @foreach (['peminjam' => 'Peminjam', 'admin' => 'Admin', 'developer' => 'Developer'] as $value => $label)
                        <option value="{{ $value }}" @selected(($user?->role ?? 'peminjam') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($isSelf)
                    <p class="mt-1.5 text-xs text-slate-500">Anda tidak dapat mengubah role akun sendiri.</p>
                @endif
                <p data-error-for="role" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
            </div>

            @unless ($isSelf)
                <div>
                    <label for="is_active" class="block text-sm font-semibold text-[#141816]">Status Akun</label>
                    <select id="is_active" name="is_active" data-field="is_active"
                        class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                        <option value="1" @selected(($user?->is_active ?? true))>Aktif</option>
                        <option value="0" @selected(! ($user?->is_active ?? true))>Nonaktif</option>
                    </select>
                    <p class="mt-1.5 text-xs text-slate-500">Menonaktifkan akun akan langsung mencabut semua sesi user tersebut.</p>
                    <p data-error-for="is_active" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
                </div>
            @endunless

            <div>
                <label for="password" class="block text-sm font-semibold text-[#141816]">
                    {{ $isEdit ? 'Password Baru (opsional)' : 'Password' }}
                </label>
                <input id="password" name="password" data-field="password" type="password" minlength="10"
                    autocomplete="new-password" placeholder="Minimal 10 karakter, huruf besar-kecil, angka, simbol" @required(! $isEdit)
                    class="mt-1.5 w-full rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm text-[#141816] placeholder:text-slate-400 transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
                <p class="mt-1.5 text-xs text-slate-500">
                    {{ $isEdit ? 'Kosongkan bila tidak ingin mengganti password. Bila diisi, user wajib mengganti lagi saat login.' : 'Minimal 10 karakter dengan huruf besar, huruf kecil, angka, dan simbol. User wajib mengganti saat login pertama.' }}
                </p>
                <p data-error-for="password" class="mt-1.5 hidden text-xs font-medium text-red-600"></p>
            </div>

            <div class="flex flex-col-reverse gap-3 pt-3 sm:flex-row sm:items-center sm:justify-end">
                <x-button :href="route('panel.user.index')" variant="outline" size="md" class="w-full sm:w-auto">
                    Batal
                </x-button>
                <x-button type="submit" id="submit-btn" variant="brand" size="md" class="w-full sm:w-auto">
                    {{ $isEdit ? 'Simpan Perubahan' : 'Tambah User' }}
                </x-button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('user-form')?.addEventListener('submit', async function (e) {
            e.preventDefault();
            const submitBtn = document.getElementById('submit-btn');
            const originalText = submitBtn.textContent;

            window.panelApi.clearFieldErrors(this);
            submitBtn.disabled = true;
            submitBtn.textContent = 'Menyimpan...';

            const payload = {
                name: this.name.value.trim(),
                email: this.email.value.trim(),
                no_hp: this.no_hp.value.trim() || null,
            };

            @unless ($isSelf)
                payload.role = this.role.value;
                payload.is_active = this.is_active.value === '1';
            @endunless

            if (this.password.value) {
                payload.password = this.password.value;
            }

            const url = @json($isEdit ? route('admin.user.update', $user->id) : route('admin.user.store'));
            const method = @json($isEdit ? 'PUT' : 'POST');

            const { ok, status, data } = await window.panelApi.request(url, method, payload);

            submitBtn.disabled = false;
            submitBtn.textContent = originalText;

            if (!ok) {
                if (status === 422 && data.errors) {
                    window.panelApi.showFieldErrors(this, data.errors);
                }
                window.panelApi.showFeedback('error', data.message || 'Gagal menyimpan data user.');
                return;
            }

            sessionStorage.setItem('panel_flash_success', data.message || 'Data user berhasil disimpan.');
            window.location.href = @json(route('panel.user.index'));
        });
    </script>
@endpush
