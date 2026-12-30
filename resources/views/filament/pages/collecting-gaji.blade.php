<x-filament-panels::page>
    <div class="rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div class="p-6">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,1.25fr)_minmax(0,1fr)_minmax(0,1fr)_64px]">
                {{-- 1. Tanggal Proses Gaji --}}
                <div>
                    <label class="mb-1 flex items-center whitespace-nowrap text-sm font-medium text-gray-700 dark:text-gray-300">
                        Tanggal Proses Gaji <span class="text-red-500">*</span>
                    </label>

                    <div wire:ignore x-data="{
                        picker: null,
                        lastValid: @js($tanggalProsesGaji),
                    
                        async init() {
                            await this.waitForFlatpickr();
                    
                            this.picker = flatpickr(this.$refs.dateInput, {
                                dateFormat: 'Y-m-d',
                                altInput: true,
                                altFormat: 'd/m/Y',
                                allowInput: true,
                                clickOpens: true,
                                defaultDate: @js($tanggalProsesGaji),
                    
                                onChange: (selectedDates, dateStr) => {
                                    this.lastValid = dateStr;
                                    this.$refs.dateInput.value = dateStr;
                    
                                    this.$wire.set(
                                        'tanggalProsesGaji',
                                        dateStr
                                    );
                                },
                    
                                onClose: (selectedDates) => {
                                    if (selectedDates.length === 0) {
                                        this.picker.setDate(this.lastValid, false);
                                    }
                                },
                            });
                        },
                    
                        waitForFlatpickr() {
                            return new Promise((resolve) => {
                                if (window.flatpickr) {
                                    resolve();
                                    return;
                                }
                    
                                const check = setInterval(() => {
                                    if (window.flatpickr) {
                                        clearInterval(check);
                                        resolve();
                                    }
                                }, 50);
                            });
                        },
                    }"
                        x-on:form-direset.window="picker && picker.clear(); lastValid = null"
                        x-on:tanggal-ditolak.window="picker && picker.setDate(lastValid, false)">
                        <x-filament::input.wrapper>
                            <x-filament::input type="text" wire:model.live="tanggalProsesGaji" x-ref="dateInput"
                                placeholder="dd/mm/yyyy" class="h-10 cursor-pointer" />
                        </x-filament::input.wrapper>
                    </div>
                </div>

                {{-- 2. COA --}}
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300" for="coaSelect">
                        COA
                    </label>

                    <x-filament::input.wrapper>
                        <x-filament::input.select id="coaSelect" wire:model.live="coa" class="h-10"
                            :disabled="blank($tanggalProsesGaji)">
                            <option value="">-- Pilih COA --</option>

                            @foreach ($coaOptions as $value => $label)
                                <option value="{{ $value }}" @selected($coa === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                {{-- 3. No. Bukti Gaji (searchable, realtime) --}}
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300"
                        for="noBuktiGajiInput">
                        No. Bukti Gaji
                    </label>

                    <x-filament::input.wrapper>
                        <x-filament::input id="noBuktiGajiInput" type="text"
                            placeholder="Ketik untuk filter... (YY/MM/BG/xxxxx)" list="noBuktiGajiList"
                            autocomplete="off" wire:model.live.debounce.500ms="noBuktiGaji" class="h-10" />
                    </x-filament::input.wrapper>

                    <datalist id="noBuktiGajiList">
                        @foreach ($noBuktiOptions as $option)
                            <option value="{{ $option }}"></option>
                        @endforeach
                    </datalist>
                </div>

                {{-- 4. Bank/Kas --}}
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Bank / Kas
                    </label>

                    <x-filament::input.wrapper>
                        <x-filament::input.select x-ref="bankKasSelect" wire:model.live="bankKas" class="h-10">
                            <option value="">-- Pilih Bank/Kas --</option>

                            @foreach ($bankKasOptions as $value => $label)
                                <option value="{{ $value }}" @selected($bankKas === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                {{-- 5. Lokasi --}}
                <div>
                    <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
                        Lokasi
                    </label>

                    <x-filament::input.wrapper>
                        <x-filament::input.select x-ref="lokasiSelect" wire:model.live="lokasi" class="h-10">
                            <option value="">-- Pilih Lokasi --</option>

                            @foreach ($lokasiOptions as $value => $label)
                                <option value="{{ $value }}" @selected($lokasi === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </x-filament::input.select>
                    </x-filament::input.wrapper>
                </div>

                {{-- 6. Tombol Pilih No. Bukti (modal) --}}
                <div>
                    <label class="mb-1 block text-sm font-medium text-transparent select-none">
                        Aksi
                    </label>

                    <div class="flex h-10 gap-2">
                        <button type="button" wire:click="pilihNoBukti" title="Pilih dari Daftar Bukti Gaji"
                            class="flex h-10 flex-1 items-center justify-center rounded-lg border border-gray-300 text-gray-500 transition hover:bg-gray-50 hover:text-primary-600 dark:border-white/10 dark:text-gray-400 dark:hover:bg-white/5">
                            <x-filament::icon icon="heroicon-o-ellipsis-horizontal" class="h-4 w-4" />
                        </button>
                    </div>
                </div>

            </div>

            <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
                Rekap dimuat otomatis saat Tanggal Proses Gaji dipilih (boleh diketik manual
                format dd/mm/yyyy) dan ikut terfilter realtime setiap No. Bukti Gaji, Bank/Kas,
                atau Lokasi berubah. Klik Show untuk memuat ulang secara manual.
            </p>

            <div
                class="mt-3 flex w-full items-center justify-between gap-4 rounded-lg border border-gray-300 bg-gray-100 px-4 py-3 dark:border-white/10 dark:bg-white/5">
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Tampilan Data Potongan Karyawan
                </span>

                <x-filament::button color="primary" wire:click="tampilPotonganKaryawan" class="shrink-0">
                    Show
                </x-filament::button>
            </div>
        </div>
    </div>

    {{-- 8, 9, 10. Tabel Rekap Cost Center --}}
    <div class="mt-6 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
        <div
            class="flex flex-col gap-1 border-b border-gray-200 px-6 py-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
            <h3 class="text-base font-semibold text-gray-950 dark:text-white">
                Daftar Rekap Gaji Cost Center
            </h3>

            <div class="flex items-center gap-2">
                <span wire:loading class="text-xs text-gray-500 dark:text-gray-400">
                    Memuat data...
                </span>

                <span class="text-sm text-gray-500 dark:text-gray-400">
                    Dalam Rupiah
                </span>
            </div>
        </div>

        {{-- Area scroll tabel --}}
        <div class="max-h-[420px] overflow-x-auto overflow-y-auto">
            <table class="w-full min-w-[860px] border-separate border-spacing-0">
                {{-- HEADER --}}
                <thead>
                    <tr>
                        <th
                            class="sticky top-0 z-20 w-14 border-b border-primary-200 bg-primary-600 px-3 py-3.5 text-center text-sm font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">
                            No
                        </th>

                        <th
                            class="sticky top-0 z-20 w-14 border-b border-primary-200 bg-primary-600 px-3 py-3.5 text-center text-sm font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">
                            Ri
                        </th>

                        <th
                            class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-3 py-3.5 text-left text-sm font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">
                            Kode dan Nama Cost Center
                        </th>

                        <th
                            class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-3 py-3.5 text-left text-sm font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">
                            Lok.
                        </th>

                        <th
                            class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-3 py-3.5 text-right text-sm font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">
                            Besar Gaji
                        </th>

                        <th
                            class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-3 py-3.5 text-right text-sm font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">
                            Pihak Lain
                        </th>

                        <th
                            class="sticky top-0 z-20 border-b border-primary-200 bg-primary-600 px-3 py-3.5 text-right text-sm font-semibold text-white shadow-sm dark:border-primary-800 dark:bg-primary-950 dark:text-white">
                            Yang Bersangkutan
                        </th>
                    </tr>
                </thead>

                {{-- DATA --}}
                <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                    @forelse ($rekapCostCenter as $index => $row)
                        <tr class="even:bg-gray-50 dark:even:bg-white/5">
                            <td class="px-3 py-3 text-center text-sm text-gray-500 dark:text-gray-400">
                                {{ $index + 1 }}
                            </td>

                            <td class="px-3 py-3 text-center">
                                <button type="button" wire:click="lihatDaftarKaryawan({{ $index }})"
                                    class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-gray-500 transition hover:bg-gray-100 hover:text-primary-600 dark:text-gray-400 dark:hover:bg-white/10"
                                    title="Lihat Rincian">
                                    <x-filament::icon icon="heroicon-o-ellipsis-horizontal" class="h-4 w-4" />
                                </button>
                            </td>

                            <td class="px-3 py-3 text-sm text-gray-950 dark:text-white">
                                {{ $row['cost_center'] ?? '-' }}
                            </td>

                            <td class="px-3 py-3 text-sm text-gray-950 dark:text-white">
                                {{ $row['lokasi'] ?? '-' }}
                            </td>

                            <td class="px-3 py-3 text-right text-sm tabular-nums text-gray-950 dark:text-white">
                                {{ number_format($row['besar_gaji'] ?? 0, 0, ',', '.') }}
                            </td>

                            <td class="px-3 py-3 text-right text-sm tabular-nums text-gray-950 dark:text-white">
                                {{ number_format($row['pihak_lain'] ?? 0, 0, ',', '.') }}
                            </td>

                            <td class="px-3 py-3 text-right text-sm tabular-nums text-gray-950 dark:text-white">
                                {{ number_format($row['yang_bersangkutan'] ?? 0, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-3 py-10">
                                <x-filament::empty-state icon="heroicon-o-document-text" icon-color="gray" heading="Belum Ada Data" heading-color="gray"
                                    description="Pilih Tanggal Proses Gaji untuk menampilkan rekap Cost Center. Saring lebih lanjut dengan No. Bukti Gaji, Bank/Kas, atau Lokasi." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
      
                {{-- TOTAL --}}
                @if (count($rekapCostCenter) > 0)
                    <tfoot>
                        <!-- <tr class="border-t border-gray-200 bg-gray-200 dark:border-white/10 dark:bg-white/20"> -->
                        <tr class="border-t-2 border-primary-500 bg-primary-50/50 dark:bg-primary-950/20 font-bold text-gray-900 dark:text-white">
                            <td colspan="4"
                                class="sticky bottom-0 z-10 border-t border-gray-200 bg-gray-200 px-3 py-3 text-center text-sm font-semibold text-gray-950 shadow-[0_-2px_4px_rgba(0,0,0,0.08)] dark:border-white/10 dark:bg-gray-800 dark:text-white">
                                TOTAL
                            </td>

                            <td
                                class="sticky bottom-0 z-10 border-t border-gray-200 bg-gray-200 px-3 py-3 text-right text-sm font-semibold tabular-nums text-gray-950 shadow-[0_-2px_4px_rgba(0,0,0,0.08)] dark:border-white/10 dark:bg-gray-800 dark:text-white">
                                {{ number_format($this->sumRekap('besar_gaji'), 0, ',', '.') }}
                            </td>

                            <td
                                class="sticky bottom-0 z-10 border-t border-gray-200 bg-gray-200 px-3 py-3 text-right text-sm font-semibold tabular-nums text-gray-950 shadow-[0_-2px_4px_rgba(0,0,0,0.08)] dark:border-white/10 dark:bg-gray-800 dark:text-white">
                                {{ number_format($this->sumRekap('pihak_lain'), 0, ',', '.') }}
                            </td>

                            <td
                                class="sticky bottom-0 z-10 border-t border-gray-200 bg-gray-200 px-3 py-3 text-right text-sm font-semibold tabular-nums text-gray-950 shadow-[0_-2px_4px_rgba(0,0,0,0.08)] dark:border-white/10 dark:bg-gray-800 dark:text-white">
                                {{ number_format($this->sumRekap('yang_bersangkutan'), 0, ',', '.') }}
                            </td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    {{-- Jumlah Gaji Non-Corporate --}}
    <div class="mt-6 grid grid-cols-1 gap-3 sm:flex sm:flex-wrap sm:items-center sm:gap-4">
        <x-filament::button
            color="primary"
            icon="heroicon-m-building-office-2"
            wire:click="jumlahGajiNonCorporate"
            class="justify-center !bg-primary-500 !text-white hover:!bg-primary-300 hover:!text-primary-950"
        >
            Jumlah Gaji Non Corporate
        </x-filament::button>
    </div>

    {{-- 13-18. Tombol Aksi --}}
    <div class="mt-6 grid grid-cols-2 gap-3 items-center justify-center sm:flex sm:flex-wrap ">
        <x-filament::button
            color="primary"
            outlined
            icon="heroicon-m-printer"
            wire:click="print"
            class="h-9 justify-center !bg-primary-50 dark:bg-primary-950"
        >
            Print
        </x-filament::button>

        <x-filament::button color="success" icon="heroicon-m-plus" wire:click="insert" :disabled="!$dataLoaded || blank($coa)"
            class="justify-center">
            Insert
        </x-filament::button>

        <x-filament::button color="primary" icon="heroicon-m-pencil-square" wire:click="update" :disabled="!$dataLoaded || !$dataSudahAda"
            class="justify-center">
            Update
        </x-filament::button>

        <x-filament::button color="danger" icon="heroicon-m-trash" wire:click="delete"
            wire:confirm="Yakin ingin menghapus data collecting gaji ini dari TMEMPSALPAY? Aksi ini tidak bisa dibatalkan."
            :disabled="!$dataLoaded || !$dataSudahAda" class="justify-center">
            Delete
        </x-filament::button>

        <x-filament::button color="warning" icon="heroicon-o-arrow-uturn-left" wire:click="cancel" class="justify-center">
            Cancel
        </x-filament::button>

        <x-filament::button color="gray" icon="heroicon-m-x-mark" wire:click="close" class="justify-center">
            Close
        </x-filament::button>
    </div>

    {{-- Modal: Daftar Bukti Gaji --}}
    <x-filament::modal id="daftar-bukti-gaji" width="3xl" icon="heroicon-o-banknotes" icon-color="primary">
        <x-slot name="heading">
            Daftar Bukti Gaji Bulan {{ $tanggalProsesGaji ? $this->namaBulanIndonesia($tanggalProsesGaji) : '' }}
        </x-slot>

        @include('filament.modals.collecting-gaji.daftar-bukti-gaji')
    </x-filament::modal>

    {{-- Modal: Daftar Gaji Karyawan (Rincian) --}}
    <x-filament::modal id="daftar-gaji-karyawan" width="5xl" icon="heroicon-o-user" icon-color="primary">
        <x-slot name="heading">
            Daftar Gaji Karyawan {{ $costCenterAktif ?? '' }} – {{ $namaDivisiAktif ?? '' }}
        </x-slot>

        <x-slot name="description">
            Rincian pembayaran gaji untuk unit organisasi yang dipilih
        </x-slot>

        @include('filament.modals.collecting-gaji.daftar-gaji-karyawan')
    </x-filament::modal>

    {{-- Modal: Jumlah Gaji Non Corporate --}}
    <x-filament::modal id="gaji-non-corporate" width="4xl">
        <x-slot name="heading">
            Jumlah Gaji Non Corporate
        </x-slot>

        @include('filament.modals.collecting-gaji.gaji-non-corporate')
    </x-filament::modal>

    {{-- Modal: Print Transaksi Gaji (formulir pilihan) --}}
    <x-filament::modal id="print-transaksi-gaji" width="4xl" icon="heroicon-o-printer" icon-color="primary">
        <x-slot name="heading">
            Print Transaksi Gaji
        </x-slot>

        @include('filament.modals.collecting-gaji.print-transaksi-gaji')
    </x-filament::modal>

    {{-- Modal: Preview PDF (terpisah, hampir fullscreen khusus pratinjau) --}}
    <x-filament::modal id="preview-pdf-gaji" width="screen" icon="heroicon-o-document-text" icon-color="primary"
        sticky-footer>
        <x-slot name="heading">
            Preview PDF Collecting Gaji
        </x-slot>

        @include('filament.modals.collecting-gaji.preview-pdf-gaji')

        <x-slot name="footer">
            <div class="flex flex-wrap justify-end gap-2">
                @if ($previewUrl)
                    {{-- Unduh memakai <a> biasa (bukan wire:click) agar browser
                         yang menangani unduhan file dari route download-pdf. --}}
                    <a href="{{ $downloadUrl }}"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-primary-700 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2">
                        <x-filament::icon icon="heroicon-m-arrow-down-tray" class="h-4 w-4" />

                        Unduh PDF
                    </a>

                    <x-filament::button color="gray" wire:click="kembaliKePilihan" wire:loading.attr="disabled"
                        wire:target="kembaliKePilihan">
                        Ganti Pilihan
                    </x-filament::button>
                @endif

                <x-filament::button color="gray" x-on:click="$dispatch('close-modal', { id: 'preview-pdf-gaji' })">
                    Tutup
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    {{-- Modal: Data Potongan Karyawan --}}
    <x-filament::modal id="data-potongan-karyawan" width="5xl" icon="heroicon-o-banknotes" icon-color="primary">
        <x-slot name="heading">
            Data Potongan Karyawan
        </x-slot>

        <x-slot name="description">
            Daftar potongan karyawan berdasarkan tipe potongan yang dipilih
        </x-slot>

        @include('filament.modals.collecting-gaji.data-potongan-karyawan')
    </x-filament::modal>

    {{-- Modal: Konfirmasi Ya/Tidak saat memilih COA --}}
    <x-filament::modal id="konfirmasi-coa" width="md" icon="heroicon-o-exclamation-triangle" icon-color="warning">
        <x-slot name="heading">
            Konfirmasi Update COA
        </x-slot>

        <x-slot name="description">
            Pilih <strong>Ya</strong> untuk melanjutkan atau <strong>Tidak</strong> untuk membatalkan.
        </x-slot>

        <p class="text-sm text-gray-600 dark:text-gray-400">
            COA terpilih: <strong>{{ $coa ?? '-' }}</strong>
        </p>

        <x-slot name="footer">
            <div class="flex justify-end gap-2">
                <x-filament::button color="gray" wire:click="batalKonfirmasiCoa">
                    Tidak
                </x-filament::button>

                <x-filament::button color="warning" wire:click="konfirmasiPilihCoa">
                    Ya
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    {{-- Modal: Konfirmasi proses update THEMPSALREF --}}
    <x-filament::modal id="proses-coa" width="md" icon="heroicon-o-arrow-path" icon-color="primary">
        <x-slot name="heading">
            Proses Data COA
        </x-slot>

        <div class="space-y-3 text-sm text-gray-600 dark:text-gray-400">
            <p>
                Data VEMPSALPAY belum tersedia untuk COA <strong>{{ $coa ?? '-' }}</strong>
                pada tanggal <strong>{{ $tanggalProsesGaji ?? '-' }}</strong>.
                Apakah Anda yakin ingin memproses data ini?
            </p>

            <p>
                <strong>Tidak:</strong> proses dibatalkan.<br>
                <strong>Proses:</strong> update THEMPSALREF (c_cost, c_org_loan, v_emp_netgaji).
            </p>
        </div>

        <x-slot name="footer">
            <div class="flex justify-end gap-2">
                <x-filament::button color="gray" wire:click="batalProsesCoa">
                    Tidak
                </x-filament::button>

                <x-filament::button color="primary" wire:click="prosesCoa" wire:loading.attr="disabled"
                    wire:target="prosesCoa">
                    Proses
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    @once
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.css">

        <script src="https://cdnjs.cloudflare.com/ajax/libs/flatpickr/4.6.13/flatpickr.min.js" defer></script>
    @endonce
</x-filament-panels::page>
