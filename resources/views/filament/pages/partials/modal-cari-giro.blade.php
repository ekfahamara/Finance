<div class="font-sans">
    <div class="max-h-96 overflow-auto rounded-lg border border-gray-200 dark:border-white/10">
        <table class="w-full border-separate border-spacing-0 text-sm">
            <thead>
                <tr>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">No. Giro / Cek</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Rekening</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Keterangan</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-right text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Nilai Cek</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-center text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($giros as $g)
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                        <td class="px-3 py-2 font-semibold">{{ $g->i_pay_cekbg }}</td>
                        <td class="px-3 py-2">{{ $g->i_bank_acct }}</td>
                        <td class="px-3 py-2">{{ $g->e_emp_appr ?? '-' }}</td>
                        <td class="px-3 py-2 text-right tabular-nums">{{ number_format($g->v_inv_payrecpt, 2, ',', '.') }}</td>
                        <td class="px-3 py-2 text-center">
                            <x-filament::button
                                size="xs"
                                wire:click="pilihGiro('{{ $g->i_pay_cekbg }}')"
                            >
                                Pilih
                            </x-filament::button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-3 py-6 text-center text-gray-500">
                            Tidak ada bilyet giro/cek yang tersedia untuk rekening ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
