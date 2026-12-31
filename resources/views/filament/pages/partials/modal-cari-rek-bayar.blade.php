<div class="font-sans">
    <div class="sticky top-0 z-20 mb-2 flex items-center justify-end gap-2 bg-white py-1 dark:bg-gray-900">
        <div class="flex h-9 w-64 items-center rounded-lg border border-gray-300 bg-white px-3 shadow-sm transition focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 dark:border-gray-700 dark:bg-gray-800">
            <input
                type="text"
                wire:model.live.debounce.300ms="searchRekeningBayar"
                x-on:keydown.enter.prevent="$event.stopPropagation()"
                aria-label="Cari nama bank, kode bank, atau nomor rekening"
                placeholder="Cari nama bank atau rekening..."
                class="h-full min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-gray-950 shadow-none outline-none placeholder:text-gray-400 focus:border-0 focus:outline-none focus:ring-0 dark:text-white"
            >
            <button
                type="button"
                wire:click="$set('searchRekeningBayar', '')"
                aria-label="Hapus pencarian"
                title="Hapus pencarian"
                class="ml-2 flex h-6 w-6 shrink-0 items-center justify-center text-gray-400 transition hover:text-gray-700 dark:hover:text-gray-200"
            >
                <x-filament::icon icon="heroicon-o-x-mark" class="h-4 w-4" />
            </button>
        </div>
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
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Jenis</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Nama Bank</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Nomor Rekening</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-center text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Val</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-left text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Unit Org</th>
                    <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-3 py-2 text-center text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($rekenings as $rek)
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                        <td class="px-3 py-2">{{ $rek->jenis ?? '-' }}</td>
                        <td class="px-3 py-2 font-medium">{{ $rek->nama_bank }}</td>
                        <td class="px-3 py-2">{{ $rek->nomor_rekening }}</td>
                        <td class="px-3 py-2 text-center font-semibold">{{ $rek->valuta }}</td>
                        <td class="px-3 py-2">{{ $rek->unit_org }}</td>
                        <td class="px-3 py-2 text-center">
                            <x-filament::button
                                size="xs"
                                wire:click="pilihRekBayar(
                                    '{{ addslashes($rek->nomor_rekening) }}',
                                    '{{ addslashes($rek->nama_bank) }}',
                                    '{{ addslashes($rek->kode_bank) }}',
                                    '{{ addslashes($rek->valuta) }}',
                                    '{{ addslashes($rek->kode_jenis_rekening) }}'
                                )"
                            >
                                Pilih
                            </x-filament::button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-3 py-6 text-center text-gray-500">
                            Tidak ada rekening yang cocok dengan pencarian.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
