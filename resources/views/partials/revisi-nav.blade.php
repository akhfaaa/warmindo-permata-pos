<a href="{{ route('customers.index') }}"
    class="flex items-center justify-between px-3.5 h-11 rounded-control text-sm font-semibold transition-colors {{ request()->routeIs('customers.*') ? 'bg-brand-tint text-brand-primary' : 'text-ink-secondary hover:bg-subtle hover:text-ink-primary' }}">
    <span>Data Pelanggan</span>
</a>

<a href="{{ route('suppliers.index') }}"
    class="flex items-center justify-between px-3.5 h-11 rounded-control text-sm font-semibold transition-colors {{ request()->routeIs('suppliers.*') ? 'bg-brand-tint text-brand-primary' : 'text-ink-secondary hover:bg-subtle hover:text-ink-primary' }}">
    <span>Supplier &amp; Restok</span>
</a>

<a href="{{ route('accounting.index') }}"
    class="flex items-center justify-between px-3.5 h-11 rounded-control text-sm font-semibold transition-colors {{ request()->routeIs('accounting.*') ? 'bg-brand-tint text-brand-primary' : 'text-ink-secondary hover:bg-subtle hover:text-ink-primary' }}">
    <span>Laporan Akuntansi</span>
</a>
