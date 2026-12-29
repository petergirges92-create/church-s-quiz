<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? 'لوحة التحكم' }}</title>

    <link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-parchment font-sans text-ink antialiased">

    <div class="flex min-h-screen">
        <aside class="w-64 shrink-0 bg-ink text-parchment/70">
            <div class="px-6 py-5 font-serif text-lg font-bold text-gold-400">لوحة التحكم</div>
            <nav class="mt-4 flex flex-col gap-1 px-3 text-sm">
                <a href="{{ route('admin.overview') }}" wire:navigate class="rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-parchment">نظرة عامة</a>
                <a href="{{ route('admin.quizzes') }}" wire:navigate class="rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-parchment">الاختبارات اليومية</a>
                <a href="{{ route('admin.history') }}" wire:navigate class="rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-parchment">السجل وكشف الغش</a>
                <a href="{{ route('admin.settings') }}" wire:navigate class="rounded-lg px-3 py-2 transition hover:bg-white/5 hover:text-parchment">الإعدادات</a>

                <form method="POST" action="{{ route('admin.logout') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="w-full rounded-lg px-3 py-2 text-right text-burgundy-600/90 transition hover:bg-white/5">
                        تسجيل الخروج
                    </button>
                </form>
            </nav>
        </aside>

        <div class="flex-1">
            <main class="mx-auto max-w-6xl px-6 py-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
