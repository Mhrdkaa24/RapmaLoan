@extends('layouts.app')
@section('title', 'Akses Ditolak')
@section('content')
    <div class="mx-auto max-w-lg py-10 text-center">
        <div class="rounded-3xl border border-red-200 bg-white p-8 shadow-sm sm:p-10">
            <span class="inline-flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-2xl font-extrabold text-red-700">
                403
            </span>
            <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-[#141816]">Akses Ditolak</h1>
            <p class="mt-2 text-sm text-slate-600">
                {{ isset($exception) && $exception->getMessage() ? $exception->getMessage() : 'Anda tidak memiliki izin untuk membuka halaman ini.' }}
            </p>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <x-button :href="route('beranda')" variant="outline" size="md">
                    Kembali ke Beranda
                </x-button>
                @auth
                    @if (auth()->user()->isAdmin())
                        <x-button :href="route('panel.index')" variant="brand" size="md">
                            Buka Panel Admin
                        </x-button>
                    @else
                        <x-button :href="route('profil.show')" variant="brand" size="md">
                            Buka Profil
                        </x-button>
                    @endif
                @else
                    <x-button :href="route('masuk')" variant="brand" size="md">
                        Masuk
                    </x-button>
                @endauth
            </div>
        </div>
    </div>
@endsection
