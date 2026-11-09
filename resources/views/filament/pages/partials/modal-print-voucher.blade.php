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

        #printable-voucher .page-break {
            margin-top: 0 !important;
            page-break-before: always;
            break-before: page;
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

        #printable-voucher .bg-gray-100 {
            background: #f3f4f6 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
    }
</style>

@php
    $tanggalTransaksi = filled($data['tgl_proses'] ?? null) && ($data['tgl_proses'] ?? null) !== '-'
        ? \Illuminate\Support\Carbon::parse($data['tgl_proses'])->format('d-m-Y')
        : '-';

    $tanggalPembayaran = filled($data['tgl_bukti_media'] ?? null) && ($data['tgl_bukti_media'] ?? null) !== '-'
        ? \Illuminate\Support\Carbon::parse($data['tgl_bukti_media'])->format('d-m-Y')
        : '-';

    $kodePon = collect([
        $data['pon_no'] ?? null,
        $data['pon_seq'] ?? null,
        $data['pon_sub'] ?? null,
    ])
        ->map(fn ($value) => trim((string) $value))
        ->filter()
        ->implode('.');

    $buktiPendukung = collect($rincianGaji)
        ->pluck('i_inv_gaji')
        ->map(fn ($value) => trim((string) $value))
        ->filter()
        ->unique()
        ->values();

    $totalPembayaran = (float) $this->jumlahPembayaran;

    $rekSumber = collect([
        trim((string) ($data['rek_bayar_no'] ?? '')),
        trim((string) ($data['rek_bayar_nama'] ?? '')),
    ])
        ->filter()
        ->implode(' - ');

    $cekGiro = filled($data['no_giro_cek'] ?? null) ? $data['no_giro_cek'] : '-';

    $pages = array_chunk($rincianGaji, 10) ?: [[]];
@endphp

<div
    x-data="{ open: @entangle('showPrintModal') }"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-sm print:p-0 print:bg-white print:static"
>
    <div
        x-show="open"
        x-transition
        class="relative w-full max-w-4xl max-h-[95vh] flex flex-col rounded-2xl bg-white dark:bg-gray-900 shadow-2xl overflow-hidden print:shadow-none print:max-h-none print:w-full print:rounded-none"
    >
        <div class="flex items-center justify-between border-b border-gray-200 dark:border-white/10 px-6 py-4 bg-gray-50 dark:bg-gray-800/50 print:hidden">
            <h3 class="text-base font-semibold text-gray-950 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-o-printer" class="h-5 w-5 text-primary-600" />
                Cetak Bukti Kas/Bank Pengeluaran
            </h3>
            <div class="flex items-center gap-2">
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
                    Print Sekarang
                </x-filament::button>
                <x-filament::button
                    color="gray"
                    wire:click="$set('showPrintModal', false)"
                >
                    Tutup
                </x-filament::button>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto p-8 print:p-0 print:overflow-visible print:text-black" id="printable-voucher">
            @foreach ($pages as $pageIndex => $pageRows)
                @php $lastPage = $loop->last; @endphp

                <div class="{{ $pageIndex > 0 ? 'page-break mt-8 print:mt-0' : '' }}">
                    @if ($pageIndex === 0)
                        <div class="flex items-center justify-between border-b-2 border-black pb-3 mb-3">
                            <img src="{{ asset('images/logo-perusahaan.png') }}" alt="Logo PT DI" class="h-16 w-16 object-contain">

                            <div class="flex-1 text-center">
                                <h1 class="text-lg font-bold uppercase tracking-wide">BUKTI KAS/BANK PENGELUARAN</h1>
                                <p class="text-xs font-semibold">
                                    Nomor : <span class="font-mono">{{ $data['no_bukti_media'] ?? '-' }}</span>
                                </p>
                            </div>

                            <div class="w-24 text-right text-xs font-bold uppercase">Corporate</div>
                        </div>

                        <table class="w-full border-collapse text-xs">
                            <tr>
                                <td rowspan="2" class="w-1/3 border border-black px-2 py-1 align-top">
                                    <div class="font-semibold">Nomor Transaksi :</div>
                                    <div class="pl-2">{{ $data['nomor_bukti'] ?? '-' }}</div>
                                </td>
                                <td class="w-1/3 border border-black px-2 py-1 align-top">
                                    <div class="font-semibold">Tanggal Transaksi :</div>
                                    <div class="pl-2">{{ $tanggalTransaksi }}</div>
                                </td>
                                <td class="w-1/3 border border-black px-2 py-1 align-top">
                                    <div class="font-semibold">Kode Organisasi :</div>
                                    <div class="pl-2">{{ $data['c_org_id'] ?? ($data['no_bukti_media_prefix'] ?? '-') }}</div>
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

                        <table class="w-full border-collapse text-xs">
                            <tr>
                                <td class="w-1/5 border border-black px-2 py-1">Harap dibayarkan kepada</td>
                                <td class="border border-black px-2 py-1 text-center" style="width: 2%;">:</td>
                                <td class="border border-black px-2 py-1">{{ $formNotaTransferData['nama_penerima'] ?? '-' }}</td>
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
                                     {{ \App\Support\Terbilang::rupiah($totalPembayaran) }} 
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

                        <div class="grid grid-cols-2 border border-t-0 border-black text-xs">
                            <div class="border-r border-black px-2 py-1">
                                <div class="font-semibold">Bukti Pendukung :</div>
                                @forelse ($buktiPendukung as $ref)
                                    <div class="pl-2">{{ $ref }}</div>
                                @empty
                                    <div class="pl-2">-</div>
                                @endforelse
                            </div>

                            <div class="px-2 py-1">
                                <div class="font-semibold">Cara Pembayaran : {{ $data['cara_pembayaran'] ?? '-' }}</div>

                                <div class="mt-1" style="display: grid; grid-template-columns: 70px 1fr 70px 1fr; column-gap: 4px; row-gap: 4px; align-items: end;">
                                    <span>Cek/Giro No.</span>
                                    <span class="border-b border-dotted border-black">{{ $cekGiro }}</span>
                                    <span>dari Rek. No.</span>
                                    <span class="border-b border-dotted border-black">{{ $rekSumber !== '' ? $rekSumber : '-' }}</span>
                                    <span></span>
                                    <span></span>
                                    <span>(IDR)</span>
                                    <span class="text-right">Tanggal : {{ $tanggalPembayaran }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="px-2 py-1 text-xs font-semibold">Rincian Pembayaran :</div>
                    @else
                        <div class="flex items-center justify-between border-b-2 border-black pb-2 mb-2">
                            <div class="flex items-center gap-2">
                                <img src="{{ asset('images/logo-perusahaan.png') }}" alt="Logo PT DI" class="h-8 w-8 object-contain">
                                <span class="text-sm font-bold uppercase">BUKTI KAS/BANK PENGELUARAN (lanjutan)</span>
                            </div>

                            <div class="text-right text-xs font-mono">
                                {{ $data['no_bukti_media'] ?? '-' }} &mdash; Halaman {{ $pageIndex + 1 }} / {{ count($pages) }}
                            </div>
                        </div>
                    @endif

                    <table class="w-full border-collapse text-xs">
                        <thead>
                            <tr class="bg-gray-100">
                                <th class="w-8 border border-black px-1 py-1 text-center">No.</th>
                                <th class="w-16 border border-black px-1 py-1 text-center">Unit Org.</th>
                                <th class="border border-black px-1 py-1 text-center">Nomor Ref./Item</th>
                                <th class="w-14 border border-black px-1 py-1 text-center">COA</th>
                                <th class="border border-black px-1 py-1 text-center">Uraian</th>
                                <th class="w-24 border border-black px-1 py-1 text-center">Nilai Transaksi</th>
                                <th class="w-10 border border-black px-1 py-1 text-center">Kurs</th>
                                <th class="w-24 border border-black px-1 py-1 text-center">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($pageRows as $idx => $row)
                                @php
                                    $nilai = (float) (
                                        $row['jumlah_dibayar']
                                        ?? ((float) ($row['besar_gaji'] ?? 0) - (float) ($row['potongan'] ?? 0))
                                    );
                                @endphp

                                <tr>
                                    <td class="border border-black px-1 py-1 text-center">{{ ($pageIndex * 10) + $idx + 1 }}</td>
                                    <td class="border border-black px-1 py-1 text-center">{{ $row['unit_org'] ?? '-' }}</td>
                                    <td class="border border-black px-1 py-1">{{ $row['i_inv_gaji'] ?? '-' }}</td>
                                    <td class="border border-black px-1 py-1 text-center">{{ $row['c_cost'] ?? '-' }}</td>
                                    <td class="border border-black px-1 py-1">{{ $row['nama_unit'] ?? '-' }}</td>
                                    <td class="border border-black px-1 py-1 text-right">{{ number_format($nilai, 2, ',', '.') }}</td>
                                    <td class="border border-black px-1 py-1 text-center">IDR</td>
                                    <td class="border border-black px-1 py-1 text-right">{{ number_format($nilai, 2, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="border border-black px-2 py-4 text-center text-gray-500">
                                        Tidak ada data rincian pembayaran.
                                    </td>
                                </tr>
                            @endforelse

                            @if ($lastPage)
                                <tr class="bg-gray-100 font-bold">
                                    <td colspan="5" class="border border-black px-1 py-1 text-right uppercase">Total Pembayaran Gaji :</td>
                                    <td class="border border-black px-1 py-1 text-right">{{ number_format($totalPembayaran, 2, ',', '.') }}</td>
                                    <td class="border border-black px-1 py-1 text-center">-</td>
                                    <td class="border border-black px-1 py-1 text-right">{{ number_format($totalPembayaran, 2, ',', '.') }}</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>

                    @if ($lastPage)
                        <div class="mt-8 grid grid-cols-4 gap-4 pt-2 text-center text-xs">
                            <div class="border-t border-black pt-2">
                                <p class="font-semibold">Disiapkan Oleh</p>
                                <div class="h-16"></div>
                                <p class="font-bold underline">{{ auth()->user()?->name ?? 'Staff Cash Out' }}</p>
                                <p class="text-gray-600">Staf Perbendaharaan</p>
                            </div>

                            <div class="border-t border-black pt-2">
                                <p class="font-semibold">Penanggung Jawab</p>
                                <div class="h-16"></div>
                                <p class="font-bold underline">{{ $data['pj_nama'] ?? 'Penanggung Jawab Gaji' }}</p>
                                <p class="text-gray-600">NIK: {{ $data['pj_kode'] ?? '130008' }}</p>
                            </div>

                            <div class="border-t border-black pt-2">
                                <p class="font-semibold">Otorisator</p>
                                <div class="h-16"></div>
                                <p class="font-bold underline">{{ ($formNotaTransferData['operator_nama'] ?? '') !== '' ? $formNotaTransferData['operator_nama'] : '( .................................... )' }}</p>
                                <p class="text-gray-600">NIK: {{ $formNotaTransferData['operator_nik'] ?? '-' }}{{ ! empty($formNotaTransferData['operator_jabatan'] ?? '') ? ' / '.$formNotaTransferData['operator_jabatan'] : '' }}</p>
                            </div>

                            <div class="border-t border-black pt-2">
                                <p class="font-semibold">Originator</p>
                                <div class="h-16"></div>
                                <p class="font-bold underline">{{ ($formNotaTransferData['originator_nama'] ?? '') !== '' ? $formNotaTransferData['originator_nama'] : '( .................................... )' }}</p>
                                <p class="text-gray-600">NIK: {{ $formNotaTransferData['originator_nik'] ?? '-' }}</p>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
