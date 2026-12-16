<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'POS') — Warmindo Permata</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body
    x-data="{
        isOnline: navigator.onLine,
        isSyncing: false,
        pendingSyncCount: 0,
        failedSyncCount: 0,
        printerConnected: false,
        printerName: localStorage.getItem('warmindo_printer_name') || '',
        syncToast: '',
        mobileMenuOpen: false,
        init() {
            window.addEventListener('online', () => {
                this.isOnline = true;
                window.WarmindoOffline?.syncQueue();
            });
            window.addEventListener('offline', () => this.isOnline = false);
            window.addEventListener('warmindo:sync-started', () => {
                this.isSyncing = true;
            });
            window.addEventListener('warmindo:sync-finished', () => {
                this.isSyncing = false;
            });
            window.addEventListener('warmindo:sync-updated', (e) => {
                this.pendingSyncCount = e.detail.count || 0;
                this.failedSyncCount = e.detail.failedCount ?? (e.detail.items || []).filter(i => i.status === 'FAILED').length;
            });
            window.addEventListener('warmindo:printer-updated', (e) => {
                this.printerConnected = e.detail.connected;
                this.printerName = e.detail.name;
            });
            window.addEventListener('warmindo:sync-completed', (e) => {
                this.syncToast = e.detail.syncedCount + ' transaksi offline berhasil disinkronkan ke server.';
                setTimeout(() => this.syncToast = '', 4000);
            });

            this.$nextTick(() => {
                if (window.WarmindoOffline) {
                    window.WarmindoOffline.notifyQueueUpdated();
                    if (navigator.onLine) {
                        window.WarmindoOffline.syncQueue();
                    }
                }
            });
        }
    }"
    class="min-h-screen bg-canvas text-ink-primary flex flex-col lg:flex-row">

    @php
        $user = auth()->user();
        $hasCustomers = \Illuminate\Support\Facades\Route::has('customers.index');
        $hasSuppliers = \Illuminate\Support\Facades\Route::has('suppliers.index');
        $hasExpenses  = \Illuminate\Support\Facades\Route::has('expenses.index');
        $hasAccounting = \Illuminate\Support\Facades\Route::has('accounting.index') && $user->hasMenu('reports');

        $navLinkClass = fn (bool $active) => $active
            ? 'bg-brand-tint text-brand-primary font-bold shadow-xs'
            : 'text-ink-secondary hover:bg-subtle hover:text-ink-primary font-medium';
    @endphp

    <!-- Desktop Left Sidebar (min-width: 1024px) -->
    <aside class="hidden lg:flex lg:flex-col lg:w-64 lg:fixed lg:inset-y-0 bg-surface border-r border-border z-30">
        <!-- Brand Header -->
        <div class="h-15 px-4 flex items-center gap-3 border-b border-border shrink-0">
            @if (file_exists(public_path('images/logo-warmindo.png')))
                <img src="{{ asset('images/logo-warmindo.png') }}" alt="Logo" class="w-9 h-9 rounded-control object-contain bg-subtle p-1 border border-border">
            @else
                <div class="w-9 h-9 rounded-control bg-brand-primary text-white font-bold text-sm flex items-center justify-center">WP</div>
            @endif
            <div class="min-w-0">
                <span class="font-bold text-sm tracking-tight text-ink-primary block truncate">Warmindo Permata</span>
                <span class="inline-block text-[10px] font-bold text-brand-primary uppercase tracking-wider">{{ $user->roleLabel() }}</span>
            </div>
        </div>

        <!-- Grouped Navigation -->
        <nav aria-label="Navigasi Utama" class="flex-1 px-3 py-4 space-y-5 overflow-y-auto">

            <!-- KELOMPOK 1: OPERASIONAL KASIR -->
            <div class="space-y-1">
                <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-ink-muted mb-1.5">Operasional Kasir</p>

                @if ($user->hasMenu('dashboard'))
                <a href="{{ route('dashboard.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('dashboard.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                    <span>Dashboard</span>
                </a>
                @endif

                @if ($user->hasMenu('pos'))
                <a href="{{ route('pos.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('pos.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    <span>Kasir (POS)</span>
                </a>
                @endif

                @if ($user->hasMenu('transactions'))
                <a href="{{ route('transactions.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('transactions.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                    <span>Riwayat Nota</span>
                </a>
                @endif

                @if ($hasCustomers)
                <a href="{{ route('customers.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('customers.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    <span>Data Pelanggan</span>
                </a>
                @endif

                @if ($user->hasMenu('shifts'))
                <a href="{{ route('shifts.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('shifts.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span>Tutup Kasir (Shift)</span>
                </a>
                @endif
            </div>

            <!-- KELOMPOK 2: GUDANG & MASTER DATA -->
            @if ($user->hasMenu('inventory') || $hasSuppliers || $user->hasMenu('catalog'))
            <div class="space-y-1">
                <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-ink-muted mb-1.5">Gudang &amp; Katalog</p>

                @if ($user->hasMenu('inventory'))
                <a href="{{ route('inventory.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('inventory.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>
                    <span>Stok &amp; Restock</span>
                </a>
                @endif

                @if ($hasSuppliers)
                <a href="{{ route('suppliers.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('suppliers.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                    <span>Data Supplier</span>
                </a>
                @endif

                @if ($user->hasMenu('catalog'))
                <a href="{{ route('catalog.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('catalog.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    <span>Menu &amp; Resep</span>
                </a>
                @endif
            </div>
            @endif

            <!-- KELOMPOK 3: KEUANGAN & LAPORAN -->
            @if ($hasExpenses || $user->hasMenu('recap') || $user->hasMenu('reports') || $hasAccounting)
            <div class="space-y-1">
                <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-ink-muted mb-1.5">Keuangan &amp; Laporan</p>

                @if ($hasExpenses)
                <a href="{{ route('expenses.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('expenses.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/></svg>
                    <span>Pengeluaran Usaha</span>
                </a>
                @endif

                @if ($user->hasMenu('recap'))
                <a href="{{ route('recap.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('recap.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <span>Rekap Penjualan</span>
                </a>
                @endif

                @if ($user->hasMenu('reports'))
                <a href="{{ route('reports.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('reports.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z"/></svg>
                    <span>Pusat Laporan</span>
                </a>
                @endif

                @if ($hasAccounting)
                <a href="{{ route('accounting.index') }}" class="flex items-center justify-between px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('accounting.*')) }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/></svg>
                        <span>Laporan Akuntansi</span>
                    </span>
                    <span class="px-1.5 py-0.5 rounded-badge text-[9px] font-bold bg-semantic-successBg text-semantic-successText">SAK</span>
                </a>
                @endif
            </div>
            @endif

            <!-- KELOMPOK 4: SISTEM & PENGGUNA -->
            @if ($user->hasMenu('printer') || $user->hasMenu('users'))
            <div class="space-y-1">
                <p class="px-3 text-[10px] font-bold uppercase tracking-wider text-ink-muted mb-1.5">Sistem</p>

                @if ($user->hasMenu('printer'))
                <a href="{{ route('settings.printer') }}" class="flex items-center justify-between px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('settings.*')) }}">
                    <span class="flex items-center gap-2.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                        <span>Printer &amp; Sync</span>
                    </span>
                    <span x-show="(pendingSyncCount + failedSyncCount) > 0" x-cloak x-text="pendingSyncCount + failedSyncCount"
                        :class="failedSyncCount > 0 ? 'bg-semantic-dangerBg text-semantic-dangerText' : 'bg-semantic-warningBg text-semantic-warningText'"
                        class="px-2 py-0.5 rounded-full font-mono text-[10px] font-bold"></span>
                </a>
                @endif

                @if ($user->hasMenu('users'))
                <a href="{{ route('users.index') }}" class="flex items-center gap-2.5 px-3 h-10 rounded-control text-xs transition-colors {{ $navLinkClass(request()->routeIs('users.*')) }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    <span>Manajemen User</span>
                </a>
                @endif
            </div>
            @endif
        </nav>

        <!-- Account Footer -->
        <div class="p-3 border-t border-border shrink-0">
            <div class="px-3 py-2 mb-2 rounded-control bg-subtle flex items-center gap-2.5">
                <div class="w-8 h-8 rounded-full bg-brand-tint text-brand-primary font-bold text-xs flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-ink-primary truncate">{{ $user->name }}</p>
                    <p class="text-[10px] text-ink-secondary font-mono truncate">{{ $user->username }} &bull; {{ $user->roleLabel() }}</p>
                </div>
            </div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="w-full h-9 px-3 rounded-control border border-border text-xs font-semibold text-ink-secondary hover:text-semantic-dangerText hover:border-semantic-dangerText transition-colors cursor-pointer">
                    Keluar Akun
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="flex-1 lg:pl-64 flex flex-col min-h-screen pb-16 lg:pb-0">
        <!-- TopStatusBar -->
        <header class="sticky top-0 z-20 h-14 bg-surface border-b border-border px-4 lg:px-6 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5 lg:hidden">
                <span class="font-bold text-sm text-ink-primary">Warmindo Permata</span>
                <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-badge bg-brand-tint text-brand-primary">{{ $user->roleLabel() }}</span>
            </div>

            <div class="hidden lg:block">
                <h1 class="text-base font-bold text-ink-primary">@yield('page_title', 'Operasional')</h1>
            </div>

            <div class="flex items-center gap-2">
                @if ($user->hasMenu('printer'))
                <a href="{{ route('settings.printer') }}"
                    :class="printerConnected ? 'bg-semantic-successBg text-semantic-successText' : 'bg-subtle text-ink-secondary hover:text-ink-primary'"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition-colors">
                    <span :class="printerConnected ? 'bg-semantic-successText' : 'bg-ink-muted'" class="w-2 h-2 rounded-full"></span>
                    <span x-text="printerConnected ? ('Printer: ' + printerName) : 'Printer'"></span>
                </a>
                @endif

                <!-- Connection & Sync Status Pill -->
                <a href="{{ $user->hasMenu('printer') ? route('settings.printer') : '#' }}"
                    :class="!isOnline ? 'bg-semantic-warningBg text-semantic-warningText' : (failedSyncCount > 0 ? 'bg-semantic-dangerBg text-semantic-dangerText' : ((isSyncing || pendingSyncCount > 0) ? 'bg-semantic-warningBg text-semantic-warningText' : 'bg-semantic-successBg text-semantic-successText'))"
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition-colors"
                    role="status">
                    <span :class="!isOnline ? 'bg-semantic-warningText' : (failedSyncCount > 0 ? 'bg-semantic-dangerText' : ((isSyncing || pendingSyncCount > 0) ? 'bg-semantic-warningText' : 'bg-semantic-successText'))" class="w-2 h-2 rounded-full"></span>
                    <span x-text="!isOnline ? ('Offline • ' + pendingSyncCount + ' Antrean') : (isSyncing ? ('Syncing (' + pendingSyncCount + ')...') : (pendingSyncCount > 0 ? ('Menunggu Sync (' + pendingSyncCount + ')') : (failedSyncCount > 0 ? ('Sync Gagal (' + failedSyncCount + ')') : 'Online')))"></span>
                </a>

                <!-- Mobile Logout -->
                <form method="POST" action="{{ route('logout') }}" class="lg:hidden">
                    @csrf
                    <button type="submit" class="px-2.5 py-1 rounded-badge border border-border text-xs font-semibold text-ink-secondary">
                        Keluar
                    </button>
                </form>
            </div>
        </header>

        <!-- Flash & Auto-Sync Notifications -->
        @if (session('success'))
        <div role="status" class="mx-4 lg:mx-6 mt-4 p-3.5 rounded-control bg-semantic-successBg text-semantic-successText text-sm font-semibold flex items-center justify-between">
            <span>{{ session('success') }}</span>
        </div>
        @endif

        <div x-show="syncToast" x-cloak role="status"
            class="mx-4 lg:mx-6 mt-4 p-3.5 rounded-control bg-semantic-successBg text-semantic-successText text-sm font-semibold">
            <span x-text="syncToast"></span>
        </div>

        @if ($errors->any())
        <div role="alert" class="mx-4 lg:mx-6 mt-4 p-3.5 rounded-control bg-semantic-dangerBg text-semantic-dangerText text-sm font-semibold">
            <ul class="list-disc list-inside space-y-0.5">
                @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <!-- Page Content -->
        <main class="flex-1 p-4 lg:p-6">
            @yield('content')
        </main>
    </div>

    <!-- Mobile Bottom Navigation Bar (< 1024px) -->
    <nav aria-label="Navigasi Bawah" class="lg:hidden fixed bottom-0 inset-x-0 h-15 bg-surface border-t border-border z-30 flex items-stretch">
        @if ($user->hasMenu('dashboard'))
        <a href="{{ route('dashboard.index') }}"
            class="flex-1 flex flex-col items-center justify-center text-[11px] font-semibold {{ request()->routeIs('dashboard.*') ? 'text-brand-primary bg-brand-tint/50' : 'text-ink-secondary' }}">
            <span>Dashboard</span>
        </a>
        @endif
        @if ($user->hasMenu('pos'))
        <a href="{{ route('pos.index') }}"
            class="flex-1 flex flex-col items-center justify-center text-[11px] font-semibold {{ request()->routeIs('pos.*') ? 'text-brand-primary bg-brand-tint/50' : 'text-ink-secondary' }}">
            <span>Kasir</span>
        </a>
        @endif
        @if ($user->hasMenu('transactions'))
        <a href="{{ route('transactions.index') }}"
            class="flex-1 flex flex-col items-center justify-center text-[11px] font-semibold {{ request()->routeIs('transactions.*') ? 'text-brand-primary bg-brand-tint/50' : 'text-ink-secondary' }}">
            <span>Nota</span>
        </a>
        @endif
        @if ($user->hasMenu('inventory'))
        <a href="{{ route('inventory.index') }}"
            class="flex-1 flex flex-col items-center justify-center text-[11px] font-semibold {{ request()->routeIs('inventory.*') ? 'text-brand-primary bg-brand-tint/50' : 'text-ink-secondary' }}">
            <span>Stok</span>
        </a>
        @endif
        <button type="button" @click="mobileMenuOpen = true"
            class="flex-1 flex flex-col items-center justify-center text-[11px] font-bold text-ink-primary bg-subtle/60 cursor-pointer">
            <span>Semua Menu</span>
        </button>
    </nav>

    <!-- Mobile Full Menu Drawer -->
    <div x-show="mobileMenuOpen" x-cloak class="lg:hidden fixed inset-0 z-50 bg-ink-primary/55 flex items-end">
        <div @click.away="mobileMenuOpen = false" class="w-full max-h-[82vh] overflow-y-auto bg-surface rounded-t-modal p-5 space-y-4">
            <div class="flex items-center justify-between border-b border-border pb-3">
                <div>
                    <p class="text-sm font-bold text-ink-primary">Semua Modul Sistem</p>
                    <p class="text-[11px] text-ink-secondary">{{ $user->name }} &bull; {{ $user->roleLabel() }}</p>
                </div>
                <button type="button" @click="mobileMenuOpen = false" class="px-3 py-1.5 rounded-badge bg-subtle text-xs font-bold text-ink-primary">Tutup</button>
            </div>

            <div class="grid grid-cols-2 gap-2 text-xs font-semibold">
                @if ($hasCustomers)
                    <a href="{{ route('customers.index') }}" class="p-3 rounded-control border border-border bg-canvas">Data Pelanggan</a>
                @endif
                @if ($user->hasMenu('shifts'))
                    <a href="{{ route('shifts.index') }}" class="p-3 rounded-control border border-border bg-canvas">Tutup Kasir (Shift)</a>
                @endif
                @if ($hasSuppliers)
                    <a href="{{ route('suppliers.index') }}" class="p-3 rounded-control border border-border bg-canvas">Data Supplier</a>
                @endif
                @if ($user->hasMenu('catalog'))
                    <a href="{{ route('catalog.index') }}" class="p-3 rounded-control border border-border bg-canvas">Menu &amp; Resep</a>
                @endif
                @if ($hasExpenses)
                    <a href="{{ route('expenses.index') }}" class="p-3 rounded-control border border-border bg-canvas">Pengeluaran Usaha</a>
                @endif
                @if ($user->hasMenu('recap'))
                    <a href="{{ route('recap.index') }}" class="p-3 rounded-control border border-border bg-canvas">Rekap Penjualan</a>
                @endif
                @if ($user->hasMenu('reports'))
                    <a href="{{ route('reports.index') }}" class="p-3 rounded-control border border-border bg-canvas">Pusat Laporan</a>
                @endif
                @if ($hasAccounting)
                    <a href="{{ route('accounting.index') }}" class="p-3 rounded-control border border-brand-primary/30 bg-brand-tint text-brand-primary font-bold">Laporan Akuntansi</a>
                @endif
                @if ($user->hasMenu('printer'))
                    <a href="{{ route('settings.printer') }}" class="p-3 rounded-control border border-border bg-canvas">Printer &amp; Sync</a>
                @endif
                @if ($user->hasMenu('users'))
                    <a href="{{ route('users.index') }}" class="p-3 rounded-control border border-border bg-canvas">Manajemen User</a>
                @endif
            </div>
        </div>
    </div>
</body>

</html>
