<div
    x-data="{ open: $wire.entangle('showFormNotaTransferModal') }"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-gray-950/60 backdrop-blur-sm"
>
    <div
        x-show="open"
        x-transition
        class="relative w-full max-w-4xl max-h-[95vh] flex flex-col rounded-2xl bg-white dark:bg-gray-900 shadow-2xl overflow-hidden"
    >

        {{-- Header --}}
        <div class="flex items-center justify-between border-b border-gray-200 dark:border-white/10 px-6 py-4 bg-gray-50 dark:bg-gray-800/50">
            <div>
                <h3 class="text-base font-semibold text-gray-950 dark:text-white flex items-center gap-2">
                    <x-filament::icon icon="heroicon-o-banknotes" class="h-5 w-5 text-primary-600" />
                    Form Nota Transfer
                </h3>

                <p class="text-sm text-gray-500">
                    Isi Form Nota Transfer lalu klik OK untuk menampilkan bukti cash-out
                </p>
            </div>

            <x-filament::button
                color="gray"
                wire:click="$set('showFormNotaTransferModal', false)"
            >
                Tutup
            </x-filament::button>
        </div>

        <div class="flex-1 overflow-y-auto p-6 space-y-6">

            {{-- Jenis Transfer --}}
            <div>
                <h4 class="text-sm font-semibold mb-3">
                    Pilihan Jenis Transfer
                </h4>

                <div class="space-y-2 rounded-lg border border-gray-300 dark:border-white/10 p-3">

                    <label class="flex items-center gap-2">
                        <input
                            type="radio" class="h-4 w-4 border border-gray-400 dark:border-white/20"
                            wire:model="formNotaTransferData.jenis_transfer"
                            value="TRA"
                        >

                        <span>
                            (TRA) Transfer dengan kawat / Cable Transfer
                        </span>
                    </label>

                    <label class="flex items-center gap-2">
                        <input
                            type="radio" class="h-4 w-4 border border-gray-400 dark:border-white/20"
                            wire:model="formNotaTransferData.jenis_transfer"
                            value="TRB"
                        >

                        <span>
                            (TRB) Transfer dengan surat / Mail Transfer
                        </span>
                    </label>

                </div>
            </div>

            {{-- Otorisator & Originator: gaya collecting gaji --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            {{-- Otorisator: pilih dari TMOWNER seperti collecting gaji (double-click) --}}
            <div>
                <h4 class="mb-2 text-sm font-semibold">
                    Otorisator
                </h4>

                <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
                    Double-click baris yang dimaksud.
                </p>

                <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-white/10">
                    <div class="grid grid-cols-2 bg-gray-100 px-3 py-2 text-xs font-semibold dark:bg-white/10">
                        <span>NIK</span>
                        <span>Nama</span>
                    </div>
                    <div class="max-h-48 overflow-y-auto">
                        @forelse ($daftarOperatorFormNotaTransfer as $row)
                            <div
                                wire:dblclick="pilihOperatorFormNotaTransfer('{{ $row['nik'] }}', '{{ addslashes($row['nama']) }}', '{{ addslashes($row['jabatan'] ?? '') }}')"
                                title="Double-click untuk memilih"
                                class="grid cursor-pointer grid-cols-2 border-t border-gray-100 px-3 py-2 text-sm hover:bg-primary-50 dark:border-white/5 dark:hover:bg-white/5 {{ ($formNotaTransferData['operator_nik'] ?? '') === $row['nik'] ? 'bg-primary-50 dark:bg-white/10' : '' }}"
                            >
                                <span>{{ $row['nik'] }}</span>
                                <span>{{ $row['nama'] }}</span>
                            </div>
                        @empty
                            <div class="px-3 py-4 text-center text-sm text-gray-400">
                                Tidak ada data Otorisator.
                            </div>
                        @endforelse
                    </div>
                </div>

                <x-filament::input
                    type="text"
                    readonly
                    :value="($formNotaTransferData['operator_nik'] ?? '') !== '' ? ($formNotaTransferData['operator_nik'] . ' - ' . ($formNotaTransferData['operator_nama'] ?? '')) : ''"
                    placeholder="NIK - Nama Otorisator terpilih"
                    class="mt-2"
                />

                <input
                    type="text"
                    wire:model="formNotaTransferData.operator_jabatan"
                    placeholder="Jabatan (terisi otomatis, bisa diubah)"
                    class="fi-input mt-2 w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2"
                >
            </div>

            {{-- Originator: pilih dari TMOWNER seperti collecting gaji (double-click) --}}
            <div>
                <h4 class="mb-2 text-sm font-semibold">
                    Originator
                </h4>

                <p class="mb-2 text-xs text-gray-500 dark:text-gray-400">
                    Double-click baris yang dimaksud.
                </p>

                <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-white/10">
                    <div class="grid grid-cols-2 bg-gray-100 px-3 py-2 text-xs font-semibold dark:bg-white/10">
                        <span>NIK</span>
                        <span>Nama</span>
                    </div>
                    <div class="max-h-48 overflow-y-auto">
                        @forelse ($daftarOriginatorFormNotaTransfer as $row)
                            <div
                                wire:dblclick="pilihOriginatorFormNotaTransfer('{{ $row['nik'] }}', '{{ addslashes($row['nama']) }}', '{{ addslashes($row['jabatan'] ?? '') }}')"
                                title="Double-click untuk memilih"
                                class="grid cursor-pointer grid-cols-2 border-t border-gray-100 px-3 py-2 text-sm hover:bg-primary-50 dark:border-white/5 dark:hover:bg-white/5 {{ ($formNotaTransferData['originator_nik'] ?? '') === $row['nik'] ? 'bg-primary-50 dark:bg-white/10' : '' }}"
                            >
                                <span>{{ $row['nik'] }}</span>
                                <span>{{ $row['nama'] }}</span>
                            </div>
                        @empty
                            <div class="px-3 py-4 text-center text-sm text-gray-400">
                                Tidak ada data Originator.
                            </div>
                        @endforelse
                    </div>
                </div>

                <x-filament::input
                    type="text"
                    readonly
                    :value="($formNotaTransferData['originator_nik'] ?? '') !== '' ? ($formNotaTransferData['originator_nik'] . ' - ' . ($formNotaTransferData['originator_nama'] ?? '')) : ''"
                    placeholder="NIK - Nama Originator terpilih"
                    class="mt-2"
                />

                <input
                    type="text"
                    wire:model="formNotaTransferData.originator_jabatan"
                    placeholder="Jabatan (bisa diisi manual)"
                    class="fi-input mt-2 w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2"
                >
            </div>
            </div>

            {{-- Berita --}}
            <div>
                <label class="block text-sm font-medium mb-2">
                    Berita kepada Penerima
                </label>

                <textarea
                    wire:model="formNotaTransferData.berita_penerima"
                    rows="3"
                    class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2"
                    placeholder="Berita kepada penerima"
                ></textarea>
            </div>

            {{-- Biaya Bank --}}
            <div>
                <h4 class="text-sm font-semibold mb-3">
                    Biaya Bank Koresponden atas beban
                </h4>

                <div class="space-y-2 rounded-lg border border-gray-300 dark:border-white/10 p-3">

                    <label class="flex items-center gap-2">
                        <input
                            type="radio" class="h-4 w-4 border border-gray-400 dark:border-white/20"
                            wire:model="formNotaTransferData.biaya_bank"
                            value="BENEFICIARY"
                        >
                        Penerima / Beneficiary
                    </label>

                    <label class="flex items-center gap-2">
                        <input
                            type="radio" class="h-4 w-4 border border-gray-400 dark:border-white/20"
                            wire:model="formNotaTransferData.biaya_bank"
                            value="REMITTER"
                        >
                        Pengirim / Remitter
                    </label>

                    <label class="flex items-center gap-2">
                        <input
                            type="radio" class="h-4 w-4 border border-gray-400 dark:border-white/20"
                            wire:model="formNotaTransferData.biaya_bank"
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
                        wire:model="formNotaTransferData.rekening_an"
                        class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2"
                    >
                </div>

                <div>
                    <label class="block text-sm font-medium mb-2">
                        Nama Penerima
                    </label>

                    <input
                        type="text"
                        wire:model="formNotaTransferData.nama_penerima"
                        class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2"
                    >
                </div>

            </div>

            <div>
                <label class="block text-sm font-medium mb-2">
                    Nama dan Alamat Penerima
                </label>

                <textarea
                    wire:model="formNotaTransferData.alamat_penerima"
                    rows="2"
                    class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2"
                ></textarea>
            </div>

            {{-- Bank --}}
            <div>
                <label class="block text-sm font-medium mb-2">
                    No. Rekening
                </label>

                <input
                    type="text"
                    wire:model="formNotaTransferData.no_rekening"
                    class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2"
                >
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">
                    Nama dan Alamat Bank Penerima / Beneficiary Bank
                </label>

                <textarea
                    wire:model="formNotaTransferData.nama_alamat_bank"
                    rows="3"
                    class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2"
                ></textarea>
            </div>

            <div>
                <label class="block text-sm font-medium mb-2">
                    Bank Koresponden
                </label>

                <input
                    type="text"
                    wire:model="formNotaTransferData.bank_koresponden"
                    class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2"
                >
            </div>

        </div>

        {{-- Footer --}}
        <div class="flex justify-end gap-3 border-t border-gray-200 dark:border-white/10 px-6 py-4 bg-gray-50 dark:bg-gray-800/50">

            <x-filament::button
                color="gray"
                wire:click="$set('showFormNotaTransferModal', false)"
            >
                Cancel
            </x-filament::button>

            <x-filament::button
                color="primary"
                wire:click="konfirmasiFormNotaTransfer"
            >
                OK
            </x-filament::button>

        </div>

    </div>
</div>