@php
    $logoSrc = $logoSrc ?? asset('images/logo-perusahaan.png');
    $jenisTransfer = strtoupper(trim((string) ($info['jenis_transfer'] ?? '')));
    $biayaBank = strtoupper(trim((string) ($info['biaya_bank'] ?? 'BENEFICIARY')));
    $valuta = $info['valuta'] ?? 'IDR';
    $jumlahTransfer = (float) ($total['jumlah_dibayar'] ?? 0);
    $namaPenerima = trim((string) ($info['nama_penerima'] ?? ''));
    $alamatPenerima = trim((string) ($info['alamat_penerima'] ?? ''));
    $teksPenerima = $namaPenerima.($namaPenerima !== '' && $alamatPenerima !== '' ? "\n" : '').$alamatPenerima;
@endphp

<style>
    .nt-form {
        position: relative;
        width: 100%;
        max-width: 186mm;
        min-height: 270mm;
        margin: 0 auto;
        color: #000;
        font-family: "DejaVu Sans", Arial, sans-serif;
        font-size: 8.5pt;
        line-height: 1.35;
    }

    .nt-form table {
        width: 100%;
        border-collapse: collapse;
    }

    .nt-form td,
    .nt-form th {
        vertical-align: top;
    }

    .nt-form .nt-header {
        height: 15mm;
    }

    .nt-form .nt-header td {
        border: 0;
        vertical-align: middle;
    }

    .nt-form .nt-section {
        margin-bottom: 2mm;
    }

    .nt-form .nt-bank-section {
        height: 30mm;
    }

    .nt-form .nt-transfer-section {
        height: 20mm;
    }

    .nt-form .nt-box {
        border: 1px solid #000;
        padding: 2mm 2.5mm;
    }

    .nt-form .nt-combined {
        height: 85mm;
        margin-bottom: 2mm;
        border: 1px solid #000;
    }

    .nt-form .nt-combined tr {
        height: 12mm;
    }

    .nt-form .nt-combined tr.nt-row-penerima {
        height: 18mm;
    }

    .nt-form .nt-combined tr.nt-row-amount {
        height: 16mm;
    }

    .nt-form .nt-combined td {
        border: 0;
        padding: 2mm 2.5mm;
    }

    .nt-form .nt-combined-label {
        width: 30%;
        font-weight: bold;
    }

    .nt-form .nt-combined-value {
        width: 70%;
    }

    .nt-form .nt-notes-section {
        height: 60mm;
    }

    .nt-form .nt-signature-section {
        height: 50mm;
    }

    .nt-form .nt-inner td,
    .nt-form .nt-pon td {
        border: 0;
        padding: 1px 2px;
    }

    .nt-form .nt-title {
        text-align: center;
        font-size: 13pt;
        font-weight: bold;
    }

    .nt-form .nt-subtitle {
        text-align: center;
        font-size: 8.5pt;
    }

    .nt-form .nt-label {
        font-weight: bold;
    }

    .nt-form .nt-small {
        font-size: 7.5pt;
    }

    .nt-form .nt-center {
        text-align: center;
    }

    .nt-form .nt-right {
        text-align: right;
    }

    .nt-form .nt-check {
        display: inline-block;
        width: 3mm;
        height: 3mm;
        margin-right: 1mm;
        border: 1px solid #000;
        font-size: 8pt;
        line-height: 2.5mm;
        text-align: center;
        vertical-align: middle;
    }

    .nt-form .nt-signature {
        height: 24mm;
    }

    .nt-form .nt-footer {
        position: absolute;
        right: 0;
        bottom: 0;
        left: 0;
        margin: 0;
        padding: 0;
        font-size: 7pt;
    }

    .nt-form .nt-footer td {
        border: 0;
        padding: 1px 3px;
    }
</style>

<div class="nt-form">
    <table class="nt-header">
        <tr>
            <td style="width: 18%;">
                @if ($logoSrc)
                    <img src="{{ $logoSrc }}" alt="Logo PT DI" style="height: 14mm; max-width: 30mm; object-fit: contain;">
                @endif
            </td>
            <td style="width: 64%;">
                <div class="nt-title">Nota Transfer / Transfer Note</div>
                <div class="nt-subtitle">
                    1. Nomor / Number :
                    <strong>{{ $info['no_nota'] ?? '-' }}</strong>
                </div>
            </td>
            <td style="width: 18%;" class="nt-right">
                <strong>CORPORATE</strong>
            </td>
        </tr>
    </table>

    <table class="nt-section nt-bank-section">
        <tr>
            <td class="nt-box" style="width: 50%;">
                <div class="nt-label">2. Kepada / To :</div>

                <table class="nt-inner" style="margin-top: 2mm;">
                    <tr>
                        <td style="width: 25%;">Bank</td>
                        <td style="width: 4%;">:</td>
                        <td>{{ $info['bank_tujuan'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Cabang / Branch</td>
                        <td>:</td>
                        <td>{{ $info['cabang_tujuan'] ?? '' }}</td>
                    </tr>
                </table>
            </td>

            <td class="nt-box" style="width: 50%;">
                <div class="nt-label">
                    3. Kode Organisasi / Org. Code :
                    {{ $info['kode_organisasi'] ?? '-' }}
                </div>

                <div class="nt-label" style="margin-top: 2mm;">4. Kode PON / PON Code :</div>

                <table class="nt-pon" style="margin-top: 1mm;">
                    <tr>
                        <td style="width: 43%;"></td>
                        <td class="nt-center" style="width: 19%;">Pgm.</td>
                        <td class="nt-center" style="width: 19%;">Sub.</td>
                        <td class="nt-center" style="width: 19%;">Versi</td>
                    </tr>
                    <tr>
                        <td></td>
                        <td class="nt-center">{{ $info['pon_pgm'] ?? '-' }}</td>
                        <td class="nt-center">{{ $info['pon_pgm_sub'] ?? '-' }}</td>
                        <td class="nt-center">{{ $info['pon_pgm_versi'] ?? '-' }}</td>
                    </tr>
                </table>

                <div style="margin-top: 2mm;">
                    <span class="nt-label">5. Lampiran / Attachment :</span>
                    {{ $info['lampiran'] ?? '' }}
                </div>
            </td>
        </tr>
    </table>

    <table class="nt-section nt-transfer-section">
        <tr>
            <td class="nt-box" style="width: 50%;">
                <div class="nt-label">6. Dengan ini diharapkan supaya Saudara melaksanakan :</div>
                <div class="nt-small">Herewith would you please execute</div>
            </td>

            <td class="nt-box" style="width: 50%;">
                <div class="nt-small" style="margin-bottom: 1mm;">
                    Baris kedua check sesuai pilihan / Please tick where applicable (v)
                </div>

                <div style="margin-bottom: 1mm;">
                    <span class="nt-check">{{ $jenisTransfer === 'TRA' ? '✓' : '' }}</span>
                    (TRA) Transfer dengan kawat / Cable Transfer
                </div>

                <div>
                    <span class="nt-check">{{ $jenisTransfer === 'TRB' ? '✓' : '' }}</span>
                    (TRB) Transfer dengan surat / Mail Transfer
                </div>
            </td>
        </tr>
    </table>

    <table class="nt-combined">
        <tr class="nt-row-penerima">
            <td class="nt-combined-label">
                <div>7. Nama dan Alamat Penerima /</div>
                <div class="nt-small">Name and Beneficiary Address</div>
            </td>
            <td class="nt-combined-value" style="white-space: pre-line;">{{ $teksPenerima }}</td>
        </tr>
        <tr>
            <td class="nt-combined-label">
                <div>8. Nama dan Alamat Bank /</div>
                <div class="nt-small">Name and Bank Address</div>
            </td>
            <td class="nt-combined-value">{{ $info['bank_penerima'] ?? '' }}</td>
        </tr>
        <tr>
            <td class="nt-combined-label">9. No. Rekening / Account No. :</td>
            <td class="nt-combined-value">{{ $info['no_rekening'] ?? '' }}</td>
        </tr>
        <tr>
            <td class="nt-combined-label">
                <div>10. Berita untuk Penerima /</div>
                <div class="nt-small">Message for Beneficiary</div>
            </td>
            <td class="nt-combined-value">{{ $info['berita'] ?? '' }}</td>
        </tr>
        <tr class="nt-row-amount">
            <td class="nt-combined-label">11. Jumlah / Amount</td>
            <td class="nt-combined-value">
                <div>
                    <span class="nt-label">Valuta / Currency :</span> {{ $valuta }}
                    &nbsp;&nbsp;
                    <span class="nt-label">Nilai / Value :</span>
                    {{ number_format($jumlahTransfer, 0, ',', '.') }}
                </div>
                <div style="margin-top: 1mm;">
                    <span class="nt-label">Terbilang / Say :</span>
                    # {{ $info['jumlah_terbilang'] ?? '-' }} #
                </div>
            </td>
        </tr>
        <tr>
            <td class="nt-combined-label">
                <div>12. Nilai transferan dan biaya harus dibebankan ke rekening No. /</div>
                <div class="nt-small">The amount of transfer and charges must be debited to our A/C No. :</div>
            </td>
            <td class="nt-combined-value">{{ $info['rek_debit'] ?? '' }}</td>
        </tr>
    </table>

    <table class="nt-section nt-notes-section">
        <tr>
            <td class="nt-box">
                <div class="nt-label">13. Catatan / Notes :</div>
                <div style="margin-top: 1mm;">
                    • Biaya bank koresponden akan terhitung atas beban /
                    <span class="nt-small">Correspondent bank charges to be born by :</span>
                </div>

                <table class="nt-inner" style="margin-top: 1mm;">
                    <tr>
                        <td style="width: 33%;">
                            <span class="nt-check">{{ $biayaBank === 'BENEFICIARY' ? '✓' : '' }}</span>
                            Penerima / Beneficiary
                        </td>
                        <td style="width: 33%;">
                            <span class="nt-check">{{ $biayaBank === 'NONE' ? '✓' : '' }}</span>
                            Tanpa Biaya
                        </td>
                        <td style="width: 33%;">
                            <span class="nt-check">{{ $biayaBank === 'REMITTER' ? '✓' : '' }}</span>
                            Pengirim / Remitter
                        </td>
                    </tr>
                </table>

                <div class="nt-small" style="margin-top: 1mm;">
                    Bank Koresponden : {{ $info['bank_koresponden'] ?? '' }}
                </div>

                <div class="nt-label" style="margin-top: 4mm;">14. Perincian / Details :</div>
                <div>• Bukti Gaji</div>

                <div style="margin-top: 1mm;">
                    <span class="nt-label">Valuta / Currency :</span> {{ $valuta }}
                    &nbsp;&nbsp;
                    <span class="nt-label">Nilai / Value :</span>
                    {{ number_format($jumlahTransfer, 0, ',', '.') }}
                </div>
                <div>
                    <span class="nt-label">Terbilang / Say :</span>
                    # {{ $info['jumlah_terbilang'] ?? '-' }} #
                </div>
            </td>
        </tr>
    </table>

    <table class="nt-section nt-signature-section">
        <tr>
            <td class="nt-box" style="width: 50%;">
                <div class="nt-label">15. Tempat & Tanggal / Place & Date :</div>
                <div style="margin-top: 1mm;">
                    BANDUNG, {{ $info['tgl_bukti'] ?? '-' }}
                </div>
                <div style="margin-top: 4mm;">
                    <strong>PT. DIRGANTARA INDONESIA (PERSERO)</strong>
                    <div class="nt-small">Direktorat Keuangan, Manajemen Risiko & SDM</div>
                </div>
            </td>

            <td class="nt-box" style="width: 50%;">
                <div class="nt-label">
                    16. Cap dan Tanda tangan Pejabat /
                    <span class="nt-small">Signature and Stamp of Authorized Signature</span>
                </div>
                <div class="nt-signature"></div>
                <div class="nt-center nt-label">{{ $info['pj_nama'] ?? '-' }}</div>
                <div class="nt-center nt-small">{{ $info['pj_kode'] ?? '' }}</div>
            </td>
        </tr>
    </table>

    <table class="nt-footer">
        <tr>
            <td>Lembar ke - 1 untuk Bank</td>
            <td>Lembar ke - 2 untuk Financial Accounting</td>
            <td>Lembar ke - 3 untuk File</td>
            <td class="nt-right">FORM {{ $info['kode_form'] ?? 'KU_TRF02' }}</td>
        </tr>
    </table>
</div>
