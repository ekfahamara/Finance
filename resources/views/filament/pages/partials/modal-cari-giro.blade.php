<div class="overflow-x-auto max-h-96">
    <table class="w-full text-sm border border-gray-200 dark:border-white/10">
        <thead class="bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300">
            <tr>
                <th class="px-3 py-2 text-left">No. Giro / Cek</th>
                <th class="px-3 py-2 text-left">Rekening</th>
                <th class="px-3 py-2 text-left">Keterangan</th>
                <th class="px-3 py-2 text-right">Nilai Cek</th>
                <th class="px-3 py-2 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            @forelse ($giros as $g)
                <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                    <td class="px-3 py-2 font-mono font-semibold">{{ $g->i_pay_cekbg }}</td>
                    <td class="px-3 py-2 font-mono">{{ $g->i_bank_acct }}</td>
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
