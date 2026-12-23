<x-filament-panels::page>
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between print:hidden">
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
    <form wire:submit.prevent="insert" class="mt-6 print:hidden">
        {{ $this->form }}
    </form>

    {{-- Tabel Rincian Gaji (Komponen No. 10 & 11) --}}
    <div class="print:hidden">
        @include('filament.pages.partials.rincian-gaji')
    </div>

    {{-- Action Buttons (Print, Insert, Update, Delete, Cancel, Close) --}}
    <div class="mt-6 flex w-full justify-center print:hidden">
        <div class="flex flex-wrap items-center justify-center gap-3">

            <x-filament::button
                color="primary"
                outlined
                icon="heroicon-o-printer"
                wire:click="print"
                class="h-9 justify-center !bg-primary-50 dark:bg-primary-950"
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
        </div>
    </div>
     
    {{-- Modal List Bukti Gaji Livewire --}}
    <div class="print:hidden">
        <livewire:list-bukti-gaji />
    </div>

    {{-- Modal Print Voucher Kas Keluar --}}
    @include('filament.pages.partials.modal-print-voucher')

    {{-- Modal FormNotaTransfer --}}
    <div class="print:hidden">
        @include('filament.pages.partials.modal-form-nota-transfer')
    </div>
</x-filament-panels::page>