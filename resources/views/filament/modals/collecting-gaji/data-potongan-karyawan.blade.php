{{--
    Baris potongan dikirim Livewire dari TMEMPPL join TPRRMEMPII.
    Penghapusan baris (tombol minus) dan penyimpanan tombol OK keduanya
    jalan di sisi server (hapusBarisPotongan / okPotonganKaryawan);
    Alpine hanya merender ulang daftar dari sumber kebenaran database.
--}}
<div
    wire:key="data-potongan-karyawan-{{ $potonganKey }}-{{ md5(json_encode($daftarPotongan)) }}"
    x-data="{
        rows: @js($daftarPotongan),

        formatNilai(nilai) {
            return Number(nilai || 0).toLocaleString('id-ID');
        },
    }"
>
    <div class="mb-4 w-full sm:max-w-xs">
        <label class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">
            Tipe Potongan
        </label>

        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="tipePotongan" class="h-10">
                @foreach ($tipePotonganOptions as $tipe)
                    <option value="{{ $tipe }}">{{ $tipe }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    <div class="max-h-[400px] overflow-auto rounded-lg border border-gray-200 dark:border-white/10">
        <table class="w-full min-w-[900px]">
            <thead class="sticky top-0 bg-gray-100 dark:bg-white/10">
                <tr class="border-b border-gray-200 dark:border-white/10">
                    <th class="px-3 py-3 text-left text-sm font-semibold text-gray-950 dark:text-white">NIK</th>
                    <th class="px-3 py-3 text-left text-sm font-semibold text-gray-950 dark:text-white">Nama</th>
                    <th class="px-3 py-3 text-left text-sm font-semibold text-gray-950 dark:text-white">Org</th>
                    <th class="px-3 py-3 text-left text-sm font-semibold text-gray-950 dark:text-white">Nama Penerima</th>
                    <th class="px-3 py-3 text-left text-sm font-semibold text-gray-950 dark:text-white">No. Rekening</th>
                    <th class="px-3 py-3 text-left text-sm font-semibold text-gray-950 dark:text-white">Bank</th>
                    <th class="px-3 py-3 text-right text-sm font-semibold text-gray-950 dark:text-white">Nilai Potongan</th>
                    <th class="px-3 py-3 text-center text-sm font-semibold text-gray-950 dark:text-white">Aksi</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-gray-200 dark:divide-white/5">
                <template x-for="(row, index) in rows" :key="(row.nik || '') + '-' + index">
                    <tr class="even:bg-gray-50 dark:even:bg-white/5">
                        <td class="px-3 py-3 font-mono text-sm font-medium text-gray-950 dark:text-white" x-text="row.nik"></td>
                        <td class="px-3 py-3 text-sm text-gray-700 dark:text-gray-300" x-text="row.nama"></td>
                        <td class="px-3 py-3 text-sm text-gray-700 dark:text-gray-300" x-text="row.org"></td>
                        <td class="px-3 py-3 text-sm text-gray-700 dark:text-gray-300" x-text="row.nama_penerima"></td>
                        <td class="px-3 py-3 font-mono text-sm text-gray-700 dark:text-gray-300" x-text="row.no_rekening"></td>
                        <td class="px-3 py-3 text-sm text-gray-700 dark:text-gray-300" x-text="row.bank"></td>
                        <td class="px-3 py-3 text-right text-sm text-gray-700 dark:text-gray-300" x-text="formatNilai(row.nilai_potongan)"></td>

                        <td class="px-3 py-3 text-center">
                            <button
                                type="button"
                                x-on:click="$wire.hapusBarisPotongan(index)"
                                title="Hapus baris"
                                class="inline-flex items-center justify-center rounded-lg border border-red-300 px-2 py-2 text-red-500 transition hover:bg-red-50 dark:border-red-500/30 dark:hover:bg-red-500/10"
                            >
                                <x-filament::icon icon="heroicon-o-minus" class="h-4 w-4" />
                            </button>
                        </td>
                    </tr>
                </template>

                <tr x-show="rows.length === 0">
                    <td colspan="8" class="px-3 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        Tidak ada data potongan.
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <span class="text-sm text-gray-500 dark:text-gray-400" x-text="rows.length + ' data potongan'"></span>

        <div class="flex justify-end gap-2">
            <x-filament::button color="primary" x-on:click="$wire.okPotonganKaryawan()">
                OK
            </x-filament::button>

            <x-filament::button color="gray" x-on:click="$dispatch('close-modal', { id: 'data-potongan-karyawan' })">
                Close
            </x-filament::button>
        </div>
    </div>
</div>
