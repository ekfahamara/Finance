<x-filament-panels::page>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <nav
            aria-label="Breadcrumb"
            class="flex items-center gap-2 text-sm"
        >
            <x-filament::icon
                icon="heroicon-o-home"
                class="h-5 w-5 text-gray-400 dark:text-gray-500"
            />

            <span class="text-gray-500 dark:text-gray-400">
                Beranda
            </span>

            <x-filament::icon
                icon="heroicon-m-chevron-right"
                class="h-4 w-4 text-gray-400 dark:text-gray-500"
            />

            <span class="text-gray-500 dark:text-gray-400">
                Cash Out
            </span>

            <x-filament::icon
                icon="heroicon-m-chevron-right"
                class="h-4 w-4 text-gray-400 dark:text-gray-500"
            />

            <span class="font-medium text-gray-950 dark:text-white">
                Pembayaran Gaji
            </span>
        </nav>
    </div>

    {{-- Form Input Pembayaran Gaji --}}
    <form wire:submit.prevent="insert" class="mt-6">
        {{ $this->form }}
    </form>

    {{-- Tabel Rincian Gaji (Komponen No. 10 & 11) --}}
    @include('filament.pages.partials.rincian-gaji')

    {{-- Action Buttons (Print, Insert, Update, Delete, Cancel, Close) --}}
    <div class="mt-6 flex w-full justify-center">
        <div class="flex flex-wrap items-center justify-center gap-3">

            <x-filament::button
                color="gray"
                icon="heroicon-o-printer"
                wire:click="print"
                type="button"
                :disabled="empty($rincianGaji)"
            >
                Print
            </x-filament::button>

            <x-filament::button
                color="success"
                icon="heroicon-o-plus"
                wire:click="insert"
                type="button"
                :disabled="empty($rincianGaji)"
            >
                Insert
            </x-filament::button>

            <x-filament::button
                color="primary"
                icon="heroicon-o-pencil-square"
                wire:click="update"
                type="button"
                :disabled="empty($rincianGaji) && !($isEditMode ?? false)"
            >
                Update
            </x-filament::button>

            <x-filament::button
                color="danger"
                icon="heroicon-o-trash"
                wire:click="delete"
                type="button"
                wire:confirm="Yakin ingin menghapus data pembayaran gaji ini?"
            >
                Delete
            </x-filament::button>

            <x-filament::button
                color="warning"
                icon="heroicon-o-arrow-uturn-left"
                wire:click="cancel"
                type="button"
            >
                Cancel
            </x-filament::button>

            <x-filament::button
                color="gray"
                icon="heroicon-o-x-mark"
                wire:click="close"
                type="button"
            >
                Close
            </x-filament::button>

            <x-filament::modal
                id="modal-transaksi-sebelumnya"
                width="5xl"
            >
                <x-slot name="trigger">
                    <x-filament::button
                        type="button"
                        color="info"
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
        </div>
    </div>
     
    {{-- Modal List Bukti Gaji Livewire --}}
    <livewire:list-bukti-gaji />

    {{-- Modal Print Voucher Kas Keluar --}}
    @include('filament.pages.partials.modal-print-voucher')

    {{-- Modal FormNotaTransfer --}}
    @include('filament.pages.partials.modal-form-nota-transfer')
</x-filament-panels::page>