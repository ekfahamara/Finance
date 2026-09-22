<div class="overflow-x-auto max-h-96">
    <table class="w-full text-sm border border-gray-200 dark:border-white/10">
        <thead class="bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300">
            <tr>
                <th class="px-3 py-2 text-left">Kode</th>
                <th class="px-3 py-2 text-left">Nama Bank</th>
                <th class="px-3 py-2 text-left">Cabang</th>
                <th class="px-3 py-2 text-left">Kota</th>
                <th class="px-3 py-2 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            @forelse ($banks as $b)
                <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                    <td class="px-3 py-2 font-mono font-semibold">{{ $b->c_bank }}</td>
                    <td class="px-3 py-2">{{ $b->n_bank }}</td>
                    <td class="px-3 py-2">{{ $b->n_bank_branch ?? '-' }}</td>
                    <td class="px-3 py-2">{{ $b->n_city ?? '-' }}</td>
                    <td class="px-3 py-2 text-center">
                        <x-filament::button
                            size="xs"
                            wire:click="pilihBankTujuan('{{ addslashes($b->n_bank) }}')"
                        >
                            Pilih
                        </x-filament::button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-3 py-6 text-center text-gray-500">
                        Tidak ada data bank tujuan.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
