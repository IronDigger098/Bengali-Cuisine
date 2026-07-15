<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bengali Cuisine') &mdash; {{ config('app.name', 'Bengali Cuisine') }}</title>

    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet">

    {{-- Prevent dark-mode flash --}}
    <script>
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-full flex-col bg-gray-50 font-sans text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
    {{-- Navigation --}}
    <nav class="sticky top-0 z-40 border-b border-gray-200 bg-white/90 backdrop-blur dark:border-gray-700 dark:bg-gray-900/90">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <div class="flex items-center gap-8">
                <a href="{{ route('home') }}" class="flex items-center gap-2 text-lg font-bold text-brand-600 dark:text-brand-400">
                    <span aria-hidden="true">&#127859;</span> Bengali Cuisine
                </a>
                <div class="hidden items-center gap-6 sm:flex">
                    <a href="{{ route('dishes.index') }}"
                        class="text-sm font-medium text-gray-600 transition hover:text-brand-600 dark:text-gray-300 dark:hover:text-brand-400">
                        Browse Recipes
                    </a>
                    @auth
                        <a href="{{ route('dashboard') }}"
                            class="text-sm font-medium text-gray-600 transition hover:text-brand-600 dark:text-gray-300 dark:hover:text-brand-400">
                            Dashboard
                        </a>
                        <a href="{{ route('dishes.create') }}"
                            class="text-sm font-medium text-gray-600 transition hover:text-brand-600 dark:text-gray-300 dark:hover:text-brand-400">
                            Add Recipe
                        </a>
                    @endauth
                </div>
            </div>

            <div class="flex items-center gap-3">
                {{-- Dark mode toggle --}}
                <button type="button" onclick="toggleTheme()" aria-label="Toggle dark mode"
                    class="rounded-lg p-2 text-gray-500 transition hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800">
                    <svg class="h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
                    </svg>
                    <svg class="hidden h-5 w-5 dark:block" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                    </svg>
                </button>

                @auth
                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2">
                        <img src="{{ auth()->user()->photo_url }}" alt="{{ auth()->user()->name }}"
                            class="h-8 w-8 rounded-full object-cover ring-2 ring-brand-500/40">
                        <span class="hidden text-sm font-medium sm:block">{{ auth()->user()->name }}</span>
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn-secondary !px-3 !py-1.5 text-xs">Logout</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn-secondary !px-3 !py-1.5 text-xs">Log in</a>
                    <a href="{{ route('register') }}" class="btn-primary !px-3 !py-1.5 text-xs">Sign up</a>
                @endauth
            </div>
        </div>
    </nav>

    {{-- Flash messages --}}
    @if (session('success') || session('error'))
        <div class="mx-auto mt-4 w-full max-w-7xl px-4 sm:px-6 lg:px-8" id="flash-message">
            @if (session('success'))
                <div class="flex items-center justify-between rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/30 dark:text-green-200">
                    <span>{{ session('success') }}</span>
                    <button onclick="document.getElementById('flash-message').remove()" class="font-bold" aria-label="Dismiss">&times;</button>
                </div>
            @endif
            @if (session('error'))
                <div class="flex items-center justify-between rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-800 dark:bg-red-900/30 dark:text-red-200">
                    <span>{{ session('error') }}</span>
                    <button onclick="document.getElementById('flash-message').remove()" class="font-bold" aria-label="Dismiss">&times;</button>
                </div>
            @endif
        </div>
    @endif

    {{-- Page content --}}
    <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
        @yield('content')
    </main>

    <footer class="border-t border-gray-200 bg-white py-6 dark:border-gray-700 dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-4 text-center text-sm text-gray-500 dark:text-gray-400 sm:px-6 lg:px-8">
            Bengali Cuisine &mdash; a recipe-sharing platform built with Laravel, Livewire &amp; Tailwind CSS.
        </div>
    </footer>

    <script>
        function toggleTheme() {
            const html = document.documentElement;
            html.classList.toggle('dark');
            localStorage.theme = html.classList.contains('dark') ? 'dark' : 'light';
        }
        // Auto-dismiss flash messages
        setTimeout(() => document.getElementById('flash-message')?.remove(), 5000);
    </script>
</body>

</html>
