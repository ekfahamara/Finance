<div class="overflow-x-auto max-h-96">
    <table class="w-full text-sm border border-gray-200 dark:border-white/10">
        <thead class="bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300">
            <tr>
                <th class="px-3 py-2 text-left">Jenis</th>
                <th class="px-3 py-2 text-left">Nama Bank</th>
                <th class="px-3 py-2 text-left">Nomor Rekening</th>
                <th class="px-3 py-2 text-center">Val</th>
                <th class="px-3 py-2 text-left">Unit Org</th>
                <th class="px-3 py-2 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            @forelse ($rekenings as $rek)
                <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                    <td class="px-3 py-2">{{ $rek->jenis ?? '-' }}</td>
                    <td class="px-3 py-2 font-medium">{{ $rek->nama_bank }}</td>
                    <td class="px-3 py-2 font-mono">{{ $rek->nomor_rekening }}</td>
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
                        Tidak ada rekening operasional yang tersedia.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
