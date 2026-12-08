<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Uptoware Campus') — Uptoware Campus by Uptoware Technologies</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen flex flex-col">
<header class="bg-slate-900 text-white px-6 py-4 flex flex-wrap items-center justify-between gap-4">
    <a href="{{ route('home') }}" class="flex items-center gap-3 text-xl font-bold tracking-tight">
        <img src="{{ asset('images/uptoware-logo.png') }}" alt="Uptoware" class="h-8 w-auto rounded bg-white px-2 py-0.5">
        <span class="text-xs font-normal text-slate-300">{{ $currentCollege?->name ?? 'Uptoware Campus' }}</span>
    </a>
    <nav class="flex items-center gap-4 text-sm">
        <a href="{{ route('login') }}" class="px-3 py-1.5 rounded-md bg-indigo-600 hover:bg-indigo-500 font-medium">ERP Login</a>
    </nav>
</header>

<main class="flex-1 container mx-auto px-4 py-8">
    @if (session('warning'))
        <div class="mb-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-800 px-4 py-3 text-sm">
            {{ session('warning') }}
        </div>
    @endif
    @if (session('success'))
        <div class="mb-4 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">
            {{ session('success') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="mb-4 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
            <ul class="list-disc pl-5 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    @yield('content')
</main>

<footer class="bg-white border-t border-slate-200 py-4 text-center text-xs text-slate-500">
    Uptoware Campus &bull; by Uptoware Technologies &bull; Multi-Tenant Institutional ERP
</footer>
</body>
</html>
