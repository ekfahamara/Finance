<div
    x-data="{ open: $wire.entangle('showTransferModal') }"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-sm"
>
    <div
        x-show="open"
        x-transition
        class="relative w-full max-w-4xl max-h-[95vh] overflow-y-auto rounded-xl bg-white dark:bg-gray-900 shadow-2xl"
    >

        {{-- Header --}}
        <div class="flex items-center justify-between border-b px-6 py-4">
            <div>
                <h3 class="text-lg font-semibold text-gray-950 dark:text-white">
                    Nota Transfer
                </h3>

                <p class="text-sm text-gray-500">
                    Konfirmasi Nota Transfer 
                </p>
            </div>

            <button
                type="button"
                wire:click="$set('showTransferModal', false)"
                class="text-gray-500 hover:text-gray-700"
            >
                ✕
            </button>
        </div>

        <div class="p-6 space-y-6">

            {{-- Jenis Transfer --}}
            <div>
                <h4 class="text-sm font-semibold mb-3">
                    Pilihan Jenis Transfer
                </h4>

                <div class="space-y-2">

                    <label class="flex items-center gap-2">
                        <input
                            type="radio"
                            wire:model="transferData.jenis_transfer"
                            value="TRA"
                        >

                        <span>
                            (TRA) Transfer dengan kawat / Cable Transfer
                        </span>
                    </label>

                    <label class="flex items-center gap-2">
                        <input
                            type="radio"
                            wire:model="transferData.jenis_transfer"
                            value="TRB"
                        >

                        <span>
                            (TRB) Transfer dengan surat / Mail Transfer
                        </span>
                    </label>

                </div>
            </div>

            {{-- Operator --}}
            <div>
                <h4 class="text-sm font-semibold mb-3">
                    Operator
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">

                    <input
                        type="text"
                        wire:model="transferData.operator_nik"
                        placeholder="NIK"
                        class="fi-input"
                    >

                    <input
                        type="text"
                        wire:model="transferData.operator_nama"
                        placeholder="Nama"
                        class="fi-input"
                    >

                    <input
                        type="text"
                        wire:model="transferData.operator_jabatan"
                        placeholder="Jabatan"
                        class="fi-input"
                    >

                </div>
            </div>

            {{-- Originator --}}
            <div>
                <h4 class="text-sm font-semibold mb-3">
                    Originator
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">

                    <input
                        type="text"
                        wire:model="transferData.originator_nik"
                        placeholder="NIK"
                        class="fi-input"
                    >

                    <input
                        type="text"
                        wire:model="transferData.originator_nama"
                        placeholder="Nama"
                        class="fi-input"
                    >

                    <input
                        type="text"
                        wire:model="transferData.originator_jabatan"
                        placeholder="Jabatan"
                        class="fi-input"
                    >

                </div>
            </div>

            {{-- Berita --}}
            <div>
                <label class="block text-sm font-medium mb-2">
                    Berita kepada Penerima
                </label>

                <textarea
                    wire:model="transferData.berita_penerima"
                    rows="3"
                    class="fi-input w-full"
                    placeholder="Berita kepada penerima"
                ></textarea>
            </div>

            {{-- Biaya Bank --}}
            <div>
                <h4 class="text-sm font-semibold mb-3">
                    Biaya Bank Koresponden atas beban
                </h4>

                <div class="space-y-2">

                    <label class="flex items-center gap-2">
                        <input
                            type="radio"
                            wire:model="transferData.biaya_bank"
                            value="BENEFICIARY"
                        >
                        Penerima / Beneficiary
                    </label>

                    <label class="flex items-center gap-2">
                        <input
                            type="radio"
                            wire:model="transferData.biaya_bank"
                            value="REMITTER"
                        >
                        Pengirim / Remitter
                    </label>

                    <label class="flex items-center gap-2">
                        <input
                            type="radio"
                            wire:model="transferData.biaya_bank"
                            value="NONE"
                        >
                        Tanpa Biaya
                    </label>

                </div>
            </div>

            {{-- Rekening Penerima --}}
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">

                <div>
                    <label class="block text-sm font-medium mb-2">
                        Rekening A/n
                    </label>

                    <input
                        type="text"
                        wire:model="transferData.rekening_an"
                        class="fi-input w-full"
                    >
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">
                        Nama Penerima
                    </label>

                    <input
                        type="text"
                        wire:model="transferData.nama_penerima"
                        class="fi-input w-full"
                    >
                </div>

            </div>

            <div>
                <label class="block text-sm font-medium mb-2">
                    Nama dan Alamat Penerima
                </label>

                <textarea
                    wire:model="transferData.alamat_penerima"
                    rows="2"
                    class="fi-input w-full"
                ></textarea>
            </div>

            {{-- Bank --}}
            <div>
                <label class="block text-sm font-medium mb-2">
                    No. Rekening
                </label>

                <input
                    type="text"
                    wire:model="transferData.no_rekening"
                    class="fi-input w-full"
                >
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">
                    Nama dan Alamat Bank Penerima / Beneficiary Bank
                </label>

                <textarea
                    wire:model="transferData.nama_alamat_bank"
                    rows="3"
                    class="fi-input w-full"
                ></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">
                    Bank Koresponden
                </label>

                <input
                    type="text"
                    wire:model="transferData.bank_koresponden"
                    class="fi-input w-full"
                >
            </div>

        </div>

        {{-- Footer --}}
        <div class="flex justify-end gap-3 border-t px-6 py-4">

            <x-filament::button
                color="gray"
                wire:click="$set('showTransferModal', false)"
            >
                Cancel
            </x-filament::button>

            <x-filament::button
                color="primary"
                wire:click="konfirmasiTransfer"
            >
                OK
            </x-filament::button>

        </div>

    </div>
</div>