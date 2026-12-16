@extends('layouts.app')

@section('title', 'Pengeluaran Operasional')
@section('page_title', 'Pengeluaran Operasional & Non-Bahan')

@section('content')
<div x-data="{
    openCreateModal: false,
    openEditModal: false,
    editAction: '',
    editForm: {
        expense_date: '',
        category: '',
        title: '',
        amount: '',
        payment_method: 'CASH',
        notes: ''
    },
    startEdit(ds) {
        this.editAction = '/expenses/' + ds.id;
        this.editForm = {
            expense_date: ds.date,
            category: ds.category,
            title: ds.title,
            amount: ds.amount,
            payment_method: ds.method || 'CASH',
            notes: ds.notes || ''
        };
        this.openEditModal = true;
    }
}" class="max-w-7xl mx-auto space-y-6">

    <!-- Header & Tombol Tambah Pengeluaran -->
    <div class="bg-surface border border-border rounded-control p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-base font-bold text-ink-primary">Catatan Pengeluaran Operasional</h2>
            <p class="text-xs text-ink-secondary mt-0.5">Belanja perlengkapan dapur, bensin, gas, listrik, kemasan, dan biaya di luar bahan baku</p>
        </div>
        <button type="button"
                @click="openCreateModal = true"
                class="h-10 px-4 rounded-control bg-brand-primary hover:bg-brand-hover text-white text-xs font-bold inline-flex items-center justify-center gap-2 cursor-pointer shrink-0">
            <span>+ Catat Pengeluaran</span>
        </button>
    </div>

    <!-- Kartu Ringkasan Pengeluaran -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        <div class="bg-surface border border-border rounded-control p-4">
            <span class="text-[11px] font-bold uppercase text-ink-secondary block">Pengeluaran Non-Bahan (Operasional)</span>
            <span class="font-mono text-xl font-bold text-brand-primary mt-1 block">
                Rp {{ number_format($totalOperational, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-ink-muted">Perlengkapan dapur, bensin, gas, listrik, dll.</span>
        </div>

        <div class="bg-surface border border-border rounded-control p-4">
            <span class="text-[11px] font-bold uppercase text-ink-secondary block">Belanja Bahan Baku (Dari Stok)</span>
            <span class="font-mono text-xl font-bold text-ink-primary mt-1 block">
                Rp {{ number_format($totalIngredientPurchase, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-ink-muted">Tercatat otomatis dari restock bahan baku</span>
        </div>

        <div class="bg-surface border border-border rounded-control p-4">
            <span class="text-[11px] font-bold uppercase text-ink-secondary block">Total Seluruh Pengeluaran Warung</span>
            <span class="font-mono text-xl font-bold text-semantic-dangerText mt-1 block">
                Rp {{ number_format($grandTotalExpenses, 0, ',', '.') }}
            </span>
            <span class="text-[11px] text-ink-muted">Gabungan bahan baku + operasional periode ini</span>
        </div>
    </div>

    <!-- Rincian Per Kategori -->
    @if ($categorySummary->count() > 0)
        <div class="bg-surface border border-border rounded-control p-4 space-y-3">
            <span class="text-[11px] font-bold uppercase text-ink-secondary block">Rincian Pengeluaran Operasional per Kategori</span>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                @foreach ($categorySummary as $cat)
                    <div class="rounded-control bg-subtle border border-border p-3">
                        <div class="text-[11px] font-semibold text-ink-secondary truncate">{{ $cat['name'] }}</div>
                        <div class="font-mono text-sm font-bold text-ink-primary mt-1">Rp {{ number_format($cat['total'], 0, ',', '.') }}</div>
                        <div class="text-[11px] text-ink-muted mt-0.5">{{ $cat['count'] }} catatan</div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Filter Tanggal & Kategori -->
    <form method="GET" action="{{ route('expenses.index') }}" class="bg-surface border border-border rounded-control p-5">
        <div class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Dari Tanggal</label>
                <input type="date" name="start_date" value="{{ $startDate }}"
                       class="h-10 px-3 rounded-control border border-border-strong font-mono text-xs font-bold bg-surface text-ink-primary">
            </div>

            <div>
                <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Sampai Tanggal</label>
                <input type="date" name="end_date" value="{{ $endDate }}"
                       class="h-10 px-3 rounded-control border border-border-strong font-mono text-xs font-bold bg-surface text-ink-primary">
            </div>

            <div class="min-w-[200px]">
                <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Kategori</label>
                <select name="category"
                        class="w-full h-10 px-3 rounded-control border border-border-strong text-xs font-semibold bg-surface text-ink-primary">
                    <option value="all" {{ $selectedCategory === 'all' ? 'selected' : '' }}>Semua Kategori</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat }}" {{ $selectedCategory === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button type="submit"
                        class="h-10 px-5 rounded-control bg-brand-primary hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                    Terapkan Filter
                </button>
                <a href="{{ route('expenses.index') }}"
                   class="h-10 px-4 rounded-control border border-border-strong bg-subtle hover:bg-surface text-xs font-bold text-ink-primary inline-flex items-center">
                    Reset
                </a>
            </div>
        </div>
    </form>

    <!-- Tabel Riwayat Pengeluaran Operasional -->
    <div class="bg-surface border border-border rounded-control overflow-hidden">
        <div class="p-4 border-b border-border flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-ink-primary">Daftar Pengeluaran Operasional</h3>
                <p class="text-xs text-ink-secondary">Periode {{ $startDate }} sampai {{ $endDate }}</p>
            </div>
            <span class="font-mono text-xs font-bold text-ink-secondary">{{ $expenses->count() }} Catatan</span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-border bg-subtle text-[11px] font-bold uppercase text-ink-secondary">
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Kategori</th>
                        <th class="py-3 px-4">Keterangan Pengeluaran</th>
                        <th class="py-3 px-4">Sumber Dana</th>
                        <th class="py-3 px-4 text-right">Nominal</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($expenses as $item)
                        <tr class="hover:bg-subtle/40">
                            <td class="py-3 px-4 whitespace-nowrap font-mono text-xs font-bold text-ink-primary">
                                {{ $item->expense_date->format('d/m/Y') }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-badge bg-brand-tint text-brand-primary text-xs font-bold">
                                    {{ $item->category }}
                                </span>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-ink-primary">{{ $item->title }}</div>
                                @if ($item->notes)
                                    <div class="text-xs text-ink-secondary mt-0.5">{{ $item->notes }}</div>
                                @endif
                                <div class="text-[11px] text-ink-muted mt-0.5">Dicatat oleh: {{ $item->user->name ?? 'Admin' }}</div>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $item->payment_method === 'CASH' ? 'bg-semantic-successBg text-semantic-successText' : 'bg-semantic-infoBg text-semantic-infoText' }}">
                                    {{ $item->payment_method === 'CASH' ? 'Tunai / Laci Kas' : 'Transfer / QRIS' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-right font-mono font-bold text-semantic-dangerText">
                                Rp {{ number_format($item->amount, 0, ',', '.') }}
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap text-right">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            data-id="{{ $item->id }}"
                                            data-date="{{ $item->expense_date->format('Y-m-d') }}"
                                            data-category="{{ $item->category }}"
                                            data-title="{{ $item->title }}"
                                            data-amount="{{ $item->amount }}"
                                            data-method="{{ $item->payment_method }}"
                                            data-notes="{{ $item->notes }}"
                                            @click="startEdit($el.dataset)"
                                            class="px-3 py-1.5 rounded-control border border-semantic-infoText/30 bg-semantic-infoBg text-semantic-infoText text-xs font-bold cursor-pointer">
                                        Edit
                                    </button>
                                    <form method="POST" action="{{ route('expenses.destroy', $item->id) }}"
                                          onsubmit="return confirm('Hapus catatan pengeluaran ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-control border border-semantic-dangerText/30 bg-semantic-dangerBg text-semantic-dangerText text-xs font-bold cursor-pointer">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-8 text-center text-xs text-ink-muted">
                                Belum ada catatan pengeluaran operasional pada rentang tanggal ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL TAMBAH PENGELUARAN -->
    <div x-show="openCreateModal" x-cloak
         style="background-color: rgba(28, 25, 23, 0.55);"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click.away="openCreateModal = false"
             class="bg-surface border border-border rounded-control max-w-md w-full p-5 shadow-lg">
            <div class="flex items-center justify-between pb-3 border-b border-border">
                <h3 class="text-base font-bold text-ink-primary">Catat Pengeluaran Operasional</h3>
                <button type="button" @click="openCreateModal = false" class="text-ink-muted hover:text-ink-primary text-lg font-bold cursor-pointer">&times;</button>
            </div>

            <form method="POST" action="{{ route('expenses.store') }}" class="space-y-4 mt-4">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Tanggal</label>
                        <input type="date" name="expense_date" value="{{ date('Y-m-d') }}" required
                               class="w-full h-10 px-3 rounded-control border border-border-strong font-mono text-xs font-bold bg-surface text-ink-primary">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Sumber Dana</label>
                        <select name="payment_method"
                                class="w-full h-10 px-3 rounded-control border border-border-strong text-xs font-semibold bg-surface text-ink-primary">
                            <option value="CASH">Tunai / Laci Kas</option>
                            <option value="TRANSFER">Transfer / Non-Tunai</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Kategori Pengeluaran</label>
                    <select name="category" required
                            class="w-full h-10 px-3 rounded-control border border-border-strong text-xs font-semibold bg-surface text-ink-primary">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Nama / Keperluan Pengeluaran</label>
                    <input type="text" name="title" required placeholder="Contoh: Beli Bensin Motor / Wajan Baru / Gas LPG 3kg"
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-xs bg-surface text-ink-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Nominal Biaya (Rp)</label>
                    <input type="number" name="amount" min="1" step="1" required placeholder="Contoh: 25000"
                           class="w-full h-10 px-3 rounded-control border border-border-strong font-mono text-xs font-bold bg-surface text-ink-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Catatan Tambahan (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Keterangan toko atau detail nota..."
                              class="w-full p-3 rounded-control border border-border-strong text-xs bg-surface text-ink-primary"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-border">
                    <button type="button" @click="openCreateModal = false"
                            class="h-10 px-4 rounded-control border border-border-strong bg-subtle hover:bg-surface text-xs font-bold text-ink-primary cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="h-10 px-4 rounded-control bg-brand-primary hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                        Simpan Pengeluaran
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT PENGELUARAN -->
    <div x-show="openEditModal" x-cloak
         style="background-color: rgba(28, 25, 23, 0.55);"
         class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div @click.away="openEditModal = false"
             class="bg-surface border border-border rounded-control max-w-md w-full p-5 shadow-lg">
            <div class="flex items-center justify-between pb-3 border-b border-border">
                <h3 class="text-base font-bold text-ink-primary">Edit Pengeluaran Operasional</h3>
                <button type="button" @click="openEditModal = false" class="text-ink-muted hover:text-ink-primary text-lg font-bold cursor-pointer">&times;</button>
            </div>

            <form method="POST" :action="editAction" class="space-y-4 mt-4">
                @csrf
                @method('PUT')
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Tanggal</label>
                        <input type="date" name="expense_date" x-model="editForm.expense_date" required
                               class="w-full h-10 px-3 rounded-control border border-border-strong font-mono text-xs font-bold bg-surface text-ink-primary">
                    </div>
                    <div>
                        <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Sumber Dana</label>
                        <select name="payment_method" x-model="editForm.payment_method"
                                class="w-full h-10 px-3 rounded-control border border-border-strong text-xs font-semibold bg-surface text-ink-primary">
                            <option value="CASH">Tunai / Laci Kas</option>
                            <option value="TRANSFER">Transfer / Non-Tunai</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Kategori Pengeluaran</label>
                    <select name="category" x-model="editForm.category" required
                            class="w-full h-10 px-3 rounded-control border border-border-strong text-xs font-semibold bg-surface text-ink-primary">
                        @foreach ($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Nama / Keperluan Pengeluaran</label>
                    <input type="text" name="title" x-model="editForm.title" required
                           class="w-full h-10 px-3 rounded-control border border-border-strong text-xs bg-surface text-ink-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Nominal Biaya (Rp)</label>
                    <input type="number" name="amount" x-model="editForm.amount" min="1" step="1" required
                           class="w-full h-10 px-3 rounded-control border border-border-strong font-mono text-xs font-bold bg-surface text-ink-primary">
                </div>

                <div>
                    <label class="block text-[11px] font-bold uppercase text-ink-secondary mb-1">Catatan Tambahan</label>
                    <textarea name="notes" x-model="editForm.notes" rows="2"
                              class="w-full p-3 rounded-control border border-border-strong text-xs bg-surface text-ink-primary"></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2 border-t border-border">
                    <button type="button" @click="openEditModal = false"
                            class="h-10 px-4 rounded-control border border-border-strong bg-subtle hover:bg-surface text-xs font-bold text-ink-primary cursor-pointer">
                        Batal
                    </button>
                    <button type="submit"
                            class="h-10 px-4 rounded-control bg-brand-primary hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection