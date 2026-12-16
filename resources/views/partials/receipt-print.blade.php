@php
    $logoRelPath = 'images/logo-warmindo.png';
    $hasLogo     = file_exists(public_path($logoRelPath));
    $logoUrl     = asset($logoRelPath);
@endphp

<style>
    @media screen {
        #thermal-receipt-sheet {
            display: none;
        }
    }

    @media print {
        body * {
            visibility: hidden !important;
        }

        #thermal-receipt-sheet,
        #thermal-receipt-sheet * {
            visibility: visible !important;
        }

        #thermal-receipt-sheet {
            display: block !important;
            position: fixed;
            left: 0;
            top: 0;
            width: 58mm; /* Ubah ke 76mm jika memakai kertas 80mm */
            margin: 0;
            padding: 2mm 3mm;
            background: #ffffff !important;
            color: #000000 !important;
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            line-height: 1.35;
        }

        @page {
            margin: 0;
            size: 58mm auto;
        }
    }
</style>

<div id="thermal-receipt-sheet">
    <!-- KOP STRUK + LOGO WARMINDO PERMATA -->
    <div style="text-align: center; margin-bottom: 6px;">
        @if ($hasLogo)
            <img src="{{ $logoUrl }}"
                 alt="Logo Warmindo Permata"
                 style="height: 46px; width: auto; max-width: 140px; margin: 0 auto 4px auto; display: block; filter: grayscale(100%) contrast(140%);">
        @endif
        <div style="font-weight: bold; font-size: 14px; letter-spacing: 0.5px;">WARMINDO PERMATA</div>
        <div style="font-size: 10px;">Sajian Hangat &amp; Nikmat Setiap Hari</div>
    </div>

    <div style="border-top: 1px dashed #000; margin: 5px 0;"></div>

    <!-- INFORMASI NOTA -->
    <table style="width: 100%; font-size: 10px; border-collapse: collapse;">
        <tr>
            <td>No. Nota</td>
            <td style="text-align: right; font-weight: bold;" x-text="printData?.invoice_number || '-'"></td>
        </tr>
        <tr>
            <td>Tanggal</td>
            <td style="text-align: right;" x-text="printData?.created_at || '-'"></td>
        </tr>
        <tr>
            <td>Kasir</td>
            <td style="text-align: right;" x-text="printData?.cashier_name || '{{ auth()->user()->name ?? 'Kasir' }}'"></td>
        </tr>
        <tr>
            <td>Pelanggan</td>
            <td style="text-align: right; font-weight: bold;" x-text="printData?.customer_name || 'Pelanggan Umum'"></td>
        </tr>
        <tr>
            <td>Layanan</td>
            <td style="text-align: right; font-weight: bold;" x-text="printData?.order_type || 'Dine-In'"></td>
        </tr>
    </table>

    <div style="border-top: 1px dashed #000; margin: 5px 0;"></div>

    <!-- DAFTAR ITEM PESANAN -->
    <table style="width: 100%; font-size: 10.5px; border-collapse: collapse;">
        <template x-for="(item, idx) in (printData?.items || [])" :key="idx">
            <tbody>
                <tr>
                    <td colspan="2" style="font-weight: bold; padding-top: 3px;" x-text="item.name"></td>
                </tr>
                <tr x-show="item.modifiers_text">
                    <td colspan="2" style="font-size: 9.5px; padding-left: 6px;" x-text="'+ ' + item.modifiers_text"></td>
                </tr>
                <tr x-show="item.note">
                    <td colspan="2" style="font-size: 9.5px; font-style: italic; padding-left: 6px;" x-text="'Catatan: ' + item.note"></td>
                </tr>
                <tr>
                    <td style="padding-bottom: 3px;" x-text="item.quantity + ' x Rp ' + Number(item.unit_price).toLocaleString('id-ID')"></td>
                    <td style="text-align: right; font-weight: bold; padding-bottom: 3px;" x-text="'Rp ' + Number(item.subtotal).toLocaleString('id-ID')"></td>
                </tr>
            </tbody>
        </template>
    </table>

    <div style="border-top: 1px dashed #000; margin: 5px 0;"></div>

    <!-- RINGKASAN PEMBAYARAN -->
    <table style="width: 100%; font-size: 11px; border-collapse: collapse;">
        <tr>
            <td style="font-weight: bold; font-size: 12px;">TOTAL</td>
            <td style="text-align: right; font-weight: bold; font-size: 12px;" x-text="'Rp ' + Number(printData?.total_amount || 0).toLocaleString('id-ID')"></td>
        </tr>
        <tr>
            <td>Metode Bayar</td>
            <td style="text-align: right; font-weight: bold;" x-text="printData?.payment_method || 'CASH'"></td>
        </tr>
        <tr x-show="Number(printData?.cash_received || 0) > 0">
            <td>Tunai Diterima</td>
            <td style="text-align: right;" x-text="'Rp ' + Number(printData?.cash_received || 0).toLocaleString('id-ID')"></td>
        </tr>
        <tr x-show="Number(printData?.change_amount || 0) > 0">
            <td>Kembalian</td>
            <td style="text-align: right; font-weight: bold;" x-text="'Rp ' + Number(printData?.change_amount || 0).toLocaleString('id-ID')"></td>
        </tr>
    </table>

    <div style="border-top: 1px dashed #000; margin: 6px 0;"></div>

    <!-- FOOTER STRUK -->
    <div style="text-align: center; font-size: 10px; margin-top: 4px;">
        <div>Terima kasih atas kunjungan Anda!</div>
        <div>Selamat menikmati hidangan.</div>
    </div>
</div>
