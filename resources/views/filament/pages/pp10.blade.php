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
                PP10
            </span>
        </nav>
    </div>

    {{-- Form Input PP10 (TMEMPPL) --}}
    <form wire:submit.prevent="ok" class="mt-6">
        {{ $this->form }}
    </form>

    {{-- Grid rincian (Penerima, Type, Nilai, Tgl Mulai, Tgl Akhir) --}}
    @include('filament.pages.partials.rincian-pp10')

    {{-- Action Buttons (OK, Cancel, Close) --}}
    <div class="mt-6 flex w-full justify-center">
        <div class="flex flex-wrap items-center justify-center gap-3">

            <x-filament::button
                color="success"
                icon="heroicon-o-check"
                wire:click="ok"
                type="button"
            >
                OK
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
</x-filament-panels::page>
