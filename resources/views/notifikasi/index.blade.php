@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
    <div class="mx-auto max-w-3xl space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-[#141816]">Notifikasi</h1>
                <p class="mt-1 text-sm text-slate-500">Pembaruan status peminjaman dan pengingat pengembalian.</p>
            </div>
            @if (auth()->user()->unreadNotifications()->exists())
                <form method="POST" action="{{ route('notifikasi.baca-semua') }}">
                    @csrf
                    <x-button type="submit" variant="outline" size="sm">Tandai semua dibaca</x-button>
                </form>
            @endif
        </div>

        @if (session('status'))
            <div class="rounded-2xl border border-[#0B5D2E]/20 bg-[#DDF08A]/60 px-4 py-3 text-sm font-medium text-[#141816]">
                {{ session('status') }}
            </div>
        @endif

        <div class="space-y-3">
            @forelse ($notifications as $notification)
                @php($data = $notification->data)
                <article class="rounded-3xl border px-5 py-4 shadow-sm {{ $notification->read_at ? 'border-slate-200/80 bg-white' : 'border-[#0B5D2E]/30 bg-[#F7FAF7]' }}">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-sm font-extrabold text-[#141816]">
                                {{ $data['judul'] ?? 'Notifikasi' }}
                                @unless ($notification->read_at)
                                    <span class="ml-1 rounded-full bg-[#0B5D2E] px-2 py-0.5 text-[10px] font-bold text-white">Baru</span>
                                @endunless
                            </p>
                            <p class="mt-1 text-sm text-slate-600">{{ $data['pesan'] ?? '' }}</p>
                            <p class="mt-1.5 text-xs text-slate-400">{{ $notification->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <form method="POST" action="{{ route('notifikasi.baca', $notification->id) }}">
                            @csrf
                            <x-button type="submit" variant="{{ $notification->read_at ? 'outline' : 'brand' }}" size="sm">
                                {{ $notification->read_at ? 'Lihat' : 'Baca & Lihat' }}
                            </x-button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-3xl border border-slate-200/80 bg-white px-6 py-12 text-center text-sm text-slate-500">
                    Belum ada notifikasi.
                </div>
            @endforelse
        </div>

        @include('panel.partials.pagination', ['paginator' => $notifications])
    </div>
@endsection
