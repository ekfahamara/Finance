<div class="mt-6 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 overflow-hidden">
    <div class="flex items-center justify-between border-b border-gray-100 dark:border-white/10 px-6 py-4">
        <h3 class="text-base font-semibold text-gray-950 dark:text-white flex items-center gap-2">
            <x-filament::icon icon="heroicon-o-table-cells" class="h-5 w-5 text-primary-600" />
            Rincian Gaji (Rekap per Unit Organisasi)
        </h3>
    </div>

    <div class="max-h-[420px] overflow-x-auto overflow-y-auto">
        <table class="w-full min-w-[860px] border-separate border-spacing-0 font-sans text-sm">
            <thead>
                <tr>
                    <th class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-4 py-3 text-left font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">No.</th>
                    <th class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-4 py-3 text-left font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">Unit Org.</th>
                    <th class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-4 py-3 text-left font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">Nama Unit Organisasi</th>
                    <th class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-4 py-3 text-left font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">Via</th>
                    <th class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-4 py-3 text-right font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">Besar Gaji (IDR)</th>
                    <th class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-4 py-3 text-right font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">Potongan / PL (IDR)</th>
                    <th class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-4 py-3 text-right font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">Jumlah Dibayar (IDR)</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($rincianGaji as $i => $row)
                    @php
                        $besarGaji = (float) ($row['besar_gaji'] ?? 0);
                        $potongan = (float) ($row['potongan'] ?? 0);
                        $jumlahDibayar = (float) ($row['jumlah_dibayar'] ?? ($besarGaji - $potongan));
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <td class="px-4 py-3 text-gray-500">{{ $i + 1 }}</td>
                        <td class="px-4 py-3 font-medium">{{ $row['unit_org'] ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $row['nama_unit'] ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $row['via'] ?? '-' }}</td>
                        <td class="px-4 py-3 text-right tabular-nums">{{ number_format($besarGaji, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums text-red-600 dark:text-red-400">{{ number_format($potongan, 2, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right tabular-nums font-semibold text-emerald-600 dark:text-emerald-400">{{ number_format($jumlahDibayar, 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                            <div class="flex flex-col items-center justify-center gap-2">
                                <x-filament::icon icon="heroicon-o-document-magnifying-glass" class="h-8 w-8 text-gray-400" />
                                <p class="font-medium">Belum ada data Rincian Gaji yang dimuat.</p>
                                <p class="text-xs text-gray-400">Klik ikon pencarian pada kolom <strong>Tgl Proses</strong> untuk memilih Bukti Gaji.</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
            @if (!empty($rincianGaji))
                <tfoot>
                    <tr class="font-bold text-gray-900 dark:text-white">
                        <td colspan="4" class="sticky bottom-0 z-10 border-t-2 border-primary-500 bg-gray-200 px-4 py-3 text-right text-xs uppercase tracking-wider text-primary-600 shadow-[0_-2px_4px_rgba(0,0,0,0.08)] dark:border-primary-800 dark:bg-gray-800 dark:text-primary-400">
                            Total Jumlah Pembayaran :
                        </td>
                        <td class="sticky bottom-0 z-10 border-t-2 border-primary-500 bg-gray-200 px-4 py-3 text-right tabular-nums shadow-[0_-2px_4px_rgba(0,0,0,0.08)] dark:border-primary-800 dark:bg-gray-800">
                            {{ number_format(collect($rincianGaji)->sum(fn ($r) => (float) ($r['besar_gaji'] ?? 0)), 2, ',', '.') }}
                        </td>
                        <td class="sticky bottom-0 z-10 border-t-2 border-primary-500 bg-gray-200 px-4 py-3 text-right tabular-nums text-red-600 shadow-[0_-2px_4px_rgba(0,0,0,0.08)] dark:border-primary-800 dark:bg-gray-800 dark:text-red-400">
                            {{ number_format(collect($rincianGaji)->sum(fn ($r) => (float) ($r['potongan'] ?? 0)), 2, ',', '.') }}
                        </td>
                        <td class="sticky bottom-0 z-10 border-t-2 border-primary-500 bg-gray-200 px-4 py-3 text-right text-base tabular-nums text-emerald-600 shadow-[0_-2px_4px_rgba(0,0,0,0.08)] dark:border-primary-800 dark:bg-gray-800 dark:text-emerald-400">
                            {{ number_format($this->jumlahPembayaran, 2, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
