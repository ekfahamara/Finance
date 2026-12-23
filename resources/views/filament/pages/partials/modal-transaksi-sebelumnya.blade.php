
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

    <div class="space-y-4">
        <div class="w-full">
            <input
                type="text"
                wire:model.live.debounce.300ms="searchTransaksiSebelumnya"
                placeholder="Cari nomor bukti atau uraian pembayaran..."
                autocomplete="off"
                class="block h-10 w-full rounded-lg border border-gray-300 px-4 text-sm shadow-sm placeholder:text-gray-400 focus:border-primary-500 focus:ring-1 focus:ring-primary-500 dark:border-gray-700 dark:bg-gray-800 dark:text-white"
            />
        </div>

        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-100 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3">No. Bukti</th>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Uraian Pembayaran</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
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
                                    color="warning"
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
    </div>
</x-filament::modal>