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

    <div class="min-h-screen lg:flex" x-data="{ menu: false }">
        <header class="flex items-center justify-between bg-ink px-4 py-2 lg:hidden">
            <span class="font-serif font-bold text-gold-400">لوحة التحكم</span>
            <button type="button" class="min-h-[2.75rem] px-3 font-semibold text-parchment" @click="menu = ! menu" :aria-expanded="menu" x-text="menu ? 'إغلاق' : 'القائمة'">القائمة</button>
        </header>

        <aside class="hidden bg-ink pb-3 text-parchment/70 lg:!block lg:w-64 lg:shrink-0" :class="menu && '!block'">
            <div class="hidden px-6 py-5 font-serif lg:block text-lg font-bold text-gold-400">لوحة التحكم</div>
            <nav class="mt-4 flex flex-col gap-1 px-3 text-sm">
                <a href="{{ route('admin.overview') }}" wire:navigate class="rounded-lg px-3 py-3 transition hover:bg-white/5 hover:text-parchment">نظرة عامة</a>
                <a href="{{ route('admin.quizzes') }}" wire:navigate class="rounded-lg px-3 py-3 transition hover:bg-white/5 hover:text-parchment">الاختبارات اليومية</a>
                <a href="{{ route('admin.history') }}" wire:navigate class="rounded-lg px-3 py-3 transition hover:bg-white/5 hover:text-parchment">السجل وكشف الغش</a>
                <a href="{{ route('admin.settings') }}" wire:navigate class="rounded-lg px-3 py-3 transition hover:bg-white/5 hover:text-parchment">الإعدادات</a>

                <form method="POST" action="{{ route('admin.logout') }}" class="mt-4">
                    @csrf
                    <button type="submit" class="w-full rounded-lg px-3 py-2 text-right text-burgundy-600/90 transition hover:bg-white/5">
                        تسجيل الخروج
                    </button>
                </form>
            </nav>
        </aside>

        <div class="min-w-0 flex-1">
            <main class="mx-auto max-w-6xl px-3 py-5 sm:px-6 sm:py-8">
                {{ $slot }}
            </main>
        </div>
    </div>

    @livewireScripts
</body>
</html>
