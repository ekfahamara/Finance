<div class="overflow-x-auto max-h-96">
    <table class="w-full text-sm border border-gray-200 dark:border-white/10">
        <thead class="bg-gray-100 dark:bg-white/5 text-gray-700 dark:text-gray-300">
            <tr>
                <th class="px-3 py-2 text-left">NIK / Kode</th>
                <th class="px-3 py-2 text-left">Nama Penanggung Jawab</th>
                <th class="px-3 py-2 text-center">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100 dark:divide-white/5">
            @forelse ($pjs as $pj)
                <tr class="hover:bg-gray-50 dark:hover:bg-white/5">
                    <td class="px-3 py-2 font-mono font-semibold">{{ $pj->i_emp_own1 }}</td>
                    <td class="px-3 py-2">{{ $pj->n_emp_own1 }}</td>
                    <td class="px-3 py-2 text-center">
                        <x-filament::button
                            size="xs"
                            wire:click="pilihPj('{{ $pj->i_emp_own1 }}', '{{ addslashes($pj->n_emp_own1) }}')"
                        >
                            Pilih
                        </x-filament::button>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" class="px-3 py-6 text-center text-gray-500">
                        Tidak ada data penanggung jawab.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>
