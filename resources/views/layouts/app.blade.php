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
        <div class="mx-auto flex max-w-5xl justify-between p-4">
            <a href="{{ route('beranda') }}" class="font-bold">📻 Rapma FM</a>
            <div class="flex gap-4 text-sm">
                <a href="{{ route('katalog') }}">Katalog</a>
                <a href="{{ route('daftar') }}">Daftar</a>
            </div>
        </div>
    </nav>
    <main class="mx-auto max-w-5xl p-4">
        @if ($errors->any())
            <div class="mb-4 rounded-lg bg-red-100 p-3 text-red-800">{{ $errors->first() }}</div>
        @endif
        @yield('content')
    </main>
</body>
</html>
