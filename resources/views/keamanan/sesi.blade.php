@extends('layouts.app')
@section('title', 'Sesi & Perangkat')
@section('content')
    @if (auth()->user()->isAdmin())
        @include('panel.partials.nav', ['title' => 'Sesi & Perangkat'])
    @else
        <div class="mb-6">
            <span class="inline-block rounded-full bg-[#DDF08A] px-3 py-1 text-xs font-bold uppercase tracking-wider text-[#141816]">Keamanan Akun</span>
            <h1 class="mt-2 text-left text-2xl font-extrabold tracking-tight text-[#141816] sm:text-3xl">Sesi &amp; Perangkat</h1>
        </div>
    @endif

    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <p class="max-w-2xl text-sm text-slate-600">
            Daftar perangkat/browser yang sedang login ke akun Anda. Cabut sesi yang tidak Anda kenali.
        </p>
        <form method="POST" action="{{ route('keamanan.sesi.others') }}">
            @csrf
            <x-button type="submit" variant="primary" size="md">Cabut Semua Sesi Lain</x-button>
        </form>
    </div>

    <div class="overflow-hidden rounded-3xl border border-slate-200/80 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-left text-sm">
                <thead class="bg-[#F7FAF7] text-xs font-bold uppercase tracking-wider text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Perangkat</th>
                        <th class="px-5 py-3.5">IP Address</th>
                        <th class="px-5 py-3.5">Login / Aktif Terakhir</th>
                        <th class="px-5 py-3.5">Kedaluwarsa</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($sessions as $session)
                        @php($isCurrent = $session->id === $currentSessionId)
                        <tr class="transition hover:bg-[#F7FAF7]/70">
                            <td class="px-5 py-3.5">
                                <p class="font-bold text-[#141816]">
                                    {{ $session->device_label ?: 'Perangkat tidak dikenal' }}
                                    @if ($isCurrent)
                                        <span class="ml-1 rounded-full bg-[#DDF08A] px-2 py-0.5 text-[10px] font-bold text-[#141816]">Perangkat ini</span>
                                    @endif
                                </p>
                                <p class="mt-0.5 max-w-md truncate text-xs text-slate-500" title="{{ $session->user_agent }}">{{ $session->user_agent ?: '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">{{ $session->ip_address ?: '-' }}</td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">
                                <p>Mulai: {{ $session->created_at?->format('d M Y H:i') ?? '-' }}</p>
                                <p>Aktif: {{ $session->last_active_at?->format('d M Y H:i') ?? '-' }}</p>
                            </td>
                            <td class="px-5 py-3.5 whitespace-nowrap text-xs text-slate-600">{{ $session->expires_at?->format('d M Y H:i') ?? '-' }}</td>
                            <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                <form method="POST" action="{{ route('keamanan.sesi.destroy', $session->id) }}"
                                    onsubmit="return confirm('Cabut sesi perangkat ini?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                        class="cursor-pointer rounded-full bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-100">
                                        {{ $isCurrent ? 'Keluarkan Perangkat Ini' : 'Cabut Sesi' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-slate-500">Tidak ada sesi aktif.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-5">
        <x-button :href="auth()->user()->isAdmin() ? route('panel.akun.show') : route('profil.show')" variant="outline" size="md">
            &larr; Kembali ke {{ auth()->user()->isAdmin() ? 'Akun Saya' : 'Profil' }}
        </x-button>
    </div>
@endsection
