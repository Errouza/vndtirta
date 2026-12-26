<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'VND Tirta') }} — Layanan Pelanggan</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased text-slate-800 bg-slate-50">
        <div class="min-h-screen flex flex-col">
            <!-- Navbar Khusus Pelanggan -->
            <nav x-data="{ mobileMenuOpen: false }" class="bg-gradient-to-r from-blue-700 via-blue-600 to-cyan-600 text-white shadow-md sticky top-0 z-40">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex justify-between h-16">
                        <!-- Brand & Menu Utama -->
                        <div class="flex items-center space-x-8">
                            <a href="{{ route('catalog.index') }}" class="flex items-center space-x-2.5">
                                <div class="w-9 h-9 rounded-xl bg-white text-blue-700 flex items-center justify-center font-extrabold text-xl shadow-sm">
                                    V
                                </div>
                                <div>
                                    <span class="text-lg font-bold tracking-tight block leading-none">VND Tirta</span>
                                    <span class="text-[11px] text-cyan-100 font-medium block">Pesan Antar Air Minum</span>
                                </div>
                            </a>

                            <div class="hidden sm:flex sm:items-center sm:space-x-2">
                                <a href="{{ route('catalog.index') }}"
                                   class="px-3.5 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('catalog.*') ? 'bg-white/20 text-white shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }}">
                                    Katalog & Pesan
                                </a>
                                <a href="{{ route('customer.orders.index') }}"
                                   class="px-3.5 py-2 rounded-lg text-sm font-semibold transition {{ request()->routeIs('customer.orders.*') ? 'bg-white/20 text-white shadow-inner' : 'text-blue-100 hover:bg-white/10 hover:text-white' }}">
                                    Pesanan Saya
                                </a>
                            </div>
                        </div>

                        <!-- Menu Profil Kanan (Desktop) -->
                        <div class="hidden sm:flex sm:items-center sm:space-x-3">
                            <x-notification-bell theme="dark" />

                            <div class="text-right">
                                <div class="text-sm font-semibold leading-tight">{{ Auth::user()->name }}</div>
                                <div class="text-xs text-cyan-100">Pelanggan</div>
                            </div>

                            <a href="{{ route('profile.edit') }}" class="p-2 rounded-lg text-blue-100 hover:text-white hover:bg-white/10 transition" title="Pengaturan Profil">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </a>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center px-3 py-1.5 rounded-lg text-xs font-semibold bg-white/15 hover:bg-white/25 text-white border border-white/20 transition">
                                    Keluar
                                </button>
                            </form>
                        </div>

                        <!-- Tombol Notifikasi & Hamburger Mobile -->
                        <div class="flex items-center space-x-1 sm:hidden">
                            <x-notification-bell theme="dark" />
                            <button @click="mobileMenuOpen = !mobileMenuOpen" class="p-2 rounded-lg text-blue-100 hover:text-white hover:bg-white/10 focus:outline-none">
                                <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                    <path :class="{'hidden': mobileMenuOpen, 'inline-flex': !mobileMenuOpen }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                    <path :class="{'hidden': !mobileMenuOpen, 'inline-flex': mobileMenuOpen }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Navigasi Mobile -->
                <div x-show="mobileMenuOpen" x-transition class="sm:hidden bg-blue-800/95 border-t border-white/10 px-4 pt-3 pb-4 space-y-2">
                    <a href="{{ route('catalog.index') }}"
                       class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('catalog.*') ? 'bg-white/20 text-white' : 'text-blue-100 hover:bg-white/10' }}">
                        Katalog & Pesan
                    </a>
                    <a href="{{ route('customer.orders.index') }}"
                       class="block px-3 py-2 rounded-lg text-sm font-semibold {{ request()->routeIs('customer.orders.*') ? 'bg-white/20 text-white' : 'text-blue-100 hover:bg-white/10' }}">
                        Pesanan Saya
                    </a>
                    <a href="{{ route('profile.edit') }}"
                       class="block px-3 py-2 rounded-lg text-sm font-semibold text-blue-100 hover:bg-white/10">
                        Profil Saya
                    </a>
                    <div class="pt-2 border-t border-white/10 flex items-center justify-between">
                        <div>
                            <div class="text-sm font-semibold text-white">{{ Auth::user()->name }}</div>
                            <div class="text-xs text-cyan-200">{{ Auth::user()->email }}</div>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-lg text-xs font-semibold bg-red-500/80 hover:bg-red-500 text-white">
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </nav>

            <!-- Header Halaman -->
            @isset($header)
                <header class="bg-white border-b border-slate-200 shadow-sm">
                    <div class="max-w-7xl mx-auto py-5 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Konten Utama -->
            <main class="flex-1 py-8">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                    @if(session('success'))
                        <div class="mb-6 bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl shadow-sm flex items-center justify-between">
                            <span class="text-sm font-medium">{{ session('success') }}</span>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="mb-6 bg-red-50 border border-red-200 text-red-800 px-4 py-3 rounded-xl shadow-sm flex items-center justify-between">
                            <span class="text-sm font-medium">{{ session('error') }}</span>
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>

            <!-- Footer -->
            <footer class="bg-white border-t border-slate-200 py-4 mt-12">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center text-xs text-slate-500">
                    &copy; {{ date('Y') }} VND Tirta — Sistem Manajemen Distribusi & Pesan Antar Air Minum.
                </div>
            </footer>
        </div>
    </body>
</html>
