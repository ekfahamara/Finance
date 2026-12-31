
<x-filament::modal
    id="modal-transaksi-sebelumnya"
    width="5xl"
>
    <x-slot name="trigger">
        <x-filament::button
            type="button"
            color="primary"
            icon="heroicon-o-clock"
        >
            Muat Transaksi Sebelumnya
        </x-filament::button>
    </x-slot>

    <x-slot name="heading">
        Daftar Transaksi Sebelumnya
    </x-slot>

    <x-slot name="description">
        Pilih transaksi yang ingin dimuat atau diperbarui.
    </x-slot>

    <div class="font-sans">
        <div class="sticky top-0 z-20 mb-2 flex items-center justify-end gap-2 bg-white py-1 dark:bg-gray-900">
            <div class="flex h-9 w-80 items-center rounded-lg border border-gray-300 bg-white px-3 shadow-sm transition focus-within:border-primary-500 focus-within:ring-1 focus-within:ring-primary-500 dark:border-gray-700 dark:bg-gray-800">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="searchTransaksiSebelumnya"
                    x-on:keydown.enter.prevent="$event.stopPropagation()"
                    placeholder="Cari nomor bukti atau uraian pembayaran..."
                    autocomplete="off"
                    aria-label="Cari nomor bukti atau uraian pembayaran"
                    class="h-full min-w-0 flex-1 border-0 bg-transparent p-0 text-sm text-gray-950 shadow-none outline-none placeholder:text-gray-400 focus:border-0 focus:outline-none focus:ring-0 dark:text-white"
                />
                <button
                    type="button"
                    wire:click="$set('searchTransaksiSebelumnya', '')"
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

        <div class="max-h-96 overflow-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full border-separate border-spacing-0 text-left text-sm">
                <thead>
                    <tr>
                        <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-4 py-3 text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">No. Bukti</th>
                        <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-4 py-3 text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Tanggal</th>
                        <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-4 py-3 text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Uraian Pembayaran</th>
                        <th class="sticky top-0 z-10 border-b border-primary-700 bg-primary-600 px-4 py-3 text-center text-white shadow-sm dark:border-primary-800 dark:bg-primary-950">Aksi</th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($this->getDaftarTransaksiSebelumnya() as $transaksi)
                        <tr
                            wire:key="transaksi-{{ $transaksi->i_inv_payrecpt }}"
                            class="hover:bg-gray-50 dark:hover:bg-gray-800"
                        >
                            <td class="whitespace-nowrap px-4 py-3 font-medium">
                                {{ $transaksi->i_inv_payrecpt }}
                            </td>

                            <td class="whitespace-nowrap px-4 py-3">
                                {{ $transaksi->d_inv_payrecpt
                                    ? \Illuminate\Support\Carbon::parse($transaksi->d_inv_payrecpt)->format('d/m/Y')
                                    : '-' }}
                            </td>

                            <td class="px-4 py-3">
                                {{ $transaksi->e_inv_payrecpt ?: '-' }}
                            </td>

                            <td class="px-4 py-3 text-center">
                                <x-filament::button
                                    type="button"
                                    size="sm"
                                    color="primary"
                                    wire:click="muatTransaksiLama('{{ $transaksi->i_inv_payrecpt }}')"
                                    wire:loading.attr="disabled"
                                    wire:target="muatTransaksiLama"
                                >
                                    Pilih
                                </x-filament::button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-gray-500">
                                Transaksi tidak ditemukan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-4 flex justify-end">
            <x-filament::button
                type="button"
                color="gray"
                x-on:click="$dispatch('close-modal', { id: 'modal-transaksi-sebelumnya' })"
            >
                Tutup
            </x-filament::button>
        </div>
    </div>
</x-filament::modal>