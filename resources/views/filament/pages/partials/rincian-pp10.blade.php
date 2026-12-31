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
                    <th class="px-4 py-3 text-left font-semibold whitespace-nowrap">No.</th>
                    <th class="px-4 py-3 text-center font-semibold whitespace-nowrap">Nama Penerima</th>
                    <th class="px-4 py-3 text-center font-semibold whitespace-nowrap">Bank</th>
                    <th class="px-4 py-3 text-center font-semibold whitespace-nowrap">No. Rekening</th>
                    <th class="px-4 py-3 text-center font-semibold whitespace-nowrap">Type</th>
                    <th class="px-4 py-3 text-center font-semibold whitespace-nowrap">Nilai (IDR)</th>
                    <th class="px-4 py-3 text-center font-semibold whitespace-nowrap">Tanggal Mulai</th>
                    <th class="px-4 py-3 text-center font-semibold whitespace-nowrap">Tanggal Akhir</th>
                    <th class="px-4 py-3 text-center font-semibold whitespace-nowrap">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @forelse ($gridRows as $i => $row)
                    @php($barisBaru = $nikTerkunci && $i >= $barisTersimpan)
                    @php($terkunci = $nikTerkunci && $i < $barisTersimpan)
                    @php($kedaluwarsa = $terkunci && \App\Services\Pp10Service::isExpired($row))
                    @php($nonaktif = $terkunci && in_array(\App\Services\Pp10Service::snapshotKey($row), $barisNonaktif, true))
                    @php($dibekukan = $kedaluwarsa || $nonaktif)
                    <tr @class([
                        'hover:bg-gray-50 dark:hover:bg-white/5 transition-colors',
                        'bg-success-50/60 dark:bg-success-500/10' => $barisBaru,
                        'bg-gray-100/80 text-gray-500 dark:bg-gray-800/70' => $kedaluwarsa,
                        'bg-warning-50/70 dark:bg-warning-500/10' => $nonaktif && ! $kedaluwarsa,
                    ])>
                        <td class="px-4 py-2 font-mono text-gray-500">
                            {{ $i + 1 }}
                            @if ($barisBaru)
                                <span class="ml-1 rounded-md bg-success-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-success-700 dark:bg-success-500/20 dark:text-success-300">
                                
                                </span>
                            @endif
                            @if ($nonaktif)
                                <span class="ml-1 rounded-md bg-warning-100 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-warning-700 dark:bg-warning-500/20 dark:text-warning-300">
                                    NONAKTIF
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-2">
                            <input
                                type="text"
                                wire:model="gridRows.{{ $i }}.n_emp_pl"
                                @disabled($terkunci)
                                maxlength="100"
                                placeholder="Nama penerima"
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2 disabled:opacity-60"
                            >
                        </td>
                        <td class="px-4 py-2 text-center">
                            <input
                                type="text"
                                wire:model="gridRows.{{ $i }}.n_bank_pl"
                                @disabled($terkunci)
                                maxlength="3"
                                placeholder="Bank"
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2 text-center uppercase disabled:opacity-60"
                            >
                        </td>
                        <td class="px-4 py-2 text-center">
                            <input
                                type="text"
                                wire:model="gridRows.{{ $i }}.i_acct_pl"
                                @disabled($terkunci)
                                maxlength="20"
                                placeholder="No. rekening"
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-3 py-2 text-center disabled:opacity-60"
                            >
                        </td>
                       <td class="px-4 py-2 text-center">
                            <select
                                wire:model="gridRows.{{ $i }}.c_type"
                                @disabled($terkunci)
                                style="min-width: 100px;"
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg pl-3 pr-8 py-2 bg-white dark:bg-gray-900 disabled:opacity-60"
                            >
                                <option value="">- Pilih -</option>
                                @foreach ($tipePp10Options as $type)
                                    <option value="{{ $type }}">{{ $type }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-4 py-2 text-center">
                            <input
                                type="number"
                                min="0"
                                step="100000"
                                wire:model="gridRows.{{ $i }}.v_emp_prdpay"
                                @disabled($terkunci)
                                placeholder="0"
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-4 py-2 text-right tabular-nums disabled:opacity-60"
                            >
                        </td>
                        <td class="px-4 py-2">
                            <input
                                type="date"
                                wire:model="gridRows.{{ $i }}.d_start"
                                @disabled($dibekukan)
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-4 py-2 disabled:opacity-60"
                            >
                        </td>
                        <td class="px-4 py-2">
                            <input
                                type="date"
                                wire:model="gridRows.{{ $i }}.d_finish"
                                @disabled($dibekukan)
                                class="fi-input w-full border border-gray-300 dark:border-white/10 rounded-lg px-4 py-2 disabled:opacity-60"
                            >
                        </td>
                        <td class="px-4 py-2 text-center whitespace-nowrap">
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
                                wire:confirm="Hapus baris ini?"
                                :disabled="$kedaluwarsa"
                                type="button"
                            >
                                -
                            </x-filament::button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="px-6 py-8 text-center text-gray-500">
                            Belum ada baris rincian. Klik + untuk menambah baris.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
