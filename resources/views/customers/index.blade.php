@extends('layouts.app')

@section('title', 'Data Pelanggan')
@section('page_title', 'Master Data Pelanggan — Warmindo Permata')

@section('content')
<div x-data="{
    addModal: false,
    editModal: false,
    editForm: { id: '', name: '', phone: '', notes: '', is_active: true },
    openEdit(c) {
        this.editForm = {
            id: c.id,
            name: c.name,
            phone: c.phone || '',
            notes: c.notes || '',
            is_active: Boolean(c.is_active)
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

    <!-- Toolbar Pencarian & Tambah Pelanggan -->
    <div class="bg-surface border border-border rounded-control p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <form method="GET" action="{{ route('customers.index') }}" class="flex-1 flex items-center gap-2 max-w-md">
            <input
                type="search"
                name="q"
                value="{{ $search }}"
                placeholder="Cari nama atau nomor HP pelanggan..."
                class="w-full h-10 px-3 rounded-control border border-border-strong text-sm"
            >
            <button type="submit" class="h-10 px-4 rounded-control bg-subtle hover:bg-border text-xs font-bold text-ink-primary cursor-pointer">
                Cari
            </button>
            @if ($search !== '')
                <a href="{{ route('customers.index') }}" class="h-10 px-3 inline-flex items-center rounded-control border border-border text-xs font-semibold text-ink-secondary">
                    Reset
                </a>
            @endif
        </form>

        <button
            type="button"
            @click="addModal = true"
            class="h-10 px-4 rounded-control bg-brand-primary hover:bg-brand-hover text-white text-xs font-bold cursor-pointer"
        >
            + Tambah Pelanggan
        </button>
    </div>

    <!-- Tabel Daftar Pelanggan -->
    <div class="bg-surface border border-border rounded-control overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-border bg-subtle/60 text-[11px] font-bold uppercase tracking-wider text-ink-secondary">
                        <th class="py-3 px-4">Nama Pelanggan</th>
                        <th class="py-3 px-4">No. HP / WhatsApp</th>
                        <th class="py-3 px-4">Catatan</th>
                        <th class="py-3 px-4 text-right">Jumlah Transaksi</th>
                        <th class="py-3 px-4 text-right">Total Belanja</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border text-sm">
                    @forelse ($customers as $customer)
                        <tr class="hover:bg-subtle/40">
                            <td class="py-3 px-4 font-semibold text-ink-primary">{{ $customer->name }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-ink-secondary">{{ $customer->phone ?: '-' }}</td>
                            <td class="py-3 px-4 text-xs text-ink-secondary">{{ $customer->notes ?: '-' }}</td>
                            <td class="py-3 px-4 font-mono text-xs text-right font-semibold">{{ $customer->transactions_count }}x</td>
                            <td class="py-3 px-4 font-mono text-xs text-right font-bold text-ink-primary">
                                Rp {{ number_format($customer->transactions_sum_total_amount ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span class="px-2 py-0.5 rounded-badge text-[11px] font-bold {{ $customer->is_active ? 'bg-semantic-successBg text-semantic-successText' : 'bg-subtle text-ink-muted' }}">
                                    {{ $customer->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right space-x-2 whitespace-nowrap">
                                <button
                                    type="button"
                                    @click="openEdit({{ Js::from($customer) }})"
                                    class="px-2.5 py-1 rounded-badge border border-border-strong text-xs font-semibold text-ink-primary hover:bg-subtle cursor-pointer"
                                >
                                    Edit
                                </button>
                                <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="inline"
                                      onsubmit="return confirm('Hapus data pelanggan {{ $customer->name }}?')">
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
                                Belum ada data pelanggan terdaftar. Transaksi tanpa pilihan pelanggan otomatis tercatat sebagai <strong>Pelanggan Umum</strong>.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($customers->hasPages())
            <div class="p-4 border-t border-border">
                {{ $customers->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Tambah Pelanggan -->
    <div x-show="addModal" x-cloak class="fixed inset-0 z-50 bg-ink-primary/60 flex items-center justify-center p-4">
        <div @click.away="addModal = false" class="w-full max-w-md bg-surface border border-border rounded-modal shadow-floating p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-ink-primary">Tambah Pelanggan Baru</h2>
                <button type="button" @click="addModal = false" class="text-xs font-semibold text-ink-secondary cursor-pointer">Tutup</button>
            </div>

            <form method="POST" action="{{ route('customers.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Nama Pelanggan *</label>
                    <input type="text" name="name" required placeholder="Contoh: Budi Santoso"
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">No. HP / WhatsApp</label>
                    <input type="text" name="phone" placeholder="Contoh: 081234567890"
                           class="w-full h-10 px-3 rounded-control border border-border-strong font-mono text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Catatan (Opsional)</label>
                    <input type="text" name="notes" placeholder="Contoh: Mahasiswa UNISKA / Langganan"
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <div class="pt-2 flex justify-end gap-2">
                    <button type="button" @click="addModal = false" class="h-10 px-4 rounded-control border border-border text-xs font-semibold cursor-pointer">Batal</button>
                    <button type="submit" class="h-10 px-4 rounded-control bg-brand-primary text-white text-xs font-bold cursor-pointer">Simpan Pelanggan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Pelanggan -->
    <div x-show="editModal" x-cloak class="fixed inset-0 z-50 bg-ink-primary/60 flex items-center justify-center p-4">
        <div @click.away="editModal = false" class="w-full max-w-md bg-surface border border-border rounded-modal shadow-floating p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-base font-bold text-ink-primary">Edit Data Pelanggan</h2>
                <button type="button" @click="editModal = false" class="text-xs font-semibold text-ink-secondary cursor-pointer">Tutup</button>
            </div>

            <form method="POST" :action="'/customers/' + editForm.id" class="space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Nama Pelanggan *</label>
                    <input type="text" name="name" x-model="editForm.name" required
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">No. HP / WhatsApp</label>
                    <input type="text" name="phone" x-model="editForm.phone"
                           class="w-full h-10 px-3 rounded-control border border-border-strong font-mono text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase text-ink-secondary mb-1">Catatan</label>
                    <input type="text" name="notes" x-model="editForm.notes"
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-sm">
                </div>
                <label class="inline-flex items-center gap-2 text-xs font-semibold text-ink-primary cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" x-model="editForm.is_active" class="rounded border-border-strong">
                    <span>Status Pelanggan Aktif</span>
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
