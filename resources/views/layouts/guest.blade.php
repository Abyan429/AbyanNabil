<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Hotel Guest & Visitor Management')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full bg-canvas font-sans text-ink">
    <header class="border-b border-slate-200/70 bg-white">
        <div class="mx-auto flex h-20 max-w-7xl items-center justify-between gap-4 px-4 sm:px-8">
            <a href="{{ route('home') }}" class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold text-lg font-bold text-white">H</span>
                <span>
                    <span class="block font-semibold tracking-tight">{{ config('app.name') }}</span>
                    <span class="block text-xs text-slate-400">Guest & Visitor Experience</span>
                </span>
            </a>
            <nav class="hidden items-center gap-2 md:flex">
                <a href="{{ route('visitors.register') }}" class="nav-link {{ request()->routeIs('visitors.register') ? 'nav-link-active' : '' }}">Daftar Kunjungan</a>
                <a href="{{ route('visitors.checkout') }}" class="nav-link {{ request()->routeIs('visitors.checkout') ? 'nav-link-active' : '' }}">Check-out Pengunjung</a>
                @auth
                    <a href="{{ route('dashboard.index') }}" class="btn-primary">Dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="btn-secondary">Masuk Staf</a>
                @endauth
            </nav>
        </div>
    </header>

    <main class="mx-auto max-w-7xl px-4 py-8 sm:px-8 sm:py-12">
        @if (session('success'))
            <div class="mb-5"><x-alert type="success" :message="session('success')" /></div>
        @endif
        @if (session('error'))
            <div class="mb-5"><x-alert type="error" :message="session('error')" /></div>
        @endif
        @if ($errors->any())
            <div class="mb-5">
                <x-alert type="error" message="Mohon periksa kembali data yang Anda isi." />
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="border-t border-slate-200 bg-white py-6 text-center text-xs text-slate-400">
        © {{ now()->year }} {{ config('app.name') }} · Sistem Manajemen Tamu & Pengunjung
    </footer>

    @stack('scripts')
</body>
</html>
