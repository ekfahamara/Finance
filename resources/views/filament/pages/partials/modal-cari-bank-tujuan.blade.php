<div class="font-sans">
    <div class="sticky top-0 z-20 mb-2 flex items-center justify-end gap-2 bg-white py-1 dark:bg-gray-900">
        <input
            type="search"
            wire:model.live.debounce.300ms="searchBankTujuan"
            wire:keydown.enter.prevent="cariDaftarBankTujuan"
            aria-label="Cari kode, nama, cabang, atau kota bank"
            placeholder="Cari nama bank..."
            class="h-9 w-48 rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-950 shadow-sm placeholder:text-gray-400 focus:border-primary-500 focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
        >
        <x-filament::button
            type="button"
            size="sm"
            icon="heroicon-o-magnifying-glass"
            class="h-9"
            wire:click="cariDaftarBankTujuan"
        >
            Cari
        </x-filament::button>
        <x-filament::button
            type="button"
            size="sm"
            icon="heroicon-o-x-mark"
            color="gray"
            class="h-9"
            wire:click="$set('searchBankTujuan', '')"
        >
            Reset
        </x-filament::button>
        <x-filament::button
            type="button"
            size="sm"
            icon="heroicon-o-arrow-path"
            color="gray"
            class="h-9"
            wire:click="$refresh"
        >
            Refresh
        </x-filament::button>
    </div>

    <div class="max-h-96 overflow-auto rounded-lg border border-gray-200 dark:border-white/10">
        <table class="w-full border-separate border-spacing-0 text-sm">
            <thead>
                <tr>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Kode</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Nama Bank</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Cabang</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Kota</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-center text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($banks as $b)
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                        <td class="px-3 py-2 font-semibold">{{ $b->c_bank }}</td>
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
                            Tidak ada bank yang cocok dengan pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
