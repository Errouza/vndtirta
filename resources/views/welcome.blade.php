<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Welcome to VND Tirta</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="font-sans antialiased bg-slate-900 text-white selection:bg-cyan-500 selection:text-white relative overflow-x-hidden min-h-screen flex flex-col">
        <!-- Animated Background Elements -->
        <div class="absolute top-[-20%] left-[-10%] w-[600px] h-[600px] rounded-full bg-cyan-600/20 blur-[150px] animate-pulse pointer-events-none"></div>
        <div class="absolute bottom-[-20%] right-[-10%] w-[800px] h-[800px] rounded-full bg-blue-600/20 blur-[150px] pointer-events-none" style="animation-delay: 2s; animation-duration: 5s;"></div>

        <header class="absolute inset-x-0 top-0 z-50">
            <nav class="flex items-center justify-between p-6 lg:px-8" aria-label="Global">
                <div class="flex lg:flex-1">
                    <a href="/" class="-m-1.5 p-1.5 flex items-center gap-2 group">
                        <x-application-logo class="h-10 w-10 fill-current text-cyan-400 drop-shadow-[0_0_8px_rgba(34,211,238,0.5)] group-hover:scale-110 transition-transform" />
                        <span class="font-bold text-xl tracking-tight text-white group-hover:text-cyan-400 transition-colors">VND Tirta</span>
                    </a>
                </div>
                <div class="flex flex-1 justify-end gap-x-6 items-center">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="text-sm font-semibold leading-6 text-white hover:text-cyan-400 transition-colors">
                            Dashboard <span aria-hidden="true">&rarr;</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="text-sm font-semibold leading-6 text-white hover:text-cyan-400 transition-colors">
                            Log in
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 transition-all hover:from-cyan-400 hover:to-blue-500 hover:scale-105 hover:shadow-cyan-500/40">
                                Register
                            </a>
                        @endif
                    @endauth
                </div>
            </nav>
        </header>

        <main class="flex-grow flex items-center justify-center relative z-10">
            <div class="mx-auto max-w-4xl py-32 sm:py-48 lg:py-56 px-6 lg:px-8 text-center">
                <div class="hidden sm:mb-8 sm:flex sm:justify-center">
                    <div class="relative rounded-full px-4 py-1.5 text-sm leading-6 text-cyan-300 ring-1 ring-white/20 hover:ring-white/40 transition-all bg-white/5 backdrop-blur-md cursor-default">
                        The future of water management is here.
                        <span class="font-semibold text-white">Experience it now &rarr;</span>
                    </div>
                </div>
                <h1 class="text-5xl font-extrabold tracking-tight sm:text-7xl">
                    <span class="block text-white">Pure Water,</span>
                    <span class="block bg-gradient-to-r from-cyan-400 to-blue-500 bg-clip-text text-transparent pb-2">Smarter Delivery.</span>
                </h1>
                <p class="mt-6 text-lg leading-8 text-white/70 max-w-2xl mx-auto">
                    VND Tirta revolutionizes how you access and manage your water needs. Experience seamless ordering, real-time tracking, and crystal clear quality in one premium platform.
                </p>
                <div class="mt-10 flex items-center justify-center gap-x-6">
                    <a href="{{ auth()->check() ? url('/dashboard') : route('login') }}" class="rounded-xl bg-gradient-to-r from-cyan-500 to-blue-600 px-8 py-3.5 text-sm font-bold uppercase tracking-wider text-white shadow-[0_0_20px_rgba(34,211,238,0.4)] transition-all duration-300 hover:scale-105 hover:shadow-[0_0_30px_rgba(34,211,238,0.6)]">
                        Get Started
                    </a>
                    <a href="#" class="text-sm font-semibold leading-6 text-white hover:text-cyan-400 transition-colors">
                        Learn more <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        </main>

        <div class="absolute bottom-0 w-full text-center pb-6 text-sm text-white/40 z-10">
            &copy; {{ date('Y') }} VND Tirta. All rights reserved.
        </div>
    </body>
</html>
