<div class="mt-6 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 overflow-hidden">
    <div class="flex items-center justify-between border-b border-gray-100 dark:border-white/10 px-6 py-4">
        <h3 class="text-base font-semibold text-gray-950 dark:text-white flex items-center gap-2">
            <x-filament::icon icon="heroicon-o-table-cells" class="h-5 w-5 text-primary-600" />
            Rincian Gaji (Rekap per Unit Organisasi)
        </h3>
        <span class="text-xs text-gray-500 dark:text-gray-400">
            FD Komponen No. 10 & 11
        </span>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-primary-600 text-white">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">No.</th>
                    <th class="px-4 py-3 text-left font-semibold">Unit Org.</th>
                    <th class="px-4 py-3 text-left font-semibold">Nama Unit Organisasi</th>
                    <th class="px-4 py-3 text-left font-semibold">Via</th>
                    <th class="px-4 py-3 text-right font-semibold">Besar Gaji (IDR)</th>
                    <th class="px-4 py-3 text-right font-semibold">Potongan / PL (IDR)</th>
                    <th class="px-4 py-3 text-right font-semibold">Jumlah Dibayar (IDR)</th>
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
                        <td class="px-4 py-3 font-mono text-gray-500">{{ $i + 1 }}</td>
                        <td class="px-4 py-3 font-mono font-medium">{{ $row['unit_org'] ?? '-' }}</td>
                        <td class="px-4 py-3">{{ $row['nama_unit'] ?? '-' }}</td>
                        <td class="px-4 py-3 font-mono">{{ $row['via'] ?? '-' }}</td>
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
                    <tr class="border-t-2 border-primary-500 bg-primary-50/50 dark:bg-primary-950/20 font-bold text-gray-900 dark:text-white">
                        <td colspan="4" class="px-4 py-3 text-right text-primary-600 dark:text-primary-400 uppercase tracking-wider text-xs">
                            Total Jumlah Pembayaran :
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums">
                            {{ number_format(collect($rincianGaji)->sum(fn ($r) => (float) ($r['besar_gaji'] ?? 0)), 2, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums text-red-600 dark:text-red-400">
                            {{ number_format(collect($rincianGaji)->sum(fn ($r) => (float) ($r['potongan'] ?? 0)), 2, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-right tabular-nums text-emerald-600 dark:text-emerald-400 text-base">
                            {{ number_format($this->jumlahPembayaran, 2, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
