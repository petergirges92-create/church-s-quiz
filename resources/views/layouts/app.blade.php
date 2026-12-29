<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Church Quiz') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-parchment font-sans text-ink antialiased">

    <header class="bg-ink">
        <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 px-4 py-3">
            <a href="{{ route('home') }}" wire:navigate class="min-w-0 truncate py-1 font-serif text-lg font-bold text-gold-400">
                {{ config('app.name', 'Church Quiz') }}
            </a>
            <a href="{{ route('leaderboard') }}" wire:navigate class="shrink-0 py-2 text-sm font-semibold text-parchment/80 transition hover:text-gold-400">
                لوحة الصدارة
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 py-5 sm:py-10">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-3xl px-4 py-8 text-center text-xs text-ink/40">
        &copy; {{ now()->year }} {{ config('app.name') }}
    </footer>

    @livewireScripts
</body>
</html>
