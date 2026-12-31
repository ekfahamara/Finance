<div
    x-data="{
        open: $wire.entangle('showFormNotaTransferModal')
    }"
    x-show="open"
    x-cloak
    x-init="
        document.body.style.overflow = open ? 'hidden' : '';

        $watch('open', value => {
            document.body.style.overflow = value ? 'hidden' : '';
        });
    "
    style="
        position: fixed;
        top: 0;
        left: 0;
        width: 100vw;
        height: 100vh;
        height: 100dvh;
        z-index: 99999;
        background: rgba(0, 0, 0, 0.55);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        box-sizing: border-box;
    "
>
    <div
    x-show="open"
    x-transition
    style="
        width: min(1100px, calc(100vw - 32px));
        max-height: calc(100vh - 32px);
        max-height: calc(100dvh - 32px);
        display: flex;
        flex-direction: column;
        overflow: hidden;
        background: #ffffff;
        border-radius: 6px;
        box-shadow: 0 20px 50px rgba(0,0,0,.30);
        margin: 0 auto;
    "
>

        {{-- =========================================================
            HEADER
        ========================================================== --}}
        <div
            style="
                flex-shrink: 0;
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 8px 12px;
                background: #1976d2;
                color: #ffffff;
            "
        >
            <div style="font-size: 14px; font-weight: 600;">
                Nota Transfer
            </div>

            <button
                type="button"
                wire:click="$set('showFormNotaTransferModal', false)"
                style="
                    border: 0;
                    background: transparent;
                    color: #ffffff;
                    font-size: 22px;
                    line-height: 1;
                    cursor: pointer;
                    padding: 0 4px;
                "
                title="Tutup"
            >
                ×
            </button>
        </div>


        {{-- =========================================================
            SUB HEADER
        ========================================================== --}}
        <div
            style="
                flex-shrink: 0;
                padding: 7px 12px;
                border-bottom: 1px solid #d5d5d5;
                background: #f5f5f5;
            "
        >
            <div
                style="
                    font-size: 13px;
                    font-weight: 600;
                    color: #222;
                "
            >
                Konfirmasi Nota Transfer
            </div>

            <div
                style="
                    margin-top: 2px;
                    font-size: 10px;
                    color: #777;
                "
            >
                Isi Form Nota Transfer lalu klik OK untuk menampilkan bukti cash-out
            </div>
        </div>


        {{-- =========================================================
            CONTENT
        ========================================================== --}}
        <div
            style="
                flex: 0 1 auto;
                min-height: 0;
                max-height: calc(100vh - 200px);
                max-height: calc(100dvh - 200px);
                overflow-y: auto;
                box-sizing: border-box;
                padding: 8px;
                background: #eeeeee;
            "
        >

            <div
                style="
                    display: grid;
                    grid-template-columns: 300px minmax(0, 1fr);
                    gap: 8px;
                    align-items: start;
                "
            >

                {{-- =================================================
                    LEFT PANEL
                ================================================== --}}
                <div
                    style="
                        border: 1px solid #cfcfcf;
                        background: #ffffff;
                        border-radius: 3px;
                    "
                >

                    <div
                        style="
                            padding: 5px 8px;
                            background: #e9eef5;
                            border-bottom: 1px solid #c7d0da;
                            font-size: 11px;
                            font-weight: 600;
                            color: #333;
                        "
                    >
                        Pilihan Isian Nota
                    </div>

                    <div style="padding: 10px;">

                        {{-- JENIS TRANSFER --}}
                        <div style="margin-bottom: 14px;">

                            <div
                                style="
                                    margin-bottom: 5px;
                                    font-size: 11px;
                                    font-weight: 600;
                                    color: #333;
                                "
                            >
                                Pilihan Jenis Transfer
                            </div>

                            <div
                                style="
                                    padding: 7px 8px;
                                    border: 1px solid #cfcfcf;
                                    border-radius: 3px;
                                "
                            >

                                <label
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 6px;
                                        margin-bottom: 5px;
                                        font-size: 11px;
                                        cursor: pointer;
                                    "
                                >
                                    <input
                                        type="radio"
                                        wire:model="formNotaTransferData.jenis_transfer"
                                        value="TRA"
                                        style="margin: 0;"
                                    >

                                    <span>
                                        (TRA) Transfer dengan kawat / Cable Transfer
                                    </span>
                                </label>

                                <label
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 6px;
                                        font-size: 11px;
                                        cursor: pointer;
                                    "
                                >
                                    <input
                                        type="radio"
                                        wire:model="formNotaTransferData.jenis_transfer"
                                        value="TRB"
                                        style="margin: 0;"
                                    >

                                    <span>
                                        (TRB) Transfer dengan surat / Mail Transfer
                                    </span>
                                </label>

                            </div>
                        </div>


                        {{-- BERITA --}}
                        <div style="margin-bottom: 14px;">

                            <label
                                style="
                                    display: block;
                                    margin-bottom: 5px;
                                    font-size: 11px;
                                    font-weight: 600;
                                    color: #333;
                                "
                            >
                                Berita kepada Penerima :
                            </label>

                            <textarea
                                wire:model="formNotaTransferData.berita_penerima"
                                rows="3"
                                style="
                                    width: 100%;
                                    box-sizing: border-box;
                                    resize: vertical;
                                    border: 1px solid #c8c8c8;
                                    border-radius: 3px;
                                    padding: 6px;
                                    font-size: 11px;
                                "
                                placeholder="Berita kepada penerima"
                            ></textarea>

                        </div>


                        {{-- BIAYA BANK --}}
                        <div style="margin-bottom: 14px;">

                            <div
                                style="
                                    margin-bottom: 5px;
                                    font-size: 11px;
                                    font-weight: 600;
                                    color: #333;
                                "
                            >
                                Biaya Bank Koresponden atas beban :
                            </div>

                            <div
                                style="
                                    padding: 7px 8px;
                                    border: 1px solid #cfcfcf;
                                    border-radius: 3px;
                                "
                            >

                                <label
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 6px;
                                        margin-bottom: 5px;
                                        font-size: 11px;
                                        cursor: pointer;
                                    "
                                >
                                    <input
                                        type="radio"
                                        wire:model="formNotaTransferData.biaya_bank"
                                        value="BENEFICIARY"
                                        style="margin: 0;"
                                    >

                                    <span>Penerima / Beneficiary</span>
                                </label>

                                <label
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 6px;
                                        margin-bottom: 5px;
                                        font-size: 11px;
                                        cursor: pointer;
                                    "
                                >
                                    <input
                                        type="radio"
                                        wire:model="formNotaTransferData.biaya_bank"
                                        value="REMITTER"
                                        style="margin: 0;"
                                    >

                                    <span>Pengirim / Remitter</span>
                                </label>

                                <label
                                    style="
                                        display: flex;
                                        align-items: center;
                                        gap: 6px;
                                        font-size: 11px;
                                        cursor: pointer;
                                    "
                                >
                                    <input
                                        type="radio"
                                        wire:model="formNotaTransferData.biaya_bank"
                                        value="NONE"
                                        style="margin: 0;"
                                    >

                                    <span>Tanpa Biaya</span>
                                </label>

                            </div>
                        </div>


                        {{-- REKENING A/N --}}
                        <div style="margin-bottom: 14px;">

                            <label
                                style="
                                    display: block;
                                    margin-bottom: 5px;
                                    font-size: 11px;
                                    font-weight: 600;
                                    color: #333;
                                "
                            >
                                Rekening A/n :
                            </label>

                            <input
                                type="text"
                                wire:model="formNotaTransferData.rekening_an"
                                style="
                                    width: 100%;
                                    box-sizing: border-box;
                                    border: 1px solid #c8c8c8;
                                    border-radius: 3px;
                                    padding: 6px;
                                    font-size: 11px;
                                "
                            >

                        </div>


                        {{-- BANK KORESPONDEN --}}
                        <div>

                            <label
                                style="
                                    display: block;
                                    margin-bottom: 5px;
                                    font-size: 11px;
                                    font-weight: 600;
                                    color: #333;
                                "
                            >
                                Bank Koresponden :
                            </label>

                            <input
                                type="text"
                                wire:model="formNotaTransferData.bank_koresponden"
                                style="
                                    width: 100%;
                                    box-sizing: border-box;
                                    border: 1px solid #c8c8c8;
                                    border-radius: 3px;
                                    padding: 6px;
                                    font-size: 11px;
                                "
                            >

                        </div>

                    </div>
                </div>


                {{-- =================================================
                    RIGHT PANEL
                ================================================== --}}
                <div
                    style="
                        border: 1px solid #cfcfcf;
                        background: #ffffff;
                        border-radius: 3px;
                        min-width: 0;
                    "
                >

                    <div
                        style="
                            padding: 5px 8px;
                            background: #e9eef5;
                            border-bottom: 1px solid #c7d0da;
                            font-size: 11px;
                            font-weight: 600;
                            color: #333;
                        "
                    >
                        Double Click baris yang dimaksud di bawah ini :
                    </div>

                    <div style="padding: 10px;">

                        {{-- =================================================
                            OTORISATOR & ORIGINATOR
                        ================================================== --}}
                        <div
                            style="
                                display: grid;
                                grid-template-columns: 1fr 1fr;
                                gap: 12px;
                                margin-bottom: 10px;
                            "
                        >

                            {{-- OTORISATOR --}}
                            <div style="min-width: 0;">

                                <div
                                    style="
                                        margin-bottom: 5px;
                                        font-size: 11px;
                                        font-weight: 600;
                                        color: #333;
                                    "
                                >
                                    Otorisator :
                                </div>

                                <div
                                    style="
                                        overflow: hidden;
                                        border: 1px solid #c8c8c8;
                                        border-radius: 3px;
                                    "
                                >

                                    <div
                                        style="
                                            display: grid;
                                            grid-template-columns: 70px minmax(0, 1fr);
                                            background: #e9e9e9;
                                            border-bottom: 1px solid #c8c8c8;
                                            font-size: 10px;
                                            font-weight: 600;
                                        "
                                    >
                                        <div style="padding: 4px 6px; border-right: 1px solid #c8c8c8;">
                                            NIK
                                        </div>

                                        <div style="padding: 4px 6px;">
                                            Nama
                                        </div>
                                    </div>

                                    <div style="height: 92px; overflow-y: auto;">

                                        @forelse ($daftarOperatorFormNotaTransfer as $row)

                                            <div
                                                wire:dblclick="pilihOperatorFormNotaTransfer('{{ $row['nik'] }}', '{{ addslashes($row['nama']) }}', '{{ addslashes($row['jabatan'] ?? '') }}')"
                                                title="Double-click untuk memilih"
                                                style="
                                                    display: grid;
                                                    grid-template-columns: 70px minmax(0, 1fr);
                                                    border-bottom: 1px solid #eeeeee;
                                                    cursor: pointer;
                                                    font-size: 10px;
                                                    background: {{ ($formNotaTransferData['operator_nik'] ?? '') === $row['nik'] ? '#e8f1ff' : '#ffffff' }};
                                                "
                                            >

                                                <div
                                                    style="
                                                        padding: 5px 6px;
                                                        border-right: 1px solid #eeeeee;
                                                        white-space: nowrap;
                                                    "
                                                >
                                                    {{ $row['nik'] }}
                                                </div>

                                                <div
                                                    style="
                                                        padding: 5px 6px;
                                                        overflow: hidden;
                                                        text-overflow: ellipsis;
                                                        white-space: nowrap;
                                                    "
                                                >
                                                    {{ $row['nama'] }}
                                                </div>

                                            </div>

                                        @empty

                                            <div
                                                style="
                                                    padding: 15px 8px;
                                                    text-align: center;
                                                    font-size: 10px;
                                                    color: #999;
                                                "
                                            >
                                                Tidak ada data Otorisator.
                                            </div>

                                        @endforelse

                                    </div>
                                </div>


                                {{-- SELECTED OTORISATOR --}}
                                <input
                                    type="text"
                                    readonly
                                    value="{{ ($formNotaTransferData['operator_nik'] ?? '') !== ''
                                        ? $formNotaTransferData['operator_nik'] . ' - ' . ($formNotaTransferData['operator_nama'] ?? '')
                                        : '' }}"
                                    placeholder="NIK - Nama Otorisator"
                                    style="
                                        width: 100%;
                                        box-sizing: border-box;
                                        margin-top: 5px;
                                        border: 1px solid #c8c8c8;
                                        border-radius: 3px;
                                        padding: 5px 6px;
                                        font-size: 10px;
                                    "
                                >

                                <input
                                    type="text"
                                    wire:model="formNotaTransferData.operator_jabatan"
                                    placeholder="Jabatan"
                                    style="
                                        width: 100%;
                                        box-sizing: border-box;
                                        margin-top: 4px;
                                        border: 1px solid #c8c8c8;
                                        border-radius: 3px;
                                        padding: 5px 6px;
                                        font-size: 10px;
                                    "
                                >

                            </div>


                            {{-- ORIGINATOR --}}
                            <div style="min-width: 0;">

                                <div
                                    style="
                                        margin-bottom: 5px;
                                        font-size: 11px;
                                        font-weight: 600;
                                        color: #333;
                                    "
                                >
                                    Originator :
                                </div>

                                <div
                                    style="
                                        overflow: hidden;
                                        border: 1px solid #c8c8c8;
                                        border-radius: 3px;
                                    "
                                >

                                    <div
                                        style="
                                            display: grid;
                                            grid-template-columns: 70px minmax(0, 1fr);
                                            background: #e9e9e9;
                                            border-bottom: 1px solid #c8c8c8;
                                            font-size: 10px;
                                            font-weight: 600;
                                        "
                                    >
                                        <div style="padding: 4px 6px; border-right: 1px solid #c8c8c8;">
                                            NIK
                                        </div>

                                        <div style="padding: 4px 6px;">
                                            Nama
                                        </div>
                                    </div>

                                    <div style="height: 92px; overflow-y: auto;">

                                        @forelse ($daftarOriginatorFormNotaTransfer as $row)

                                            <div
                                                wire:dblclick="pilihOriginatorFormNotaTransfer('{{ $row['nik'] }}', '{{ addslashes($row['nama']) }}', '{{ addslashes($row['jabatan'] ?? '') }}')"
                                                title="Double-click untuk memilih"
                                                style="
                                                    display: grid;
                                                    grid-template-columns: 70px minmax(0, 1fr);
                                                    border-bottom: 1px solid #eeeeee;
                                                    cursor: pointer;
                                                    font-size: 10px;
                                                    background: {{ ($formNotaTransferData['originator_nik'] ?? '') === $row['nik'] ? '#e8f1ff' : '#ffffff' }};
                                                "
                                            >

                                                <div
                                                    style="
                                                        padding: 5px 6px;
                                                        border-right: 1px solid #eeeeee;
                                                        white-space: nowrap;
                                                    "
                                                >
                                                    {{ $row['nik'] }}
                                                </div>

                                                <div
                                                    style="
                                                        padding: 5px 6px;
                                                        overflow: hidden;
                                                        text-overflow: ellipsis;
                                                        white-space: nowrap;
                                                    "
                                                >
                                                    {{ $row['nama'] }}
                                                </div>

                                            </div>

                                        @empty

                                            <div
                                                style="
                                                    padding: 15px 8px;
                                                    text-align: center;
                                                    font-size: 10px;
                                                    color: #999;
                                                "
                                            >
                                                Tidak ada data Originator.
                                            </div>

                                        @endforelse

                                    </div>
                                </div>


                                {{-- SELECTED ORIGINATOR --}}
                                <input
                                    type="text"
                                    readonly
                                    value="{{ ($formNotaTransferData['originator_nik'] ?? '') !== ''
                                        ? $formNotaTransferData['originator_nik'] . ' - ' . ($formNotaTransferData['originator_nama'] ?? '')
                                        : '' }}"
                                    placeholder="NIK - Nama Originator"
                                    style="
                                        width: 100%;
                                        box-sizing: border-box;
                                        margin-top: 5px;
                                        border: 1px solid #c8c8c8;
                                        border-radius: 3px;
                                        padding: 5px 6px;
                                        font-size: 10px;
                                    "
                                >

                                <input
                                    type="text"
                                    wire:model="formNotaTransferData.originator_jabatan"
                                    placeholder="Jabatan"
                                    style="
                                        width: 100%;
                                        box-sizing: border-box;
                                        margin-top: 4px;
                                        border: 1px solid #c8c8c8;
                                        border-radius: 3px;
                                        padding: 5px 6px;
                                        font-size: 10px;
                                    "
                                >

                            </div>

                        </div>


                        {{-- =================================================
                            NAMA DAN ALAMAT PENERIMA
                        ================================================== --}}
                        <div style="margin-bottom: 9px;">

                            <label
                                style="
                                    display: block;
                                    margin-bottom: 4px;
                                    font-size: 11px;
                                    font-weight: 600;
                                    color: #333;
                                "
                            >
                                Nama dan Alamat Penerima :
                            </label>

                            <textarea
                                wire:model="formNotaTransferData.alamat_penerima"
                                rows="2"
                                style="
                                    width: 100%;
                                    box-sizing: border-box;
                                    resize: vertical;
                                    border: 1px solid #c8c8c8;
                                    border-radius: 3px;
                                    padding: 5px 6px;
                                    font-size: 11px;
                                "
                            ></textarea>

                        </div>


                        {{-- =================================================
                            NO REKENING + NAMA PENERIMA
                        ================================================== --}}
                        <div
                            style="
                                display: grid;
                                grid-template-columns: 1fr 1fr;
                                gap: 10px;
                                margin-bottom: 9px;
                            "
                        >

                            <div>

                                <label
                                    style="
                                        display: block;
                                        margin-bottom: 4px;
                                        font-size: 11px;
                                        font-weight: 600;
                                        color: #333;
                                    "
                                >
                                    No. Rekening :
                                </label>

                                <input
                                    type="text"
                                    wire:model="formNotaTransferData.no_rekening"
                                    style="
                                        width: 100%;
                                        box-sizing: border-box;
                                        border: 1px solid #c8c8c8;
                                        border-radius: 3px;
                                        padding: 5px 6px;
                                        font-size: 11px;
                                    "
                                >

                            </div>


                            <div>

                                <label
                                    style="
                                        display: block;
                                        margin-bottom: 4px;
                                        font-size: 11px;
                                        font-weight: 600;
                                        color: #333;
                                    "
                                >
                                    Nama Penerima :
                                </label>

                                <input
                                    type="text"
                                    wire:model="formNotaTransferData.nama_penerima"
                                    style="
                                        width: 100%;
                                        box-sizing: border-box;
                                        border: 1px solid #c8c8c8;
                                        border-radius: 3px;
                                        padding: 5px 6px;
                                        font-size: 11px;
                                    "
                                >

                            </div>

                        </div>


                        {{-- =================================================
                            BANK PENERIMA
                        ================================================== --}}
                        <div style="margin-bottom: 9px;">

                            <label
                                style="
                                    display: block;
                                    margin-bottom: 4px;
                                    font-size: 11px;
                                    font-weight: 600;
                                    color: #333;
                                "
                            >
                                Nama dan Alamat Bank Penerima / Beneficiary Bank :
                            </label>

                            <textarea
                                wire:model="formNotaTransferData.nama_alamat_bank"
                                rows="2"
                                style="
                                    width: 100%;
                                    box-sizing: border-box;
                                    resize: vertical;
                                    border: 1px solid #c8c8c8;
                                    border-radius: 3px;
                                    padding: 5px 6px;
                                    font-size: 11px;
                                "
                            ></textarea>

                        </div>

                    </div>
                </div>

            </div>
        </div>


        {{-- =========================================================
            FOOTER
        ========================================================== --}}
        <div
            style="
                flex-shrink: 0;
                display: flex;
                justify-content: flex-end;
                align-items: center;
                gap: 10px;
                padding: 10px 14px;
                border-top: 1px solid #cfcfcf;
                background: #f5f5f5;
            "
        >

            <x-filament::button
                color="gray"
                size="sm"
                wire:click="$set('showFormNotaTransferModal', false)"
            >
                Cancel
            </x-filament::button>

            <x-filament::button
                color="primary"
                size="sm"
                wire:click="konfirmasiFormNotaTransfer"
            >
                OK
            </x-filament::button>

        </div>

    </div>
</div>