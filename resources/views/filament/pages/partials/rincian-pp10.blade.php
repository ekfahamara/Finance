<div class="mt-6 rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10 overflow-hidden">
    <div class="flex items-center justify-between border-b border-gray-100 dark:border-white/10 px-6 py-4">
        <h3 class="text-base font-semibold text-gray-950 dark:text-white flex items-center gap-2">
            <x-filament::icon icon="heroicon-o-table-cells" class="h-5 w-5 text-primary-600" />
            Rincian PP10
        </h3>
    </div>

    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-primary-600 text-white">
                <tr>
                    <th class="px-4 py-3 text-left font-semibold">No.</th>
                    <th class="px-4 py-3 text-left font-semibold">Type</th>
                    <th class="px-4 py-3 text-right font-semibold">Nilai (IDR)</th>
                    <th class="px-4 py-3 text-left font-semibold">Tgl Mulai</th>
                    <th class="px-4 py-3 text-left font-semibold">Tgl Akhir</th>
                    <th class="px-4 py-3 text-center font-semibold">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($gridRows as $i => $row)
                    <tr class="hover:bg-gray-50 dark:hover:bg-white/5 transition-colors">
                        <td class="px-4 py-2 font-mono text-gray-500">{{ $i + 1 }}</td>
                        <td class="px-4 py-2">
                            <select
                                wire:model="gridRows.{{ $i }}.c_type"
                                @disabled($nikTerkunci)
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2 bg-white dark:bg-gray-900 disabled:opacity-60"
                            >
                                <option value="">- Pilih -</option>
                                @foreach (\App\Services\Pp10Service::TYPES as $type)
                                    <option value="{{ $type }}">{{ $type }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-4 py-2">
                            <input
                                type="number"
                                min="0"
                                step="0.01"
                                wire:model="gridRows.{{ $i }}.v_emp_prdpay"
                                @disabled($nikTerkunci)
                                placeholder="0"
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2 text-right tabular-nums disabled:opacity-60"
                            >
                        </td>
                        <td class="px-4 py-2">
                            <input
                                type="date"
                                wire:model="gridRows.{{ $i }}.d_start"
                                @disabled($nikTerkunci)
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2 disabled:opacity-60"
                            >
                        </td>
                        <td class="px-4 py-2">
                            <input
                                type="date"
                                wire:model="gridRows.{{ $i }}.d_finish"
                                @disabled($nikTerkunci)
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2 disabled:opacity-60"
                            >
                        </td>
                        <td class="px-4 py-2 text-center whitespace-nowrap">
                            @if (! $nikTerkunci)
                            <x-filament::button
                                color="success"
                                size="sm"
                                wire:click="tambahBaris"
                                type="button"
                            >
                                +
                            </x-filament::button>
                            <x-filament::button
                                color="danger"
                                size="sm"
                                wire:click="hapusBaris({{ $i }})"
                                type="button"
                            >
                                -
                            </x-filament::button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                            Belum ada baris rincian. Klik + untuk menambah baris.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
