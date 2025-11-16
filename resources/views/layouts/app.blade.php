<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">

        <title>{{ $title ?? '' }} | Fumaco LMS</title>

        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/v2.css', 'resources/js/v2.js'])
        @endif

        @fluxAppearance
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <livewire:app-sidebar />

        <livewire:app-header />

        <flux:main>
            @if (session()->has('message'))
            <div class="px-4 py-3 ring ring-zinc-200 text-sm rounded-lg shadow-md bg-white flex items-center gap-2 mb-6">
                <span>✅</span>
                <span>{{ session('message.title') }}</span>
            </div>
            @endif

            {{ $slot }}
        </flux:main>
        @fluxScripts
    </body>
</html>
