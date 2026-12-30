@extends('layouts.app')
@section('title', 'Kelola User')
@section('content')
    @include('panel.partials.nav', [
        'title' => 'Daftar User',
        'actionUrl' => route('panel.user.create'),
        'actionLabel' => 'Tambah User',
    ])

    @php
        $roleAktif = request('role');
        $roleList = [
            '' => 'Semua Role',
            'developer' => 'Developer',
            'admin' => 'Admin',
            'peminjam' => 'Peminjam',
        ];
    @endphp

    <form method="GET" action="{{ route('panel.user.index') }}" class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative flex-1">
            <label for="cari" class="sr-only">Cari user</label>
            <input id="cari" type="search" name="cari" value="{{ request('cari') }}"
                placeholder="Cari nama, email, atau nomor WhatsApp..."
                class="w-full rounded-full border border-slate-200 bg-white py-2.5 pl-5 pr-4 text-sm text-[#141816] placeholder:text-slate-400 shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
        </div>
        <select name="role" aria-label="Filter role"
            class="rounded-full border border-slate-200 bg-white px-4 py-2.5 text-sm text-[#141816] shadow-xs transition focus:border-[#0B5D2E] focus:outline-none focus:ring-4 focus:ring-[#0B5D2E]/15">
            @foreach ($roleList as $value => $label)
                <option value="{{ $value }}" @selected((string) $roleAktif === (string) $value)>{{ $label }}</option>
            @endforeach
        </select>
        <div class="flex flex-wrap items-center gap-2">
            <x-button type="submit" variant="primary" size="md">Cari</x-button>
            @if (request()->filled('cari') || request()->filled('role'))
                <x-button :href="route('panel.user.index')" variant="outline" size="md">Reset</x-button>
            @endif
            <x-button :href="route('panel.user.export', array_filter(request()->only(['cari', 'role'])))" variant="accent" size="md">
                Export CSV
            </x-button>
        </div>
    </form>

    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">User</th>
                        <th class="px-5 py-3.5">Nomor WhatsApp</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Total Peminjaman</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr class="transition hover:bg-[#F7FAF7]/70">
                            <td class="px-5 py-3.5">
                                <a href="{{ route('panel.user.show', $user->id) }}" class="font-bold text-[#141816] hover:text-[#0B5D2E] hover:underline">
                                    {{ $user->name }}
                                    @if ($user->id === auth()->id())
                                        <span class="ml-1 rounded-full bg-[#DDF08A] px-2 py-0.5 text-[10px] font-bold text-[#141816]">Anda</span>
                                    @endif
                                </a>
                                <p class="text-xs font-medium text-slate-500">{{ $user->email }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $user->no_hp ?: '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold leading-none
                                        {{ match ($user->role) {
                                            'developer' => 'bg-[#141816] text-white',
                                            'admin' => 'bg-[#0B5D2E]/10 text-[#0B5D2E]',
                                            default => 'bg-slate-100 text-slate-700',
                                        } }}">
                                        {{ $roleList[$user->role] ?? $user->role }}
                                    </span>
                                    @unless ($user->is_active)
                                        <span class="inline-flex items-center rounded-full bg-red-100 px-2 py-0.5 text-[10px] font-bold text-red-800">Nonaktif</span>
                                    @endunless
                                </div>
                            </td>
                            <td class="px-5 py-3.5">
                                <span class="inline-block rounded-full bg-[#DDF08A]/70 px-3 py-1 text-xs font-semibold text-[#141816]">
                                    {{ $user->loans_count }} peminjaman
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('panel.user.show', $user->id) }}"
                                        class="rounded-full border border-slate-200 px-3 py-1.5 text-xs font-semibold text-[#141816] transition hover:border-[#0B5D2E] hover:bg-[#F1F8F2]">
                                        Detail
                                    </a>
                                    <a href="{{ route('panel.user.edit', $user->id) }}"
                                        class="rounded-full bg-[#141816] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#272c29]">
                                        Edit
                                    </a>
                                    <button type="button" data-delete-user="{{ $user->id }}" data-name="{{ $user->name }}"
                                        class="cursor-pointer rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                        Hapus
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-[#141816]">Belum ada user yang sesuai.</p>
                                <p class="mt-1 text-xs text-slate-500">Klik "Tambah User" untuk membuat akun baru.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @include('panel.partials.pagination', ['paginator' => $users])
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-delete-user]').forEach((button) => {
            button.addEventListener('click', async function () {
                const id = this.dataset.deleteUser;
                const name = this.dataset.name;
                if (!confirm(`Hapus user "${name}"?`)) return;

                this.disabled = true;
                const { ok, data } = await window.panelApi.request(`/admin/user/${id}`, 'DELETE');
                this.disabled = false;

                if (!ok) {
                    window.panelApi.showFeedback('error', data.message || 'Gagal menghapus user.');
                    return;
                }

                this.closest('tr')?.remove();
                window.panelApi.showFeedback('success', data.message || 'User berhasil dihapus.');
            });
        });
    </script>
@endpush
