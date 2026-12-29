<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'تسجيل دخول الإدارة' }}</title>

    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="flex min-h-screen items-center justify-center bg-ink py-6 font-sans antialiased">
    <div class="w-full max-w-sm px-4">
        <div class="mb-6 text-center">
            <span class="font-serif text-2xl font-bold text-gold-400">{{ config('app.name', 'Church Quiz') }}</span>
            <div class="divider-gold mt-3"></div>
        </div>

        {{ $slot }}
    </div>

    @livewireScripts
</body>
</html>
