<div class="overflow-x-auto max-h-96">
    <table class="w-full text-sm border border-gray-200 dark:border-white/10">
        <thead class="bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300">
            <tr>
                <th class="px-3 py-2 text-left">Pgm</th>
                <th class="px-3 py-2 text-left">Sub No</th>
                <th class="px-3 py-2 text-left">Kd PON</th>
                <th class="px-3 py-2 text-left">Uraian Project</th>
                <th class="px-3 py-2 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            @forelse ($pons as $p)
                <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                    <td class="px-3 py-2 font-mono font-semibold">{{ $p->c_pgm }}</td>
                    <td class="px-3 py-2 font-mono">{{ $p->c_pgm_sub }}</td>
                    <td class="px-3 py-2 font-mono">{{ $p->c_pgm_ver }}</td>
                    <td class="px-3 py-2">{{ $p->e_pgm }}</td>
                    <td class="px-3 py-2 text-center">
                        <x-filament::button
                            size="xs"
                            wire:click="pilihPon('{{ $p->c_pgm }}', '{{ $p->c_pgm_sub }}', '{{ $p->c_pgm_ver }}', '{{ addslashes($p->e_pgm) }}')"
                        >
                            Pilih
                        </x-filament::button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="px-3 py-6 text-center text-gray-500">
                        Tidak ada data project PON.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
