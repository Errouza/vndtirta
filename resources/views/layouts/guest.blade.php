<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="flex min-h-screen flex-col items-center justify-center relative bg-slate-900 overflow-hidden pt-6 sm:pt-0">
            <!-- Animated Background Elements -->
            <div class="absolute top-[-10%] left-[-10%] w-[500px] h-[500px] rounded-full bg-cyan-600/30 blur-[120px] animate-pulse pointer-events-none"></div>
            <div class="absolute bottom-[-10%] right-[-10%] w-[600px] h-[600px] rounded-full bg-blue-600/20 blur-[150px] pointer-events-none" style="animation-delay: 2s; animation-duration: 4s;"></div>
            
            <div class="z-10 w-full flex flex-col items-center sm:max-w-md px-6">
                <a href="/" class="mb-8 hover:scale-105 transition-transform duration-300">
                    <x-application-logo class="h-24 w-24 fill-current text-cyan-400 drop-shadow-[0_0_15px_rgba(34,211,238,0.5)]" />
                </a>

                <div class="w-full px-8 py-10 bg-white/10 backdrop-blur-xl border border-white/20 shadow-[0_8px_32px_0_rgba(0,0,0,0.36)] rounded-2xl text-white">
                    {{ $slot }}
                </div>
            </div>
        </div>
    </body>
</html>
