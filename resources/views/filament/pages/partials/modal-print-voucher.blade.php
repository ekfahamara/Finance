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
        {{-- Modal Action Bar (Hidden on print) --}}
        <div class="flex items-center justify-between border-b border-gray-200 dark:border-white/10 px-6 py-4 bg-gray-50 dark:bg-gray-800/50 print:hidden">
            <h3 class="text-base font-semibold text-gray-950 dark:text-white flex items-center gap-2">
                <x-filament::icon icon="heroicon-o-printer" class="h-5 w-5 text-primary-600" />
                Cetak Bukti Pembayaran Gaji (Voucher Kas Keluar)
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

        {{-- Printable Voucher Body --}}
        <div class="flex-1 overflow-y-auto p-8 print:p-0 print:overflow-visible print:text-black" id="printable-voucher">
            {{-- Kop Dokumen --}}
            <div class="border-b-2 border-black pb-4 mb-6 flex items-center justify-between">
                <div>
                    <h1 class="text-lg font-bold tracking-wider uppercase">PT DIRGANTARA INDONESIA (PERSERO)</h1>
                    <p class="text-xs font-medium text-gray-600 print:text-gray-800">DIREKTORAT KEUANGAN, MANAJEMEN RISIKO & SDM</p>
                    <p class="text-xs text-gray-500 print:text-gray-700">DIVISI PERBENDAHARAAN / CASHOUT (KAS KELUAR)</p>
                </div>
                <div class="text-right">
                    <span class="inline-block border-2 border-black px-3 py-1 text-sm font-bold tracking-wider uppercase">
                        BUKTI PEMBAYARAN GAJI
                    </span>
                    <p class="text-xs mt-1 font-mono font-bold">{{ $data['no_bukti_media'] ?? '-' }}</p>
                </div>
            </div>

            {{-- Metadata Transaksi --}}
            <div class="grid grid-cols-2 gap-4 text-xs mb-6 border border-gray-300 print:border-black p-4 rounded-lg print:rounded-none">
                <div class="space-y-1.5">
                    <div class="flex">
                        <span class="w-36 font-semibold">No. Bukti Media</span>
                        <span class="font-mono font-bold">: {{ $data['no_bukti_media'] ?? '-' }} ({{ $data['no_bukti_media_prefix'] ?? 'KU0000' }})</span>
                    </div>
                    <div class="flex">
                        <span class="w-36 font-semibold">Tanggal Pembayaran</span>
                        <span>: {{ \Carbon\Carbon::parse($data['tgl_bukti_media'] ?? now())->translatedFormat('d F Y') }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-36 font-semibold">Periode Gaji</span>
                        <span>: {{ $data['tgl_proses'] ?? '-' }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-36 font-semibold">Uraian / Keterangan</span>
                        <span class="font-medium">: {{ $data['uraian_pembayaran'] ?? '-' }}</span>
                    </div>
                </div>
                <div class="space-y-1.5">
                    <div class="flex">
                        <span class="w-36 font-semibold">Cara Pembayaran</span>
                        <span class="font-bold">: {{ $data['cara_pembayaran'] ?? 'TRF' }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-36 font-semibold">Sumber Rekening</span>
                        <span>: {{ $data['rek_bayar_no'] ?? '-' }} ({{ $data['rek_bayar_nama'] ?? '-' }})</span>
                    </div>
                    <div class="flex">
                        <span class="w-36 font-semibold">Bank / Rekening Tujuan</span>
                        <span>: {{ $data['bank_tujuan'] ?? $data['bank_nama'] ?? '-' }}</span>
                    </div>
                    <div class="flex">
                        <span class="w-36 font-semibold">No. Cek / Bilyet Giro</span>
                        <span class="font-mono">: {{ $data['no_giro_cek'] ?: '-' }}</span>
                    </div>
                </div>
            </div>

            {{-- Info Form Nota Transfer --}}
            <div class="mb-6 border border-gray-300 print:border-black p-4 rounded-lg print:rounded-none text-xs">
                <h4 class="font-bold uppercase tracking-wider mb-3">Form Nota Transfer</h4>
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <div class="flex">
                            <span class="w-36 font-semibold">Jenis Transfer</span>
                            <span class="font-bold">: {{ $formNotaTransferData['jenis_transfer'] ?? 'TRA' }} {{ ($formNotaTransferData['jenis_transfer'] ?? 'TRA') === 'TRA' ? '(Kawat / Cable)' : '(Surat / Mail)' }}</span>
                        </div>
                        <div class="flex">
                            <span class="w-36 font-semibold">Otorisator</span>
                            <span>: {{ ($formNotaTransferData['operator_nik'] ?? '') !== '' ? ($formNotaTransferData['operator_nik'].' - '.($formNotaTransferData['operator_nama'] ?? '')) : '-' }}{{ ! empty($formNotaTransferData['operator_jabatan'] ?? '') ? ' ('.$formNotaTransferData['operator_jabatan'].')' : '' }}</span>
                        </div>
                        <div class="flex">
                            <span class="w-36 font-semibold">Originator</span>
                            <span>: {{ ($formNotaTransferData['originator_nik'] ?? '') !== '' ? ($formNotaTransferData['originator_nik'].' - '.($formNotaTransferData['originator_nama'] ?? '')) : '-' }}{{ ! empty($formNotaTransferData['originator_jabatan'] ?? '') ? ' ('.$formNotaTransferData['originator_jabatan'].')' : '' }}</span>
                        </div>
                        <div class="flex">
                            <span class="w-36 font-semibold">Biaya Bank</span>
                            <span>: {{ $formNotaTransferData['biaya_bank'] ?? 'BENEFICIARY' }}</span>
                        </div>
                        <div class="flex">
                            <span class="w-36 font-semibold">Berita</span>
                            <span>: {{ $formNotaTransferData['berita_penerima'] ?? '-' }}</span>
                        </div>
                    </div>
                    <div class="space-y-1.5">
                        <div class="flex">
                            <span class="w-36 font-semibold">Rekening A/n</span>
                            <span>: {{ $formNotaTransferData['rekening_an'] ?? '-' }}</span>
                        </div>
                        <div class="flex">
                            <span class="w-36 font-semibold">Nama Penerima</span>
                            <span>: {{ $formNotaTransferData['nama_penerima'] ?? '-' }}</span>
                        </div>
                        <div class="flex">
                            <span class="w-36 font-semibold">Alamat Penerima</span>
                            <span>: {{ $formNotaTransferData['alamat_penerima'] ?? '-' }}</span>
                        </div>
                        <div class="flex">
                            <span class="w-36 font-semibold">No. Rekening</span>
                            <span class="font-mono">: {{ $formNotaTransferData['no_rekening'] ?? '-' }}</span>
                        </div>
                        <div class="flex">
                            <span class="w-36 font-semibold">Bank Penerima</span>
                            <span>: {{ $formNotaTransferData['nama_alamat_bank'] ?? '-' }}</span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabel Rincian --}}
            <div class="mb-6">
                <table class="w-full text-xs border border-collapse border-black">
                    <thead>
                        <tr class="bg-gray-100 print:bg-gray-200 border-b border-black">
                            <th class="border border-black px-2 py-1.5 text-center w-8">No</th>
                            <th class="border border-black px-2 py-1.5 text-left w-20">Unit Org</th>
                            <th class="border border-black px-2 py-1.5 text-left">Nama Unit Organisasi</th>
                            <th class="border border-black px-2 py-1.5 text-center w-16">Via</th>
                            <th class="border border-black px-2 py-1.5 text-right w-28">Besar Gaji (Rp)</th>
                            <th class="border border-black px-2 py-1.5 text-right w-28">Potongan (Rp)</th>
                            <th class="border border-black px-2 py-1.5 text-right w-32">Jumlah Dibayar (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rincianGaji as $idx => $r)
                            @php
                                $bg = (float) ($r['besar_gaji'] ?? 0);
                                $pt = (float) ($r['potongan'] ?? 0);
                                $jd = (float) ($r['jumlah_dibayar'] ?? ($bg - $pt));
                            @endphp
                            <tr class="border-b border-gray-300 print:border-black">
                                <td class="border border-black px-2 py-1 text-center">{{ $idx + 1 }}</td>
                                <td class="border border-black px-2 py-1 font-mono font-medium">{{ $r['unit_org'] ?? '-' }}</td>
                                <td class="border border-black px-2 py-1">{{ $r['nama_unit'] ?? '-' }}</td>
                                <td class="border border-black px-2 py-1 text-center font-mono">{{ $r['via'] ?? '-' }}</td>
                                <td class="border border-black px-2 py-1 text-right tabular-nums">{{ number_format($bg, 2, ',', '.') }}</td>
                                <td class="border border-black px-2 py-1 text-right tabular-nums">{{ number_format($pt, 2, ',', '.') }}</td>
                                <td class="border border-black px-2 py-1 text-right tabular-nums font-bold">{{ number_format($jd, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="border border-black px-2 py-4 text-center text-gray-500">
                                    Tidak ada data rincian gaji.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot>
                        <tr class="font-bold bg-gray-100 print:bg-gray-200 border-t-2 border-black">
                            <td colspan="4" class="border border-black px-2 py-1.5 text-right uppercase">
                                Total Pembayaran Gaji :
                            </td>
                            <td class="border border-black px-2 py-1.5 text-right tabular-nums">
                                {{ number_format(collect($rincianGaji)->sum(fn ($r) => (float) ($r['besar_gaji'] ?? 0)), 2, ',', '.') }}
                            </td>
                            <td class="border border-black px-2 py-1.5 text-right tabular-nums">
                                {{ number_format(collect($rincianGaji)->sum(fn ($r) => (float) ($r['potongan'] ?? 0)), 2, ',', '.') }}
                            </td>
                            <td class="border border-black px-2 py-1.5 text-right tabular-nums text-sm font-black">
                                {{ number_format($this->jumlahPembayaran, 2, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            {{-- Kolom Tanda Tangan --}}
            <div class="grid grid-cols-4 gap-4 text-center text-xs mt-8 pt-4">
                <div class="border-t border-black pt-2">
                    <p class="font-semibold">Disiapkan Oleh</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">{{ auth()->user()?->name ?? 'Staff Cash Out' }}</p>
                    <p class="text-gray-500">Staf Perbendaharaan</p>
                </div>
                <div class="border-t border-black pt-2">
                    <p class="font-semibold">Penanggung Jawab</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">{{ $data['pj_nama'] ?? 'Penanggung Jawab Gaji' }}</p>
                    <p class="text-gray-500">NIK: {{ $data['pj_kode'] ?? '130008' }}</p>
                </div>
                <div class="border-t border-black pt-2">
                    <p class="font-semibold">Otorisator</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">{{ ($formNotaTransferData['operator_nama'] ?? '') !== '' ? $formNotaTransferData['operator_nama'] : '( .................................... )' }}</p>
                    <p class="text-gray-500">NIK: {{ $formNotaTransferData['operator_nik'] ?? '-' }}{{ ! empty($formNotaTransferData['operator_jabatan'] ?? '') ? ' / '.$formNotaTransferData['operator_jabatan'] : '' }}</p>
                </div>
                <div class="border-t border-black pt-2">
                    <p class="font-semibold">Originator</p>
                    <div class="h-16"></div>
                    <p class="font-bold underline">{{ ($formNotaTransferData['originator_nama'] ?? '') !== '' ? $formNotaTransferData['originator_nama'] : '( .................................... )' }}</p>
                    <p class="text-gray-500">NIK: {{ $formNotaTransferData['originator_nik'] ?? '-' }}</p>
                </div>
            </div>
        </div>
    </div>
</div>
