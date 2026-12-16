@extends('layouts.app')

@section('title', 'Laporan Keuangan Akuntansi')
@section('page_title', 'Laporan Keuangan Standar Akuntansi — Warmindo Permata')

@section('content')
@php
    $is     = $statements['income_statement'];
    $eq     = $statements['equity_statement'];
    $bs     = $statements['balance_sheet'];
    $jr     = $statements['journal'];
    $period = $statements['period'];
@endphp

<style>
    @media print {
        aside, header, nav, .no-print { display: none !important; }
        body, main { background: #ffffff !important; padding: 0 !important; margin: 0 !important; }
        .lg\:pl-60 { padding-left: 0 !important; }
        .print-break-inside { break-inside: avoid; }
    }
</style>

<div x-data="{ activeSection: 'all' }" class="space-y-5">

    <!-- Filter Periode & Tombol Cetak -->
    <div class="no-print bg-surface border border-border rounded-control p-4 flex flex-col lg:flex-row lg:items-end justify-between gap-4">
        <form method="GET" action="{{ route('accounting.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-ink-secondary mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" value="{{ $startDate }}"
                       class="h-10 px-3 rounded-control border border-border-strong text-sm font-mono">
            </div>
            <div>
                <label class="block text-[11px] font-bold uppercase tracking-wider text-ink-secondary mb-1">Tanggal Akhir</label>
                <input type="date" name="end_date" value="{{ $endDate }}"
                       class="h-10 px-3 rounded-control border border-border-strong text-sm font-mono">
            </div>
            <button type="submit" class="h-10 px-4 rounded-control bg-brand-primary hover:bg-brand-hover text-white text-xs font-bold cursor-pointer">
                Tampilkan Laporan
            </button>
            <a href="{{ route('accounting.index', ['start_date' => now()->toDateString(), 'end_date' => now()->toDateString()]) }}"
               class="h-10 px-3 inline-flex items-center rounded-control border border-border-strong bg-subtle text-xs font-semibold text-ink-primary">
                Hari Ini
            </a>
            <a href="{{ route('accounting.index') }}"
               class="h-10 px-3 inline-flex items-center rounded-control border border-border-strong bg-subtle text-xs font-semibold text-ink-primary">
                Bulan Ini
            </a>
        </form>

        <button type="button" onclick="window.print()"
                class="h-10 px-4 rounded-control border border-border-strong bg-surface hover:bg-subtle text-ink-primary text-xs font-bold cursor-pointer">
            Cetak / Simpan PDF
        </button>
    </div>

    <!-- Header Judul Resmi Laporan Keuangan -->
    <div class="bg-surface border border-border rounded-control p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-wider text-brand-primary">WARMINDO PERMATA</p>
            <h2 class="text-lg font-bold text-ink-primary mt-0.5">Paket Laporan Keuangan Usaha (SAK EMKM)</h2>
            <p class="text-xs text-ink-secondary mt-0.5">Periode Laporan: <strong>{{ $period['label'] }}</strong></p>
        </div>

        <div class="flex flex-col sm:items-end gap-1">
            @if ($bs['is_balanced'] && $jr['is_balanced'])
                <span class="px-3 py-1.5 rounded-full bg-semantic-successBg text-semantic-successText text-xs font-bold">
                    STATUS NERACA &amp; JURNAL: SEIMBANG (BALANCE)
                </span>
            @else
                <span class="px-3 py-1.5 rounded-full bg-semantic-dangerBg text-semantic-dangerText text-xs font-bold">
                    PERLU REKONSILIASI (SELISIH: Rp {{ number_format(abs($bs['difference']), 0, ',', '.') }})
                </span>
            @endif
            <span class="text-[11px] font-mono text-ink-secondary">
                Persamaan: Aset (Rp {{ number_format($bs['assets']['total_assets'], 0, ',', '.') }}) = Kewajiban + Ekuitas (Rp {{ number_format($bs['total_liabilities_and_equity'], 0, ',', '.') }})
            </span>
        </div>
    </div>

    <!-- 4 Kartu Ringkasan Utama -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="bg-surface border border-border rounded-control p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-secondary">Pendapatan Usaha</p>
            <p class="font-mono tabular-nums text-xl font-bold text-ink-primary mt-1">
                Rp {{ number_format($is['total_revenue'], 0, ',', '.') }}
            </p>
            <p class="text-[11px] text-ink-muted mt-1">{{ $is['transaction_count'] }} transaksi lunas</p>
        </div>

        <div class="bg-surface border border-border rounded-control p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-secondary">Laba / (Rugi) Bersih</p>
            <p class="font-mono tabular-nums text-xl font-bold mt-1 {{ $is['net_income'] >= 0 ? 'text-semantic-successText' : 'text-semantic-dangerText' }}">
                Rp {{ number_format($is['net_income'], 0, ',', '.') }}
            </p>
            <p class="text-[11px] text-ink-muted mt-1">Laba Kotor: Rp {{ number_format($is['gross_profit'], 0, ',', '.') }}</p>
        </div>

        <div class="bg-surface border border-border rounded-control p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-secondary">Total Aset (Aktiva)</p>
            <p class="font-mono tabular-nums text-xl font-bold text-ink-primary mt-1">
                Rp {{ number_format($bs['assets']['total_assets'], 0, ',', '.') }}
            </p>
            <p class="text-[11px] text-ink-muted mt-1">Kas + Nilai Persediaan Bahan</p>
        </div>

        <div class="bg-surface border border-border rounded-control p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-ink-secondary">Total Kewajiban &amp; Ekuitas</p>
            <p class="font-mono tabular-nums text-xl font-bold text-brand-primary mt-1">
                Rp {{ number_format($bs['total_liabilities_and_equity'], 0, ',', '.') }}
            </p>
            <p class="text-[11px] text-ink-muted mt-1">Modal Akhir Pemilik</p>
        </div>
    </div>

    <!-- Filter Tampilan Bagian Laporan -->
    <div class="no-print flex flex-wrap gap-1.5 p-1 rounded-control bg-surface border border-border w-fit">
        <button type="button" @click="activeSection = 'all'"
                :class="activeSection === 'all' ? 'bg-brand-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                class="h-9 px-3.5 rounded-badge text-xs font-bold cursor-pointer">Semua Laporan</button>
        <button type="button" @click="activeSection = 'balance_sheet'"
                :class="activeSection === 'balance_sheet' ? 'bg-brand-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                class="h-9 px-3.5 rounded-badge text-xs font-bold cursor-pointer">1. Neraca (Posisi Keuangan)</button>
        <button type="button" @click="activeSection = 'income_statement'"
                :class="activeSection === 'income_statement' ? 'bg-brand-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                class="h-9 px-3.5 rounded-badge text-xs font-bold cursor-pointer">2. Laba Rugi</button>
        <button type="button" @click="activeSection = 'equity_statement'"
                :class="activeSection === 'equity_statement' ? 'bg-brand-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                class="h-9 px-3.5 rounded-badge text-xs font-bold cursor-pointer">3. Perubahan Ekuitas</button>
        <button type="button" @click="activeSection = 'journal'"
                :class="activeSection === 'journal' ? 'bg-brand-primary text-white' : 'text-ink-secondary hover:text-ink-primary'"
                class="h-9 px-3.5 rounded-badge text-xs font-bold cursor-pointer">4. Jurnal Umum</button>
    </div>

    <!-- 1. NERACA / LAPORAN POSISI KEUANGAN (BALANCE SHEET) -->
    <section x-show="activeSection === 'all' || activeSection === 'balance_sheet'" class="print-break-inside bg-surface border border-border rounded-control overflow-hidden">
        <div class="p-4 border-b border-border bg-subtle/60 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-ink-primary">1. NERACA (LAPORAN POSISI KEUANGAN)</h3>
                <p class="text-xs text-ink-secondary">Per {{ \Illuminate\Support\Carbon::parse($endDate)->translatedFormat('d F Y') }}</p>
            </div>
            <span class="px-2.5 py-1 rounded-badge text-[11px] font-bold bg-semantic-successBg text-semantic-successText">
                ASET = KEWAJIBAN + EKUITAS
            </span>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-border">
            <!-- SISI KIRI: ASET (AKTIVA) -->
            <div class="p-4 flex flex-col justify-between space-y-4">
                <div class="space-y-2 text-sm">
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-secondary border-b border-border pb-1.5">ASET (AKTIVA)</p>
                    <p class="text-xs font-bold text-ink-primary pt-1">Aset Lancar</p>
                    <div class="flex justify-between pl-3 text-ink-secondary">
                        <span>1-101 Kas Laci Operasional (Tunai)</span>
                        <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($bs['assets']['cash_on_hand'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pl-3 text-ink-secondary">
                        <span>1-102 Kas Bank / Saldo QRIS</span>
                        <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($bs['assets']['bank_qris'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pl-3 text-ink-secondary">
                        <span>1-103 Persediaan Bahan Baku Akhir</span>
                        <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($bs['assets']['ending_inventory'], 0, ',', '.') }}</span>
                    </div>
                </div>

                <div class="pt-3 border-t-2 border-border-strong flex items-center justify-between font-bold text-sm bg-subtle/50 p-3 rounded-badge">
                    <span>TOTAL ASET</span>
                    <span class="font-mono tabular-nums text-base text-ink-primary">
                        Rp {{ number_format($bs['assets']['total_assets'], 0, ',', '.') }}
                    </span>
                </div>
            </div>

            <!-- SISI KANAN: KEWAJIBAN & EKUITAS (PASIVA) -->
            <div class="p-4 flex flex-col justify-between space-y-4">
                <div class="space-y-2 text-sm">
                    <p class="text-xs font-bold uppercase tracking-wider text-ink-secondary border-b border-border pb-1.5">KEWAJIBAN &amp; EKUITAS (PASIVA)</p>
                    <p class="text-xs font-bold text-ink-primary pt-1">Kewajiban Lancar</p>
                    <div class="flex justify-between pl-3 text-ink-secondary">
                        <span>2-101 Utang Usaha / Supplier</span>
                        <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($bs['liabilities']['accounts_payable'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pl-3 font-semibold text-xs text-ink-primary pt-1">
                        <span>Jumlah Kewajiban</span>
                        <span class="font-mono tabular-nums">Rp {{ number_format($bs['liabilities']['total_liabilities'], 0, ',', '.') }}</span>
                    </div>

                    <p class="text-xs font-bold text-ink-primary pt-2">Ekuitas Pemilik</p>
                    <div class="flex justify-between pl-3 text-ink-secondary">
                        <span>3-101 Modal Shift Disetor</span>
                        <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($bs['equity']['paid_in_capital'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pl-3 text-ink-secondary">
                        <span>3-102 Saldo Awal Persediaan</span>
                        <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($bs['equity']['beginning_inventory_equity'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between pl-3 text-ink-secondary">
                        <span>3-201 Laba / (Rugi) Periode Berjalan</span>
                        <span class="font-mono tabular-nums {{ $bs['equity']['current_earnings'] >= 0 ? 'text-semantic-successText' : 'text-semantic-dangerText' }}">
                            Rp {{ number_format($bs['equity']['current_earnings'], 0, ',', '.') }}
                        </span>
                    </div>
                </div>

                <div class="pt-3 border-t-2 border-border-strong flex items-center justify-between font-bold text-sm bg-subtle/50 p-3 rounded-badge">
                    <span>TOTAL KEWAJIBAN &amp; EKUITAS</span>
                    <span class="font-mono tabular-nums text-base text-brand-primary">
                        Rp {{ number_format($bs['total_liabilities_and_equity'], 0, ',', '.') }}
                    </span>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. LAPORAN LABA RUGI & 3. PERUBAHAN EKUITAS -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- LAPORAN LABA RUGI -->
        <section x-show="activeSection === 'all' || activeSection === 'income_statement'" class="print-break-inside bg-surface border border-border rounded-control overflow-hidden">
            <div class="p-4 border-b border-border bg-subtle/60">
                <h3 class="text-sm font-bold text-ink-primary">2. LAPORAN LABA RUGI (INCOME STATEMENT)</h3>
                <p class="text-xs text-ink-secondary">Periode {{ $period['label'] }}</p>
            </div>

            <div class="p-4 space-y-2.5 text-sm">
                <p class="text-xs font-bold uppercase text-ink-secondary">Pendapatan Usaha</p>
                <div class="flex justify-between pl-3 text-ink-secondary">
                    <span>Penjualan Tunai (Cash)</span>
                    <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($is['cash_revenue'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between pl-3 text-ink-secondary">
                    <span>Penjualan Non-Tunai (QRIS)</span>
                    <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($is['qris_revenue'], 0, ',', '.') }}</span>
                </div>
                <div class="flex justify-between font-bold border-t border-border pt-2">
                    <span>Total Pendapatan Usaha</span>
                    <span class="font-mono tabular-nums">Rp {{ number_format($is['total_revenue'], 0, ',', '.') }}</span>
                </div>

                <p class="text-xs font-bold uppercase text-ink-secondary pt-2">Harga Pokok Penjualan (HPP)</p>
                <div class="flex justify-between pl-3 text-ink-secondary">
                    <span>5-101 Pemakaian Bahan Baku Terjual</span>
                    <span class="font-mono tabular-nums text-semantic-dangerText">(Rp {{ number_format($is['total_cogs'], 0, ',', '.') }})</span>
                </div>
                <div class="flex justify-between font-bold border-t border-border pt-2 bg-subtle/40 px-2 py-1.5 rounded-badge">
                    <span>LABA KOTOR (GROSS PROFIT)</span>
                    <span class="font-mono tabular-nums">Rp {{ number_format($is['gross_profit'], 0, ',', '.') }}</span>
                </div>

                <p class="text-xs font-bold uppercase text-ink-secondary pt-2">Beban Operasional Usaha</p>
                @forelse ($is['expenses_by_category'] as $exp)
                    <div class="flex justify-between pl-3 text-ink-secondary">
                        <span>Beban {{ $exp->category }}</span>
                        <span class="font-mono tabular-nums text-semantic-dangerText">(Rp {{ number_format($exp->total, 0, ',', '.') }})</span>
                    </div>
                @empty
                    <div class="flex justify-between pl-3 text-ink-muted text-xs italic">
                        <span>Tidak ada pengeluaran operasional pada periode ini</span>
                        <span class="font-mono">Rp 0</span>
                    </div>
                @endforelse
                <div class="flex justify-between font-semibold border-t border-border pt-2">
                    <span>Total Beban Operasional</span>
                    <span class="font-mono tabular-nums text-semantic-dangerText">(Rp {{ number_format($is['total_expenses'], 0, ',', '.') }})</span>
                </div>

                <div class="flex justify-between font-bold text-base border-t-2 border-border-strong pt-3 mt-2 {{ $is['net_income'] >= 0 ? 'text-semantic-successText' : 'text-semantic-dangerText' }}">
                    <span>LABA / (RUGI) BERSIH</span>
                    <span class="font-mono tabular-nums">Rp {{ number_format($is['net_income'], 0, ',', '.') }}</span>
                </div>
            </div>
        </section>

        <!-- LAPORAN PERUBAHAN EKUITAS -->
        <section x-show="activeSection === 'all' || activeSection === 'equity_statement'" class="print-break-inside bg-surface border border-border rounded-control overflow-hidden flex flex-col justify-between">
            <div>
                <div class="p-4 border-b border-border bg-subtle/60">
                    <h3 class="text-sm font-bold text-ink-primary">3. LAPORAN PERUBAHAN EKUITAS</h3>
                    <p class="text-xs text-ink-secondary">Periode {{ $period['label'] }}</p>
                </div>

                <div class="p-4 space-y-3 text-sm">
                    <div class="flex justify-between text-ink-secondary">
                        <span>Modal Awal Shift Disetor</span>
                        <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($eq['initial_capital'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-ink-secondary">
                        <span>Saldo Awal Persediaan Bahan Baku</span>
                        <span class="font-mono tabular-nums text-ink-primary">Rp {{ number_format($eq['beginning_inventory_equity'], 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-ink-secondary">
                        <span>Ditambah: Laba / (Rugi) Bersih Periode Berjalan</span>
                        <span class="font-mono tabular-nums {{ $eq['net_income'] >= 0 ? 'text-semantic-successText' : 'text-semantic-dangerText' }}">
                            Rp {{ number_format($eq['net_income'], 0, ',', '.') }}
                        </span>
                    </div>
                    <div class="flex justify-between text-ink-secondary">
                        <span>Dikurangi: Prive / Penarikan Pemilik</span>
                        <span class="font-mono tabular-nums text-ink-primary">(Rp {{ number_format($eq['drawings'], 0, ',', '.') }})</span>
                    </div>
                    <div class="flex justify-between font-bold text-base border-t-2 border-border-strong pt-3">
                        <span>MODAL AKHIR PEMILIK</span>
                        <span class="font-mono tabular-nums text-brand-primary">Rp {{ number_format($eq['ending_equity'], 0, ',', '.') }}</span>
                    </div>
                </div>
            </div>

            <div class="p-4 bg-subtle/40 border-t border-border text-xs text-ink-secondary leading-relaxed">
                <strong>Catatan Rekonsiliasi Akuntansi:</strong> Nilai <em>Modal Akhir Pemilik</em> pada laporan ini terhubung langsung ke pos <strong>Ekuitas</strong> pada Neraca sehingga persamaan dasar akuntansi selalu terjaga seimbang.
            </div>
        </section>
    </div>

    <!-- 4. JURNAL UMUM OTOMATIS (DEBIT = KREDIT) -->
    <section x-show="activeSection === 'all' || activeSection === 'journal'" class="print-break-inside bg-surface border border-border rounded-control overflow-hidden">
        <div class="p-4 border-b border-border bg-subtle/60 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-ink-primary">4. IKHTISAR JURNAL UMUM (GENERAL JOURNAL)</h3>
                <p class="text-xs text-ink-secondary">Pencatatan berpasangan (Double-Entry) periode {{ $period['label'] }}</p>
            </div>
            <span class="px-2.5 py-1 rounded-badge text-[11px] font-bold {{ $jr['is_balanced'] ? 'bg-semantic-successBg text-semantic-successText' : 'bg-semantic-dangerBg text-semantic-dangerText' }}">
                {{ $jr['is_balanced'] ? 'DEBIT = KREDIT' : 'TIDAK SEIMBANG' }}
            </span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead>
                    <tr class="border-b border-border bg-subtle/40 text-[11px] font-bold uppercase tracking-wider text-ink-secondary">
                        <th class="py-3 px-4 w-28">Kode Akun</th>
                        <th class="py-3 px-4">Nama Akun &amp; Keterangan</th>
                        <th class="py-3 px-4 text-right">Debit (Rp)</th>
                        <th class="py-3 px-4 text-right">Kredit (Rp)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @forelse ($jr['entries'] as $entry)
                        <tr>
                            <td class="py-2.5 px-4 font-mono text-xs text-ink-secondary">{{ $entry['account_code'] }}</td>
                            <td class="py-2.5 px-4 {{ $entry['credit'] > 0 ? 'pl-10 text-ink-secondary' : 'font-semibold text-ink-primary' }}">
                                {{ $entry['account_name'] }}
                            </td>
                            <td class="py-2.5 px-4 font-mono tabular-nums text-xs text-right font-semibold">
                                {{ $entry['debit'] > 0 ? 'Rp ' . number_format($entry['debit'], 0, ',', '.') : '-' }}
                            </td>
                            <td class="py-2.5 px-4 font-mono tabular-nums text-xs text-right font-semibold">
                                {{ $entry['credit'] > 0 ? 'Rp ' . number_format($entry['credit'], 0, ',', '.') : '-' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="py-8 px-4 text-center text-xs text-ink-secondary">
                                Belum ada aktivitas jurnal pada rentang tanggal yang dipilih.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr class="border-t-2 border-border-strong bg-subtle/60 font-bold text-xs">
                        <td colspan="2" class="py-3 px-4 text-right uppercase">Total Keseluruhan Jurnal</td>
                        <td class="py-3 px-4 font-mono tabular-nums text-right text-ink-primary">
                            Rp {{ number_format($jr['total_debit'], 0, ',', '.') }}
                        </td>
                        <td class="py-3 px-4 font-mono tabular-nums text-right text-ink-primary">
                            Rp {{ number_format($jr['total_credit'], 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

</div>
@endsection
