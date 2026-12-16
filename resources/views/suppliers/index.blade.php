@extends('layouts.app')

@section('title', 'Data Supplier & Harga Restok')
@section('page_title', 'Master Supplier & Perbandingan Harga — Warmindo Permata')

@section('content')
<div x-data="{
    activeTab: 'suppliers',
    addModal: false,
    editModal: false,
    editForm: { id: '', name: '', contact_person: '', phone: '', address: '', notes: '', is_active: true },
    openEdit(s) {
        this.editForm = {
            id: s.id,
            name: s.name,
            contact_person: s.contact_person || '',
            phone: s.phone || '',
            address: s.address || '',
            notes: s.notes || '',
            is_active: Boolean(s.is_active)
        };
        this.editModal = true;
    }
}" class="space-y-4">

    @if (session('success'))
        <div role="status" class="p-3.5 rounded-control bg-semantic-successBg text-semantic-successText text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="p-3.5 rounded-control bg-semantic-dangerBg text-semantic-dangerText text-xs font-semibold">
            <ul class="list-disc list-inside space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Tab Navigasi: Master Supplier vs Perbandingan Harga Restok -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex p-1 rounded-control bg-surface border border-border gap-1">
            <button
                type="button"
                @click="activeTab = 'suppliers'"
                :class="activeTab === 'suppliers' ? 'bg-brand-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                class="h-9 px-4 rounded-badge text-xs font-bold transition-colors cursor-pointer"
            >
                Daftar Supplier ({{ $suppliers->total() }})
            </button>
            <button
                type="button"
                @click="activeTab = 'comparison'"
                :class="activeTab === 'comparison' ? 'bg-brand-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                class="h-9 px-4 rounded-badge text-xs font-bold transition-colors cursor-pointer"
            >
                Perbandingan Harga Restok ({{ $priceComparisons->count() }})
            </button>
        </div>

        <button
            type="button"
            @click="addModal = true"
            class="h-10 px-4 rounded-control bg-brand-primary hover:bg-brand-hover text-white text-xs font-bold cursor-pointer"
        >
            + Tambah Supplier
        </button>
    </div>

    <!-- TAB 1: MASTER DATA SUPPLIER -->
    <div x-show="activeTab === 'suppliers'" class="space-y-4">
        <div class="bg-surface border border-border rounded-control p-4">
            <form method="GET" action="{{ route('suppliers.index') }}" class="flex items-center gap-2 max-w-md">
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama supplier, sales, atau nomor HP..."
                    class="w-full h-10 px-3 rounded-control border border-border-strong text-sm"
                >
                <button type="submit" class="h-10 px-4 rounded-control bg-subtle hover:bg-border text-xs font-bold text-ink-primary cursor-pointer">
                    Cari
                </button>
                @if ($search !== '')
                    <a href="{{ route('suppliers.index') }}" class="h-10 px-3 inline-flex items-center rounded-control border border-border text-xs font-semibold text-ink-secondary">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        <div class="bg-surface border border-border rounded-control overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-border bg-subtle/60 text-[11px] font-bold uppercase tracking-wider text-ink-secondary">
                            <th class="py-3 px-4">Nama Supplier / Toko</th>
                            <th class="py-3 px-4">Kontak / Sales</th>
                            <th class="py-3 px-4">Alamat &amp; Catatan</th>
                            <th class="py-3 px-4 text-right">Frekuensi Restok</th>
                            <th class="py-3 px-4 text-right">Total Belanja</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border text-sm">
                        @forelse ($suppliers as $supplier)
                            @php
                                $stat = $supplierStats->get($supplier->id);
                            @endphp
                            <tr class="hover:bg-subtle/40">
                                <td class="py-3 px-4 font-semibold text-ink-primary">{{ $supplier->name }}</td>
                                <td class="py-3 px-4 text-xs">
                                    <p class="font-semibold text-ink-primary">{{ $supplier->contact_person ?: '-' }}</p>
                                    <p class="font-mono text-ink-secondary">{{ $supplier->phone ?: '-' }}</p>
                                </td>
                                <td class="py-3 px-4 text-xs text-ink-secondary">
                                    <p>{{ $supplier->address ?: '-' }}</p>
                                    @if ($supplier->notes)
                                        <p class="text-[11px] text-ink-muted italic mt-0.5">{{ $supplier->notes }}</p>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono text-xs text-right font-semibold">
                                    {{ $stat->restock_count ?? 0 }}x
                                </td>
                                <td class="py-3 px-4 font-mono text-xs text-right font-bold text-ink-primary">
                                    Rp {{ number_format($stat->total_spend ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="px-2 py-0.5 rounded-badge text-[11px] font-bold {{ $supplier->is_active ? 'bg-semantic-successBg text-semantic-successText' : 'bg-subtle text-ink-muted' }}">
                                        {{ $supplier->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="py-3 px-4 text-right space-x-2 whitespace-nowrap">
                                    <button
                                        type="button"
                                        @click="openEdit({{ Js::from($supplier) }})"
                                        class="px-2.5 py-1 rounded-badge border border-border-strong text-xs font-semibold text-ink-primary hover:bg-subtle cursor-pointer"
                                    >
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('suppliers.destroy', $supplier) }}" class="inline"
                                          onsubmit="return confirm('Hapus supplier {{ $supplier->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1 rounded-badge bg-semantic-dangerBg text-semantic-dangerText text-xs font-semibold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="py-10 px-4 text-center text-sm text-ink-secondary">
                                    Belum ada data supplier. Tambahkan supplier (contoh: Agen Sembako, Grosir Mie, Pasar Subuh) untuk mencatat perbandingan harga restok.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($suppliers->hasPages())
                <div class="p-4 border-t border-border">
                    {{ $suppliers->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- TAB 2: ANALISIS PERBANDINGAN HARGA RESTOK ANTAR-SUPPLIER -->
    <div x-show="activeTab === 'comparison'" x-cloak class="bg-surface border border-border rounded-control overflow-hidden">
        <div class="p-4 border-b border-border bg-subtle/40">
            <h2 class="text-sm font-bold text-ink-primary">Perbandingan Harga Beli Bahan Baku per Supplier</h2>
            <p class="text-xs text-ink-secondary mt-0.5">
                Menampilkan harga beli terendah, rata-rata, tertinggi, dan selisih harga dari setiap transaksi restok bahan baku.
            </p>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-border bg-subtle/60 text-[11px] font-bold uppercase tracking-wider text-ink-secondary">
                        <th class="py-3 px-4">Bahan Baku</th>
                        <th class="py-3 px-4">Supplier</th>
                        <th class="py-3 px-4 text-right">Harga Terendah</th>
                        <th class="py-3 px-4 text-right">Rata-Rata</th>
                        <th class="py-3 px-4 text-right">Harga Tertinggi</th>
                        <th class="py-3 px-4 text-right">Selisih (Max - Min)</th>
                        <th class="py-3 px-4 text-center">Frekuensi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border text-sm">
                    @forelse ($priceComparisons as $row)
                        @php
                            $spread = (float) $row->max_unit_cost - (float) $row->min_unit_cost;
                        @endphp
                        <tr class="hover:bg-subtle/40">
                            <td class="py-3 px-4 font-semibold text-ink-primary">
                                {{ $row->ingredient_name }}
                                <span class="text-xs font-normal text-ink-muted">({{ $row->ingredient_unit }})</span>
                            </td>
                            <td class="py-3 px-4 text-xs font-semibold text-ink-secondary">{{ $row->supplier_name }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-right font-bold text-semantic-successText">
                                Rp {{ number_format($row->min_unit_cost, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-right text-ink-primary">
                                Rp {{ number_format($row->avg_unit_cost, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-right font-bold text-semantic-dangerText">
                                Rp {{ number_format($row->max_unit_cost, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-right">
                                @if ($spread > 0)
                                    <span class="px-2 py-0.5 rounded-badge bg-semantic-warningBg text-semantic-warningText font-bold">
                                        Rp {{ number_format($spread, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-ink-muted">Stabil (Rp 0)</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-center">{{ $row->purchase_count }}x</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 px-4 text-center text-sm text-ink-secondary">
                                Belum ada riwayat restok yang mencatat harga satuan dan supplier. Data akan otomatis terisi setelah input restok stok bahan baku diperbarui.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Supplier -->
    <div x-show="addModal" x-cloak class="fixed inset-0 z-50 bg-ink-primary/60 flex items-center justify-center p-4">
        <div @click.away="addModal = false" class="w-full max-w-md bg-surface border border-border rounded-modal shadow-floating p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-ink-primary">Tambah Supplier Baru</h2>
                <button type="button" @click="addModal = false" class="text-xs font-semibold text-ink-secondary cursor-pointer">Tutup</button>
            </div>

            <form method="POST" action="{{ route('suppliers.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Nama Supplier / Toko *</label>
                    <input type="text" name="name" required placeholder="Contoh: Agen Sembako Berkah"
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Nama Kontak / Sales</label>
                        <input type="text" name="contact_person" placeholder="Contoh: Pak Hendra"
                               class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">No. HP / WhatsApp</label>
                        <input type="text" name="phone" placeholder="Contoh: 081234567890"
                               class="w-full h-10 px-3 rounded-control border border-border-strong font-mono text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Alamat</label>
                    <input type="text" name="address" placeholder="Contoh: Jl. Pasar Lama, Banjarmasin"
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Catatan (Opsional)</label>
                    <input type="text" name="notes" placeholder="Contoh: Khusus Indomie & telur"
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="addModal = false" class="h-10 px-4 rounded-control border border-border text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="h-10 px-4 rounded-control bg-brand-primary text-white text-xs font-bold cursor-pointer">Simpan Supplier</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Supplier -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 bg-ink-primary/60 flex items-center justify-center p-4">
        <div @click.away="editModal = false" class="w-full max-w-md bg-surface border border-border rounded-modal shadow-floating p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-ink-primary">Edit Data Supplier</h2>
                <button type="button" @click="editModal = false" class="text-xs font-semibold text-ink-secondary cursor-pointer">Tutup</button>
            </div>

            <form method="POST" :action="'/suppliers/' + editForm.id" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Nama Supplier / Toko *</label>
                    <input type="text" name="name" x-model="editForm.name" required
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Nama Kontak / Sales</label>
                        <input type="text" name="contact_person" x-model="editForm.contact_person"
                               class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">No. HP / WhatsApp</label>
                        <input type="text" name="phone" x-model="editForm.phone"
                               class="w-full h-10 px-3 rounded-control border border-border-strong font-mono text-sm">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Alamat</label>
                    <input type="text" name="address" x-model="editForm.address"
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Catatan</label>
                    <input type="text" name="notes" x-model="editForm.notes"
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink-primary cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-border-strong">
                    <span>Status Supplier Aktif</span>
                </label>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="editModal = false" class="h-10 px-4 rounded-control border border-border text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="h-10 px-4 rounded-control bg-brand-primary text-white text-xs font-bold cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
