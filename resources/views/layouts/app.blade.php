<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="h-full font-sans">
@php
    $user = auth()->user();
    $role = $user?->role?->value;
    $isStaff = in_array($role, ['super_admin', 'admin', 'receptionist', 'security'], true);
    $isOperational = in_array($role, ['super_admin', 'admin', 'receptionist'], true);
    $isAdmin = in_array($role, ['super_admin', 'admin'], true);
@endphp
<div class="app-shell" x-data="{ sidebar: false }">
    <aside class="fixed inset-y-0 left-0 z-40 w-72 bg-ink text-white transition-transform duration-200 lg:translate-x-0"
           :class="sidebar ? 'translate-x-0' : '-translate-x-full'">
        <div class="flex h-20 items-center gap-3 border-b border-white/10 px-6">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-gold text-lg font-bold text-ink">H</div>
            <div>
                <p class="font-semibold tracking-tight">{{ config('app.name') }}</p>
                <p class="text-xs text-slate-400">Guest & Visitor Suite</p>
            </div>
        </div>

        <nav class="h-[calc(100vh-5rem)] overflow-y-auto px-4 py-6">
            <p class="mb-2 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Utama</p>
            <a href="{{ route('dashboard.index') }}" class="sidebar-link {{ request()->routeIs('dashboard.index') ? 'sidebar-link-active' : '' }}">
                <span class="w-5 text-center">◫</span> Dashboard
            </a>

            @if ($isStaff)
                <p class="mb-2 mt-6 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Operasional</p>
                <a href="{{ route('admin.monitoring') }}" class="sidebar-link {{ request()->routeIs('admin.monitoring') ? 'sidebar-link-active' : '' }}">
                    <span class="w-5 text-center">◎</span> Monitoring Pengunjung
                </a>
                <a href="{{ route('admin.visitors.index') }}" class="sidebar-link {{ request()->routeIs('admin.visitors.*') ? 'sidebar-link-active' : '' }}">
                    <span class="w-5 text-center">◉</span> Data Pengunjung
                </a>
                @if ($isOperational)
                    <a href="{{ route('admin.guests.index') }}" class="sidebar-link {{ request()->routeIs('admin.guests.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">♙</span> Data Tamu
                    </a>
                    <a href="{{ route('admin.reservations.index') }}" class="sidebar-link {{ request()->routeIs('admin.reservations.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">▦</span> Reservasi
                    </a>
                    <a href="{{ route('admin.check-ins.index') }}" class="sidebar-link {{ request()->routeIs('admin.check-ins.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">↘</span> Check-in
                    </a>
                    <a href="{{ route('admin.check-outs.index') }}" class="sidebar-link {{ request()->routeIs('admin.check-outs.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">↗</span> Check-out
                    </a>
                    <a href="{{ route('admin.rooms.index') }}" class="sidebar-link {{ request()->routeIs('admin.rooms.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">▤</span> Kamar
                    </a>
                @endif
                <a href="{{ route('admin.security.index') }}" class="sidebar-link {{ request()->routeIs('admin.security.*') ? 'sidebar-link-active' : '' }}">
                    <span class="w-5 text-center">⛨</span> Verifikasi Kunjungan
                </a>

                <p class="mb-2 mt-6 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Laporan</p>
                <a href="{{ route('admin.reports.visitors') }}" class="sidebar-link {{ request()->routeIs('admin.reports.visitors') ? 'sidebar-link-active' : '' }}">
                    <span class="w-5 text-center">▥</span> Laporan Pengunjung
                </a>
                <a href="{{ route('admin.reports.guests') }}" class="sidebar-link {{ request()->routeIs('admin.reports.guests') ? 'sidebar-link-active' : '' }}">
                    <span class="w-5 text-center">▩</span> Laporan Tamu
                </a>
                <a href="{{ route('admin.notifications.index') }}" class="sidebar-link {{ request()->routeIs('admin.notifications.*') ? 'sidebar-link-active' : '' }}">
                    <span class="w-5 text-center">✉</span> Notifikasi
                </a>

                @if ($isAdmin)
                    <p class="mb-2 mt-6 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Administrasi</p>
                    <a href="{{ route('admin.users.index') }}" class="sidebar-link {{ request()->routeIs('admin.users.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">♧</span> Pengguna & Staf
                    </a>
                    <a href="{{ route('admin.purposes.index') }}" class="sidebar-link {{ request()->routeIs('admin.purposes.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">⚑</span> Kategori Kunjungan
                    </a>
                    <a href="{{ route('admin.room-types.index') }}" class="sidebar-link {{ request()->routeIs('admin.room-types.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">◇</span> Tipe Kamar
                    </a>
                    <a href="{{ route('admin.facilities.index') }}" class="sidebar-link {{ request()->routeIs('admin.facilities.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">✧</span> Fasilitas
                    </a>
                    <a href="{{ route('admin.activity-logs.index') }}" class="sidebar-link {{ request()->routeIs('admin.activity-logs.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">◷</span> Aktivitas Sistem
                    </a>
                @endif

                @if ($role === 'super_admin')
                    <a href="{{ route('admin.settings.index') }}" class="sidebar-link {{ request()->routeIs('admin.settings.*') ? 'sidebar-link-active' : '' }}">
                        <span class="w-5 text-center">⚙</span> Konfigurasi Hotel
                    </a>
                @endif
            @else
                <p class="mb-2 mt-6 px-3 text-[10px] font-bold uppercase tracking-[0.2em] text-slate-500">Portal</p>
                <a href="{{ route('portal.index') }}" class="sidebar-link {{ request()->routeIs('portal.index') ? 'sidebar-link-active' : '' }}">
                    <span class="w-5 text-center">⌂</span> Ringkasan Saya
                </a>
                <a href="{{ route('portal.reservations') }}" class="sidebar-link {{ request()->routeIs('portal.reservations*') ? 'sidebar-link-active' : '' }}">
                    <span class="w-5 text-center">▦</span> Reservasi Saya
                </a>
                <a href="{{ route('visitors.register') }}" class="sidebar-link">
                    <span class="w-5 text-center">＋</span> Daftarkan Kunjungan
                </a>
            @endif
        </nav>
    </aside>

    <div class="lg:pl-72">
        <header class="sticky top-0 z-30 flex h-20 items-center justify-between gap-4 border-b border-slate-200/70 bg-white/85 px-4 backdrop-blur-md sm:px-8">
            <div class="flex items-center gap-3">
                <button type="button" class="btn-secondary px-3 lg:hidden" x-on:click="sidebar = !sidebar" aria-label="Buka menu">☰</button>
                <div>
                    <p class="text-xs font-medium text-slate-400">{{ now()->translatedFormat('l, d F Y') }}</p>
                    <h1 class="text-lg font-semibold tracking-tight text-ink">@yield('heading', 'Dashboard')</h1>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('visitors.register') }}" class="hidden btn-gold sm:inline-flex">+ Kunjungan Baru</a>
                <div class="hidden text-right sm:block">
                    <p class="text-sm font-semibold text-ink">{{ $user?->name }}</p>
                    <p class="text-xs text-slate-400">{{ $user?->role?->label() }}</p>
                </div>
                <div class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-100 text-sm font-semibold text-gold-dark">
                    {{ strtoupper(mb_substr($user?->name ?? 'U', 0, 1)) }}
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary px-3" title="Keluar">Keluar</button>
                </form>
            </div>
        </header>

        <main class="mx-auto max-w-[1600px] px-4 py-7 sm:px-8">
            @if (session('success'))
                <div class="mb-5"><x-alert type="success" :message="session('success')" /></div>
            @endif
            @if (session('error'))
                <div class="mb-5"><x-alert type="error" :message="session('error')" /></div>
            @endif

            @yield('content')
        </main>
    </div>

    <div class="fixed inset-0 z-30 bg-ink/40 lg:hidden" x-show="sidebar" x-on:click="sidebar = false" x-cloak></div>
</div>

@stack('scripts')
</body>
</html>
