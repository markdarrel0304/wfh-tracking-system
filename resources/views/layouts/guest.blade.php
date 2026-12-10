<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'WFH Tracker') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
        <script>
            (() => {
                const savedTheme = localStorage.getItem('theme');

                if (savedTheme === 'dark' || (! savedTheme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }

                document.addEventListener('DOMContentLoaded', () => {
                    const toggle = document.querySelector('[data-theme-toggle]');

                    if (! toggle) {
                        return;
                    }

                    const updateToggle = (isDark) => {
                        toggle.setAttribute('aria-label', isDark ? 'Switch to light mode' : 'Switch to dark mode');
                        toggle.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
                        toggle.querySelector('[data-theme-icon="sun"]').classList.toggle('hidden', isDark);
                        toggle.querySelector('[data-theme-icon="moon"]').classList.toggle('hidden', ! isDark);
                        toggle.querySelector('[data-theme-label]').textContent = isDark ? 'Use light mode' : 'Use dark mode';
                    };

                    updateToggle(document.documentElement.classList.contains('dark'));

                    toggle.addEventListener('click', () => {
                        const isDark = ! document.documentElement.classList.contains('dark');

                        document.documentElement.classList.toggle('dark', isDark);
                        localStorage.setItem('theme', isDark ? 'dark' : 'light');
                        updateToggle(isDark);
                    });
                });
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full overflow-x-hidden bg-slate-100 font-sans text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
        <div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden">
            <div class="absolute -left-40 top-0 h-96 w-96 rounded-full bg-blue-200/50 blur-3xl dark:bg-blue-950/40"></div>
            <div class="absolute -right-28 bottom-0 h-80 w-80 rounded-full bg-cyan-100/70 blur-3xl dark:bg-indigo-950/40"></div>
        </div>

        <button
            type="button"
            data-theme-toggle
            aria-label="Switch to dark mode"
            title="Switch to dark mode"
            class="fixed right-4 top-4 z-20 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white/90 px-3 py-2 text-xs font-semibold text-slate-700 shadow-sm backdrop-blur transition hover:border-blue-300 hover:text-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 dark:border-slate-700 dark:bg-slate-900/90 dark:text-slate-200 dark:hover:border-blue-500 dark:hover:text-blue-300 dark:focus:ring-offset-slate-950 sm:right-6 sm:top-6"
        >
            <svg data-theme-icon="sun" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-amber-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1.5m0 15V21m9-9h-1.5M4.5 12H3m15.364 6.364-1.06-1.06M6.697 6.697l-1.06-1.06m12.728 0-1.06 1.06M6.697 17.303l-1.06 1.06M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
            </svg>
            <svg data-theme-icon="moon" xmlns="http://www.w3.org/2000/svg" class="hidden h-4 w-4 text-cyan-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0112 21.75C6.615 21.75 2.25 17.385 2.25 12a9.718 9.718 0 016.748-9.252 7.5 7.5 0 0012.754 12.254z" />
            </svg>
            <span data-theme-label>Use dark mode</span>
        </button>

        <main class="relative">{{ $slot }}</main>
    </body>
</html>
