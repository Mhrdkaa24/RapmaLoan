<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - Rapma FM</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="min-h-screen bg-slate-50 text-slate-800">
    <nav class="bg-slate-900 text-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 p-4">
            <a href="{{ route('beranda') }}" class="font-bold">📻 Rapma FM</a>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('katalog') }}">Katalog</a>
                @auth
                    <span class="hidden text-slate-300 sm:inline">Hai, {{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('keluar') }}">
                        @csrf
                        <button type="submit" class="rounded-lg bg-amber-400 px-3 py-1.5 font-semibold text-slate-900 hover:bg-amber-300">Keluar</button>
                    </form>
                @else
                    <a href="{{ route('daftar') }}">Daftar</a>
                    <a href="{{ route('masuk') }}" class="rounded-lg bg-amber-400 px-3 py-1.5 font-semibold text-slate-900 hover:bg-amber-300">Masuk</a>
                @endauth
            </div>
        </div>
    </nav>
    <main class="mx-auto max-w-5xl p-4">
        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-100 p-3 text-red-800">{{ $errors->first() }}</div>
        @endif
        @if (session('status'))
            <div class="mb-4 rounded-lg bg-green-100 p-3 text-green-800">{{ session('status') }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
