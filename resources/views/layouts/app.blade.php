<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'UMKM TJSL') - Sistem Kasir &amp; Inventori</title>
    @include('partials.design-system')
</head>
@php
    $isPosPage = request()->routeIs('pos.*') || request()->routeIs('transactions.*');
    $inPosWorkspace = request()->routeIs('pos.*') || request()->routeIs('transactions.*') || request()->routeIs('shifts.*');
    $hasOpenShift = auth()->check() && auth()->user()->isKasir() && auth()->user()->hasPosAccess()
        ? \App\Models\CashierShift::where('cashier_id', auth()->id())->where('status', 'open')->exists()
        : false;
@endphp
<body class="bg-canvas font-sans text-[#1E2433] antialiased overflow-hidden">
<div class="h-[100dvh] w-full flex overflow-hidden">
    <!-- Mobile Drawer Backdrop (<1024px) -->
    <div id="sidebarBackdrop"
         class="fixed inset-0 z-30 bg-slate-900/55 backdrop-blur-[2px] hidden lg:hidden"
         aria-hidden="true"></div>

    <!-- Collapsible 3D Charcoal Sidebar (Drawer on <1024px, Fixed-Height Flex Col on >=1024px) -->
    <aside id="appSidebar"
           data-is-pos="{{ $isPosPage ? '1' : '0' }}"
           class="fixed inset-y-0 left-0 z-40 h-[100dvh] -translate-x-full lg:translate-x-0 lg:static lg:h-full w-64 {{ $isPosPage ? 'lg:w-[72px]' : 'lg:w-60' }} sk-banner-dark !border-0 !border-r !border-[#2E374D] text-white flex flex-col shrink-0 transition-all duration-200 overflow-hidden">
        <div class="h-1.5 bg-gradient-to-r from-[#F59E0B] via-[#FCD34D] to-[#D97706] shrink-0"></div>

        <div class="px-3.5 py-3.5 border-b border-white/10 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-xl bg-gradient-to-b from-[#FBBF24] to-[#F59E0B] border border-[#D97706] flex items-center justify-center font-extrabold text-xs text-[#1E2433] shrink-0 shadow-md">
                    UT
                </div>
                <div class="sidebar-label {{ $isPosPage ? 'lg:hidden' : '' }} min-w-0">
                    <div class="font-extrabold text-base tracking-tight leading-tight truncate text-white">UMKM TJSL</div>
                    <div class="text-[11px] font-semibold text-[#FCD34D] truncate">
                        @if(auth()->user()->isAdmin())
                            Admin &amp; Laporan
                        @elseif($inPosWorkspace)
                            Kasir · Mode POS
                        @else
                            Kasir · Admin Toko
                        @endif
                    </div>
                </div>
            </div>
            <button type="button" id="sidebarToggleBtn" title="Lipat / Perluas Sidebar"
                    class="hidden lg:flex w-7 h-7 rounded-lg bg-white/10 hover:bg-[#F59E0B] text-slate-200 hover:text-[#1E2433] items-center justify-center shrink-0 transition shadow-sm">
                <svg id="sidebarChevron" class="w-4 h-4 transition-transform duration-200 {{ $isPosPage ? 'rotate-180' : '' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
                </svg>
            </button>
            <button type="button" id="mobileMenuCloseBtn" aria-label="Tutup menu navigasi"
                    class="flex lg:hidden w-7 h-7 rounded-lg bg-white/10 hover:bg-rose-500/80 text-slate-200 hover:text-white items-center justify-center shrink-0 transition shadow-sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <nav class="flex-1 min-h-0 px-2.5 py-3 space-y-1.5 text-sm overflow-y-auto">
            @if(auth()->user()->isKasir() && $inPosWorkspace)
                @php
                    $posMenus = [
                        ['route' => 'pos.index', 'match' => 'pos.*', 'label' => 'Kasir (POS)', 'icon' => 'M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z'],
                        ['route' => 'transactions.index', 'match' => 'transactions.*', 'label' => 'Riwayat Transaksi', 'icon' => 'M8 7h8m-8 4h8m-8 4h5m-8 6h14a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16z'],
                        ['route' => 'shifts.index', 'match' => 'shifts.*', 'label' => 'Tutup Kasir', 'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z'],
                    ];
                @endphp
                @foreach($posMenus as $menu)
                    @php $active = request()->routeIs($menu['match']); @endphp
                    <a href="{{ route($menu['route']) }}" title="{{ $menu['label'] }}"
                       class="sidebar-link flex items-center justify-between gap-3 px-3 {{ $isPosPage ? 'lg:justify-center lg:px-2' : '' }} py-2.5 rounded-xl transition {{ $active ? 'bg-gradient-to-b from-[#FBBF24] to-[#F59E0B] text-[#1E2433] font-extrabold shadow-md border-b-2 border-[#B45309]' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <span class="flex items-center gap-3 min-w-0">
                            <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['icon'] }}"/>
                            </svg>
                            <span class="sidebar-label {{ $isPosPage ? 'lg:hidden' : '' }} truncate">{{ $menu['label'] }}</span>
                        </span>
                        @if($menu['route'] === 'shifts.index' && $hasOpenShift)
                            <span class="sidebar-label {{ $isPosPage ? 'lg:hidden' : '' }} px-1.5 py-0.5 text-[10px] rounded-full bg-emerald-500/20 border border-emerald-400/50 text-emerald-200 font-bold">Aktif</span>
                        @endif
                    </a>
                @endforeach
            @elseif(auth()->user()->isKasir())
                @php
                    $adminMenus = [
                        ['route' => 'kasir.dashboard', 'match' => 'kasir.dashboard', 'label' => 'Dashboard', 'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
                        ['route' => 'products.index', 'match' => 'products.*', 'label' => 'Produk', 'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4'],
                        ['route' => 'distributors.index', 'match' => 'distributors.*', 'label' => 'Distributor', 'icon' => 'M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z'],
                        ['route' => 'receiving.index', 'match' => 'receiving.*', 'label' => 'Penerimaan Barang', 'icon' => 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
                        ['route' => 'opname.index', 'match' => 'opname.*', 'label' => 'Stok Opname', 'icon' => 'M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['route' => 'reports.index', 'match' => 'reports.*', 'label' => 'Laporan', 'icon' => 'M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z'],
                        ['route' => 'audit-logs.index', 'match' => 'audit-logs.*', 'label' => 'Audit Log', 'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
                        ['route' => 'users.index', 'match' => 'users.*', 'label' => 'Pengguna', 'icon' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z'],
                    ];
                @endphp
                @foreach($adminMenus as $menu)
                    @php $active = request()->routeIs($menu['match']); @endphp
                    <a href="{{ route($menu['route']) }}" title="{{ $menu['label'] }}"
                       class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ $active ? 'bg-gradient-to-b from-[#FBBF24] to-[#F59E0B] text-[#1E2433] font-extrabold shadow-md border-b-2 border-[#B45309]' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['icon'] }}"/>
                        </svg>
                        <span class="sidebar-label truncate">{{ $menu['label'] }}</span>
                    </a>
                @endforeach
            @elseif(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" title="Dashboard Admin"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.dashboard') ? 'bg-gradient-to-b from-[#FBBF24] to-[#F59E0B] text-[#1E2433] font-extrabold shadow-md border-b-2 border-[#B45309]' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/>
                    </svg>
                    <span class="sidebar-label truncate">Dashboard Admin</span>
                </a>
                <a href="{{ route('admin.payments.index') }}" title="Pembayaran QRIS"
                   class="sidebar-link flex items-center gap-3 px-3 py-2.5 rounded-xl transition {{ request()->routeIs('admin.payments.*') ? 'bg-gradient-to-b from-[#FBBF24] to-[#F59E0B] text-[#1E2433] font-extrabold shadow-md border-b-2 border-[#B45309]' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h8v8H3zM13 3h8v8h-8zM3 13h8v8H3zM15 13h2v2h-2zM19 13h2v2h-2zM15 17h2v4h-2zM19 17h2v4h-2z"/>
                    </svg>
                    <span class="sidebar-label truncate">Pembayaran QRIS</span>
                </a>
            @endif
        </nav>

        <!-- Mode Switcher & User Footer (Pinned at bottom of sidebar) -->
        <div class="p-3 border-t border-white/10 text-sm space-y-2.5 shrink-0 mt-auto">
            @if(auth()->user()->hasBothKasirAccess())
                @if($inPosWorkspace)
                    <a href="{{ route('kasir.dashboard') }}" title="Pindah ke Mode Admin Toko"
                       class="sidebar-link flex items-center justify-between gap-2 px-3 {{ $isPosPage ? 'lg:justify-center lg:px-2' : '' }} py-2 rounded-xl bg-white/10 hover:bg-[#FEF3C7] text-white hover:text-[#1E2433] border border-white/15 text-xs font-bold transition">
                        <span class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75"/>
                            </svg>
                            <span class="sidebar-label {{ $isPosPage ? 'lg:hidden' : '' }} truncate">Admin Toko</span>
                        </span>
                        <span class="sidebar-label {{ $isPosPage ? 'lg:hidden' : '' }}">→</span>
                    </a>
                @else
                    <a href="{{ route('pos.index') }}" title="Pindah ke Kasir (POS)"
                       class="sidebar-link flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-white/10 hover:bg-[#FEF3C7] text-white hover:text-[#1E2433] border border-white/15 text-xs font-bold transition">
                        <span class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                            </svg>
                            <span class="sidebar-label truncate">Kasir (POS)</span>
                        </span>
                        <span class="sidebar-label">→</span>
                    </a>
                @endif
            @endif

            <div class="sidebar-label {{ $isPosPage ? 'lg:hidden' : '' }} px-1 pt-1">
                <div class="font-semibold text-white truncate">{{ auth()->user()->name }}</div>
                <div class="text-xs font-mono text-slate-300 truncate">{{ '@'.auth()->user()->username }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" title="{{ $hasOpenShift ? 'Harap Tutup Kasir terlebih dahulu sebelum keluar' : 'Keluar' }}"
                        class="w-full py-2 px-2.5 rounded-xl bg-white/10 hover:bg-rose-600 text-slate-200 hover:text-white transition text-xs font-semibold flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/>
                    </svg>
                    <span class="sidebar-label {{ $isPosPage ? 'lg:hidden' : '' }}">Keluar</span>
                </button>
                @if($hasOpenShift)
                    <p class="sidebar-label {{ $isPosPage ? 'lg:hidden' : '' }} mt-1.5 text-[10px] text-center text-[#FCD34D] font-semibold">
                        Wajib Tutup Kasir sebelum keluar
                    </p>
                @endif
            </form>
        </div>
    </aside>

    <!-- Main Content (Single Independent Scroll Area) -->
    <div id="appMainScroll" class="flex-1 flex flex-col min-w-0 min-h-0 h-full overflow-y-auto">
        <header class="sticky top-0 z-10 bg-white/95 backdrop-blur-sm border-b border-[#CBD5E1] px-4 sm:px-5 py-3 flex flex-wrap items-center justify-between gap-3 shadow-[0_2px_8px_rgba(30,36,51,0.06)] shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button" id="mobileMenuOpenBtn"
                        aria-label="Buka menu navigasi"
                        aria-controls="appSidebar"
                        aria-expanded="false"
                        class="lg:hidden sk-btn-ghost w-9 h-9 shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                </button>
                <h1 class="text-base sm:text-lg font-extrabold tracking-tight text-[#1E2433] truncate">@yield('heading', 'UMKM TJSL')</h1>
                @if(auth()->user()->isKasir())
                    <span class="px-2.5 py-0.5 text-[11px] {{ $inPosWorkspace ? 'sk-badge-amber' : 'sk-badge-slate' }}">
                        {{ $inPosWorkspace ? 'Mode POS' : 'Mode Admin Toko' }}
                    </span>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                @yield('header_actions')
                @if(auth()->user()->hasBothKasirAccess())
                    @if($inPosWorkspace)
                        <a href="{{ route('kasir.dashboard') }}" class="sk-btn-secondary px-3.5 py-1.5 text-xs">
                            <span>Admin Toko</span>
                            <span>→</span>
                        </a>
                    @else
                        <a href="{{ route('pos.index') }}" class="sk-btn-secondary px-3.5 py-1.5 text-xs">
                            <span>Kasir (POS)</span>
                            <span>→</span>
                        </a>
                    @endif
                @endif
                <span class="hidden sm:inline text-xs font-semibold text-[#475569] sk-num">{{ now()->translatedFormat('d M Y, H:i') }}</span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-5">
            @if(session('login_success'))
                <div class="mb-4 rounded-2xl bg-gradient-to-b from-emerald-50 to-emerald-100/75 border border-emerald-300 border-b-2 border-b-emerald-400 px-4 py-3 text-sm font-semibold text-emerald-900 shadow-[0_6px_16px_-6px_rgba(16,185,129,0.28),inset_0_1px_0_rgba(255,255,255,0.9)] flex items-center gap-3">
                    <span class="w-6 h-6 rounded-lg bg-gradient-to-b from-emerald-400 to-emerald-600 border border-emerald-600 border-b-2 border-b-emerald-800 text-white flex items-center justify-center shrink-0 shadow-sm">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </span>
                    <span>{{ session('login_success') }}</span>
                </div>
            @endif

            @if(session('success'))
                <div class="mb-4 rounded-xl bg-emerald-50 border border-emerald-300 px-4 py-2.5 text-sm font-semibold text-emerald-900 shadow-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-300 px-4 py-2.5 text-sm font-semibold text-rose-900 shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-4 rounded-xl bg-rose-50 border border-rose-300 px-4 py-2.5 text-sm text-rose-900 shadow-sm">
                    <ul class="list-disc list-inside space-y-1 font-medium">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

@if(session('login_success'))
    <div id="loginSuccessModal"
         role="dialog"
         aria-modal="true"
         aria-labelledby="loginSuccessTitle"
         class="sk-modal-backdrop fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="sk-notif-popup w-full max-w-[430px]">
            <!-- Header Bar Pop-up Notification 3D -->
            <div class="sk-banner-dark px-5 py-2.5 flex items-center justify-between text-xs text-white">
                <span class="inline-flex items-center gap-2 font-bold tracking-wide text-[#FCD34D]">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-[0_0_8px_rgba(52,211,153,0.9)]"></span>
                    Notifikasi Sistem
                </span>
                <span class="text-[11px] font-semibold text-slate-300">UMKM TJSL</span>
            </div>

            <div class="p-7 sm:p-8 text-center">
                <!-- Medali Ikon 3D -->
                <div class="sk-notif-icon-3d mx-auto w-20 h-20 rounded-2xl flex items-center justify-center">
                    <svg class="w-10 h-10 text-white drop-shadow-sm" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>

                <div class="mt-5 inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-emerald-50 border border-emerald-300 border-b-2 border-b-emerald-400 text-[11px] font-extrabold uppercase tracking-wider text-emerald-800 shadow-sm">
                    Login Berhasil
                </div>

                <h2 id="loginSuccessTitle" class="mt-2.5 text-2xl font-extrabold tracking-tight text-[#1E2433]">Berhasil</h2>

                <div class="mt-3 rounded-xl bg-[#F1F5F9] border border-[#CBD5E1] shadow-[inset_0_1px_2px_rgba(30,36,51,0.08)] px-4 py-3 text-sm font-semibold text-[#1E2433]">
                    {{ session('login_success') }}
                </div>

                <button type="button" id="loginSuccessOkBtn" autofocus
                        class="sk-btn-emerald-3d mt-6 px-10 py-2.5 text-sm tracking-wide focus:outline-none focus:ring-2 focus:ring-emerald-400">
                    OK
                </button>
            </div>
        </div>
    </div>
@endif

<script>
(function () {
    const loginModal = document.getElementById('loginSuccessModal');
    const loginOkBtn = document.getElementById('loginSuccessOkBtn');
    if (loginModal && loginOkBtn) {
        const closeLoginModal = () => loginModal.remove();
        loginOkBtn.addEventListener('click', closeLoginModal);
        loginModal.addEventListener('click', (e) => {
            if (e.target === loginModal) closeLoginModal();
        });
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && document.body.contains(loginModal)) {
                closeLoginModal();
            }
        });
    }

    const sidebar = document.getElementById('appSidebar');
    const toggleBtn = document.getElementById('sidebarToggleBtn');
    const chevron = document.getElementById('sidebarChevron');
    const mobileOpenBtn = document.getElementById('mobileMenuOpenBtn');
    const mobileCloseBtn = document.getElementById('mobileMenuCloseBtn');
    const sidebarBackdrop = document.getElementById('sidebarBackdrop');
    if (!sidebar) return;

    const isPos = sidebar.dataset.isPos === '1';
    const storageKey = 'sikasir_sidebar_collapsed';

    function setCollapsed(collapsed) {
        const labels = sidebar.querySelectorAll('.sidebar-label');
        const links = sidebar.querySelectorAll('.sidebar-link');

        if (collapsed) {
            sidebar.classList.remove('lg:w-60');
            sidebar.classList.add('lg:w-[72px]');
            labels.forEach((el) => el.classList.add('lg:hidden'));
            links.forEach((el) => {
                el.classList.remove('lg:gap-3', 'lg:justify-between', 'lg:px-3');
                el.classList.add('lg:justify-center', 'lg:px-2');
            });
            chevron?.classList.add('rotate-180');
        } else {
            sidebar.classList.remove('lg:w-[72px]');
            sidebar.classList.add('lg:w-60');
            labels.forEach((el) => el.classList.remove('lg:hidden'));
            links.forEach((el) => {
                el.classList.add('lg:gap-3', 'lg:px-3');
                el.classList.remove('lg:justify-center', 'lg:px-2');
            });
            chevron?.classList.remove('rotate-180');
        }
        sidebar.dataset.collapsed = collapsed ? '1' : '0';
    }

    if (!isPos) {
        setCollapsed(localStorage.getItem(storageKey) === '1');
    } else {
        setCollapsed(true);
    }

    toggleBtn?.addEventListener('click', function () {
        const nextCollapsed = sidebar.dataset.collapsed !== '1';
        setCollapsed(nextCollapsed);
        if (!isPos) {
            localStorage.setItem(storageKey, nextCollapsed ? '1' : '0');
        }
    });

    function openMobileDrawer() {
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        sidebarBackdrop?.classList.remove('hidden');
        mobileOpenBtn?.setAttribute('aria-expanded', 'true');
    }

    function closeMobileDrawer() {
        sidebar.classList.add('-translate-x-full');
        sidebar.classList.remove('translate-x-0');
        sidebarBackdrop?.classList.add('hidden');
        mobileOpenBtn?.setAttribute('aria-expanded', 'false');
    }

    mobileOpenBtn?.addEventListener('click', openMobileDrawer);
    mobileCloseBtn?.addEventListener('click', closeMobileDrawer);
    sidebarBackdrop?.addEventListener('click', closeMobileDrawer);
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar.classList.contains('translate-x-0')) {
            closeMobileDrawer();
        }
    });
    sidebar.querySelectorAll('.sidebar-link').forEach((link) => {
        link.addEventListener('click', function () {
            if (window.innerWidth < 1024) {
                closeMobileDrawer();
            }
        });
    });
})();
</script>
@stack('scripts')
</body>
</html>
