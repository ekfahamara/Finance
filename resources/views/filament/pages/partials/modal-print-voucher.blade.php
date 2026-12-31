<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }

        body {
            background: #ffffff !important;
        }

        .fi-sidebar,
        .fi-topbar,
        .fi-header,
        .fi-page-header,
        .fi-page-title,
        .fi-breadcrumbs {
            display: none !important;
        }

        .fi-main,
        .fi-page {
            margin: 0 !important;
            padding: 0 !important;
            max-width: none !important;
        }

        #print-modal-overlay,
        #print-modal-content {
            display: block !important;
            position: static !important;
            width: 100% !important;
            max-width: none !important;
            max-height: none !important;
            overflow: visible !important;
        }

        #printable-voucher table {
            page-break-inside: auto;
        }

        #printable-voucher thead {
            display: table-header-group;
        }

        #printable-voucher tr {
            page-break-inside: avoid;
        }

        #printable-voucher {
            display: block;
            flex: none !important;
            min-height: 0 !important;
            height: auto;
            overflow: visible !important;
        }

        #printable-voucher .voucher-signature,
        #printable-voucher .voucher-signature table,
        #printable-voucher .voucher-signature tr {
            break-inside: avoid !important;
            page-break-inside: avoid !important;
        }

        #printable-voucher .voucher-signature {
            margin-top: 8mm !important;
            padding-top: 0;
        }

        #printable-voucher .bg-gray-100 {
            background: #f3f4f6 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }

    #printable-voucher {
        display: flex;
        flex-direction: column;
    }

    .voucher-signature {
        margin-top: auto;
        padding-top: 12px;
        page-break-inside: avoid;
    }

    #printable-voucher .payment-table td:first-child {
        border-right-color: #fff !important;
    }

    #printable-voucher .payment-table td:nth-child(2) {
        border-left-color: #fff !important;
        border-right-color: #fff !important;
        padding-left: 0 !important;
        padding-right: 0 !important;
    }

    #printable-voucher .payment-table td:last-child {
        border-left-color: #fff !important;
    }

</style>

@php
    $tanggalTransaksi = filled($data['tgl_proses'] ?? null) && ($data['tgl_proses'] ?? null) !== '-'
        ? \Illuminate\Support\Carbon::parse($data['tgl_proses'])->format('d-m-Y')
        : '-';

    $tanggalPembayaran = filled($data['tgl_bukti_media'] ?? null) && ($data['tgl_bukti_media'] ?? null) !== '-'
        ? \Illuminate\Support\Carbon::parse($data['tgl_bukti_media'])->format('d-m-Y')
        : '-';

    $noBuktiMedia = $data['no_bukti_media'] ?? '-';
    $prefix = $data['no_bukti_media_prefix'] ?? 'KU0000';
    $nomorDokumen = trim((string) $noBuktiMedia) !== '' && $noBuktiMedia !== '-'
        ? $prefix.' - '.$noBuktiMedia
        : $prefix;

    $nomorBukti = trim((string) ($data['nomor_bukti'] ?? ''));
    $nomorTransaksi = $nomorBukti !== '' ? 'AC000 - '.$nomorBukti : 'AC000';

    $kodePon = collect([
        $data['pon_no'] ?? null,
        $data['pon_seq'] ?? null,
        $data['pon_sub'] ?? null,
        $data['pon_ket'] ?? null,
    ])
        ->map(fn ($value) => trim((string) $value))
        ->filter()
        ->implode(' ');

    $buktiPendukung = collect($rincianGaji)
        ->pluck('i_inv_gaji')
        ->map(fn ($value) => trim((string) $value))
        ->filter()
        ->unique()
        ->values()
        ->all();

    $jumlahBarisPendukung = max(3, count($buktiPendukung));

    $coaGabungan = collect($rincianGaji)
        ->pluck('c_cost')
        ->map(fn ($value) => trim((string) $value))
        ->filter()
        ->unique()
        ->implode(', ') ?: '-';

    $totalPembayaran = (float) $this->jumlahPembayaran;

    $rekSumber = trim((string) ($data['rek_bayar_no'] ?? '')) ?: '-';
    $cekGiro = filled($data['no_giro_cek'] ?? null) ? $data['no_giro_cek'] : '-';
    $cekGiroLine = 'Cek/Giro No. '.$cekGiro.' dari Rek. No. '.$rekSumber.' (IDR)';

    $operatorNama = trim((string) ($formNotaTransferData['operator_nama'] ?? ''));
    $operatorNik = trim((string) ($formNotaTransferData['operator_nik'] ?? ''));
    $dibayarkanKepada = $operatorNama !== ''
        ? $operatorNama.($operatorNik !== '' ? ' ('.$operatorNik.')' : '')
        : ($operatorNik !== '' ? $operatorNik : '-');

    $jabatanOtorisator = filled($formNotaTransferData['operator_jabatan'] ?? null) && ($formNotaTransferData['operator_jabatan'] ?? null) !== '-'
        ? $formNotaTransferData['operator_jabatan']
        : 'JABATAN OTORISATOR';

    $tanggalCetak = now('Asia/Jakarta')->format('d-m-Y');

    $isTransferPreview = strtoupper(trim((string) ($data['cara_pembayaran'] ?? ''))) === 'TRF';
    $previewData = $isTransferPreview ? $this->printPreviewData : [];
@endphp

<div
    id="print-modal-overlay"
    x-data="{ open: @entangle('showPrintModal') }"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-sm print:p-0 print:bg-white print:static"
>
    <div
        id="print-modal-content"
        x-show="open"
        x-transition
        class="relative w-full max-w-4xl max-h-[95vh] flex flex-col rounded-2xl bg-white dark:bg-gray-900 shadow-2xl overflow-hidden print:shadow-none print:max-h-none print:w-full print:rounded-none"
    >
        <div class="flex items-center justify-between border-b border-gray-200 dark:border-white/10 px-6 py-4 bg-gray-50 dark:bg-gray-800/50 print:hidden">
            <h3 class="text-base font-semibold text-gray-950 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-o-printer" class="h-5 w-5 text-primary-600" />
                {{ $isTransferPreview ? 'Cetak Nota Transfer' : 'Cetak Bukti Kas/Bank Pengeluaran' }}
            </h3>
        </div>

        <div class="flex-1 overflow-y-auto p-8 print:p-0 print:overflow-visible print:text-black" id="printable-voucher">
            @if ($isTransferPreview)
                @include('filament.pages.partials.preview-nota-transfer', [
                    'info' => $previewData['info'] ?? [],
                    'rows' => $previewData['rows'] ?? [],
                    'total' => $previewData['total'] ?? [],
                ])
            @else
                <div class="grid items-center border-b-2 border-black pb-3 mb-3" style="grid-template-columns: 64px minmax(0, 1fr) 64px;">
                    <img src="{{ asset('images/logo-perusahaan.png') }}" alt="Logo PT DI" class="h-16 w-16 object-contain">

                    <div class="text-center font-sans">
                        <h1 class="text-lg font-bold uppercase tracking-wide">BUKTI KAS/BANK PENGELUARAN</h1>
                        <p class="text-xs font-bold">
                            Nomor : {{ $nomorDokumen }}
                        </p>
                    </div>
                    <div class="self-end pb-1 text-right text-xs font-bold uppercase leading-none">Corporate</div>
                </div>

            <table class="w-full border-collapse text-xs">
                <tr>
                    <td rowspan="2" class="w-1/3 border border-black px-2 py-1 align-top">
                        <div class="font-semibold">Nomor Transaksi :</div>
                        <div class="pl-2">{{ $nomorTransaksi }}</div>
                    </td>
                    <td class="w-1/3 border border-black px-2 py-1 align-top">
                        <div class="font-semibold">Tanggal Transaksi :</div>
                        <div class="pl-2">{{ $tanggalTransaksi }}</div>
                    </td>
                    <td class="w-1/3 border border-black px-2 py-1 align-top">
                        <div class="font-semibold">Kode Organisasi :</div>
                        <div class="pl-2">{{ $prefix }}</div>
                    </td>
                </tr>
                <tr>
                    <td class="border border-black px-2 py-1 align-top">
                        <div class="font-semibold">Tanggal Pembayaran :</div>
                        <div class="pl-2">{{ $tanggalPembayaran }}</div>
                    </td>
                    <td class="border border-black px-2 py-1 align-top">
                        <div class="font-semibold">Kode PON :</div>
                        <div class="pl-2">{{ $kodePon !== '' ? $kodePon : '-' }}</div>
                    </td>
                </tr>
            </table>

            <table class="payment-table w-full border-collapse text-xs">
                <tr>
                    <td class="border border-black px-2 py-1" style="width: 24%; white-space: nowrap;">Harap dibayarkan&nbsp;kepada</td>
                    <td class="border border-black px-2 py-1 text-center" style="width: 2%;">:</td>
                    <td class="border border-black px-2 py-1">{{ $dibayarkanKepada }}</td>
                </tr>
                <tr>
                    <td class="border border-black px-2 py-1">Uang sejumlah</td>
                    <td class="border border-black px-2 py-1 text-center">:</td>
                    <td class="border border-black px-2 py-1">
                        <span class="font-bold">IDR</span>
                        <span class="float-right font-bold">{{ number_format($totalPembayaran, 2, ',', '.') }}</span>
                    </td>
                </tr>
                <tr>
                    <td class="border border-black px-2 py-1">Terbilang</td>
                    <td class="border border-black px-2 py-1 text-center">:</td>
                    <td class="border border-black px-2 py-1 italic">
                       # {{ \App\Support\Terbilang::rupiah($totalPembayaran) }} #
                    </td>
                </tr>
                <tr>
                    <td class="border border-black px-2 py-1">Untuk Keperluan</td>
                    <td class="border border-black px-2 py-1 text-center">:</td>
                    <td class="border border-black px-2 py-1 font-bold uppercase">
                        {{ $data['uraian_pembayaran'] ?? '-' }}
                    </td>
                </tr>
            </table>

            <table class="w-full border-collapse text-xs">
                <tr>
                    <td class="border border-black px-2 py-1 font-semibold" style="width: 25%;">Bukti Pendukung :</td>
                    <td class="border border-black px-2 py-1 font-semibold" style="width: 55%; border-right: 0;">Cara Pembayaran : {{ $data['cara_pembayaran'] ?? '-' }}</td>
                    <td class="border border-black px-2 py-1 font-semibold" style="width: 20%; border-left: 0;">Tanggal :</td>
                </tr>
                @for ($i = 0; $i < $jumlahBarisPendukung; $i++)
                    <tr>
                        <td class="border border-black px-2 py-1">{{ $buktiPendukung[$i] ?? '-' }}</td>
                        <td class="border border-black px-2 py-1" style="border-right: 0;">{{ $i === 0 ? $cekGiroLine : '-' }}</td>
                        <td class="border border-black px-2 py-1" style="border-left: 0;">{{ $i === 0 ? $tanggalPembayaran : '-' }}</td>
                    </tr>
                @endfor
            </table>

            <div class="px-2 py-1 text-xs font-semibold">Rincian Pembayaran :</div>

            <table class="w-full border-collapse text-xs">
                <thead>
                    <tr class="bg-gray-100">
                        <th class="border border-black px-1 py-1 text-center" style="width: 4%;">No.</th>
                        <th class="border border-black px-1 py-1 text-center" style="width: 21%;">Unit Org. / Nomor Ref./Item</th>
                        <th class="border border-black px-1 py-1 text-center" style="width: 9%;">COA</th>
                        <th class="border border-black px-1 py-1 text-center" style="width: 25%;">Uraian</th>
                        <th class="border border-black px-1 py-1 text-center" style="width: 15%;">Nilai Transaksi</th>
                        <th class="border border-black px-1 py-1 text-center" style="width: 6%;">Kurs</th>
                        <th class="border border-black px-1 py-1 text-center" style="width: 20%;">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="border border-black px-1 py-1 text-center">1</td>
                        <td class="border border-black px-2 py-1">TERLAMPIR</td>
                        <td class="border border-black px-1 py-1 text-center">{{ $coaGabungan }}</td>
                        <td class="border border-black px-2 py-1">{{ $data['uraian_pembayaran'] ?? '-' }}</td>
                        <td class="border border-black px-2 py-1 text-right">{{ number_format($totalPembayaran, 2, ',', '.') }}</td>
                        <td class="border border-black px-1 py-1 text-center">IDR</td>
                        <td class="border border-black px-2 py-1 text-right">{{ number_format($totalPembayaran, 2, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>

            <div class="voucher-signature text-center text-xs">
                <table class="w-full border-collapse text-xs">
                    <tr>
                        <td></td>
                        <td></td>
                        <td class="pb-1 font-semibold text-center">Bandung, {{ $tanggalCetak }}</td>
                    </tr>
                    <tr>
                        <td class="text-center align-top font-semibold" style="width: 22%;">PENERIMA</td>
                        <td class="align-top font-semibold" style="width: 36%;">({{ $jabatanOtorisator }})</td>
                        <td class="align-top font-semibold" style="width: 42%;">KASIR</td>
                    </tr>
                    <tr>
                        <td class="h-16"></td>
                        <td class="h-16"></td>
                        <td class="h-16"></td>
                    </tr>
                    <tr>
                        <td class="font-bold">
                            <span class="inline-block border-b border-black pb-1" style="width: 75%;">&nbsp;</span>
                        </td>
                        <td class="font-bold">
                            {{ $operatorNama !== '' ? $operatorNama : '-' }}
                        </td>
                        <td class="font-bold">
                            {{ $formNotaTransferData['originator_nama'] ?? '-' }}
                        </td>
                    </tr>
                </table>
            </div>
            @endif
        </div>
        <div class="flex shrink-0 justify-end gap-2 border-t border-gray-200 bg-gray-50 px-6 py-4 dark:border-white/10 dark:bg-gray-800/50 print:hidden">
            <x-filament::button
                color="success"
                icon="heroicon-o-arrow-down-tray"
                wire:click="unduhBuktiPdf"
            >
                Unduh PDF
            </x-filament::button>
            <x-filament::button
                color="primary"
                icon="heroicon-o-printer"
                onclick="window.print()"
            >
                Print
            </x-filament::button>
            <x-filament::button
                color="gray"
                wire:click="$set('showPrintModal', false)"
            >
                Tutup
            </x-filament::button>
        </div>
    </div>
</div>
