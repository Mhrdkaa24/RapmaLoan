@extends('layouts.app')
@section('title', 'Lupa Password')
@section('content')
    <div class="mx-auto max-w-md py-4">
        <div class="overflow-hidden rounded-2xl bg-white shadow">
            <div class="bg-slate-900 px-6 py-8 text-center text-white">
                <div class="text-4xl">🔐</div>
                <h1 class="mt-2 text-2xl font-bold">Lupa Password</h1>
                <p class="mt-1 text-sm text-slate-300">Masukkan email akun Anda untuk menerima link pengaturan ulang password.</p>
            </div>
            <form method="POST" action="{{ route('password.email') }}" class="space-y-4 p-6">
                @csrf
                <label class="block text-sm font-medium">
                    Email
                    <input name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="email"
                        placeholder="nama@email.com"
                        class="mt-1 w-full rounded-lg border border-slate-300 p-2 focus:border-slate-900 focus:outline-none">
                </label>
                <button type="submit" class="w-full rounded-lg bg-amber-400 py-3 font-semibold text-slate-900 hover:bg-amber-300">
                    Kirim Link Reset
                </button>
                <p class="text-center text-sm text-slate-500">
                    Ingat password?
                    <a href="{{ route('masuk') }}"
                        class="font-semibold text-slate-900 underline hover:text-slate-700">Masuk</a>
                </p>
            </form>
        </div>
    </div>
@endsection
