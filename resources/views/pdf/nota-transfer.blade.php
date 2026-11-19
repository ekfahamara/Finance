<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Transfer</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 9px;
            color: #000;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td, th {
            border: 1px solid #000;
            padding: 5px;
            vertical-align: top;
        }

        .no-border td {
            border: none;
        }

        .center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }

        .title {
            font-size: 15px;
            font-weight: bold;
            text-align: center;
        }

        .section {
            margin-top: 8px;
        }

        .signature {
            height: 90px;
            text-align: center;
        }

        .signature-line {
            margin-top: 50px;
            border-top: 1px solid #000;
            padding-top: 4px;
        }

        .info-table td {
            padding: 8px 10px;
            vertical-align: top;
            line-height: 1.6;
        }

        .info-table .no-border td {
            border: none;
            padding: 3px 0;
        }

        .transfer-section td {
            height: 75px;
            vertical-align: middle;
        }
    </style>
</head>

<body>

    {{-- HEADER --}}
    <table class="no-border">
        <tr>
            <td width="25%" style="vertical-align: middle;">
                <strong>DIRGANTARA INDONESIA</strong>
            </td>

            <td width="50%" class="center">
                <div style="font-size: 15px; font-weight: bold;">
                    Nota Transfer / Transfer Note
                </div>

                <div style="font-size: 9px; margin-top: 3px;">
                    1. Nomor / Number :
                    <strong>{{ $info['no_nota'] ?? '-' }}</strong>
                </div>
            </td>

            <td width="25%" class="center" style="vertical-align: middle;">
                <strong>CORPORATE</strong>
            </td>
        </tr>
    </table>

    
{{-- INFORMASI BANK DAN ORGANISASI --}}
<div class="section">
    <table>
        <tr>
            {{-- BAGIAN KIRI --}}
            <td width="50%" style="padding: 10px;">
                <strong>2. Kepada / To :</strong>

                <table class="no-border" style="margin-top: 12px;">
                    <tr>
                        <td width="25%">Bank</td>
                        <td width="5%">:</td>
                        <td>{{ $info['bank_tujuan'] ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td>Cabang / Branch</td>
                        <td>:</td>
                        <td>{{ $info['cabang_tujuan'] ?? '-' }}</td>
                    </tr>
                </table>
            </td>

            {{-- BAGIAN KANAN --}}
            <td width="50%" style="padding: 8px 10px;">
                <strong>3. Kode Organisasi / Org. Code :</strong>
                {{ $info['kode_organisasi'] ?? '-' }}

                <br>
                
            <table class="no-border" style="width: 100%; border-collapse: collapse; margin: 0;">
                <tr>
                    <td width="43%" rowspan="2"
                        style="padding: 2px 0; vertical-align: middle;">
                        <strong>4. Kode PON / PON Code :</strong>
                    </td>
                    <td width="19%" class="center" style="padding: 2px 0;">Pgm.</td>
                    <td width="19%" class="center" style="padding: 2px 0;">Sub.</td>
                    <td width="19%" class="center" style="padding: 2px 0;">Versi</td>
                </tr>
                <tr>
                    <td class="center" style="padding: 2px 0;">15</td>
                    <td class="center" style="padding: 2px 0;">LEA</td>
                    <td class="center" style="padding: 2px 0;">15C</td>
                </tr>
            </table>
                <strong>5. Lampiran / Attachment :</strong>
                {{ $info['lampiran'] ?? '-' }}
            </td>
        </tr>
    </table>
</div>

    {{-- JENIS TRANSFER --}}
    <div class="section">
        <table>
            <tr>
                <td width="50%" style="padding: 12px;">
                    <strong>
                        6. Dengan ini diharapkan supaya Saudara melaksanakan :
                    </strong>
                    <br>
                    <small>
                        Herewith would you please execute
                    </small>
                </td>

                <td width="50%" style="padding: 12px;">
                    <div style="margin-bottom: 10px;">
                        <span style="display: inline-block; width: 20px;">
                            {{ ($info['jenis_transfer'] ?? '') === 'TRA' ? '☑' : '☐' }}
                        </span>
                        (TRA) Transfer dengan kawat / Cable Transfer
                    </div>

                    <div>
                        <span style="display: inline-block; width: 20px;">
                            {{ ($info['jenis_transfer'] ?? '') === 'TRB' ? '☑' : '☐' }}
                        </span>
                        (TRB) Transfer dengan surat / Mail Transfer
                    </div>
                </td>
            </tr>
        </table>
    </div>

    {{-- DATA PENERIMA --}}
    <div class="section">
        <table>
            <tr>
                <td width="30%">7. Nama Penerima</td>
                <td>{{ $info['nama_penerima'] ?? '-' }}</td>
            </tr>

            <tr>
                <td>Alamat Penerima</td>
                <td>{{ $info['alamat_penerima'] ?? '-' }}</td>
            </tr>

            <tr>
                <td>8. Nama dan Alamat Bank</td>
                <td>{{ $info['bank_penerima'] ?? '-' }}</td>
            </tr>

            <tr>
                <td>9. Nomor Rekening</td>
                <td>{{ $info['no_rekening'] ?? '-' }}</td>
            </tr>

            <tr>
                <td>10. Berita untuk Penerima</td>
                <td>{{ $info['berita'] ?? '-' }}</td>
            </tr>
        </table>
    </div>

    {{-- NOMINAL --}}
    <div class="section">
        <table>
            <tr>
                <td width="30%">11. Mata Uang</td>
                <td>IDR</td>
            </tr>

            <tr>
                <td>Jumlah Transfer</td>
                <td class="bold">
                    Rp {{ number_format($total['jumlah_dibayar'] ?? 0, 0, ',', '.') }}
                </td>
            </tr>

            <tr>
                <td>Terbilang</td>
                <td>{{ $info['jumlah_terbilang'] ?? '-' }}</td>
            </tr>
        </table>
    </div>

    {{-- BIAYA BANK --}}
    <div class="section">
        <table>
            <tr>
                <td>
                    <strong>12. Biaya Bank</strong><br><br>

                    {{ $info['biaya_bank'] ?? '-' }}
                    <br><br>

                    Bank Koresponden:
                    {{ $info['bank_koresponden'] ?? '-' }}
                </td>
            </tr>
        </table>
    </div>

    {{-- RINCIAN --}}
    <div class="section">
        <table>
            <tr>
                <th width="7%">No</th>
                <th>Unit Organisasi</th>
                <th>Nama Unit</th>
                <th width="20%">Jumlah Dibayar</th>
            </tr>

            @foreach ($rows as $row)
                <tr>
                    <td class="center">{{ $row['no'] }}</td>
                    <td>{{ $row['unit_org'] }}</td>
                    <td>{{ $row['nama_unit'] }}</td>
                    <td class="center">
                        {{ number_format($row['jumlah_dibayar'], 0, ',', '.') }}
                    </td>
                </tr>
            @endforeach

            <tr>
                <td colspan="3" class="bold">TOTAL</td>
                <td class="bold">
                    {{ number_format($total['jumlah_dibayar'] ?? 0, 0, ',', '.') }}
                </td>
            </tr>
        </table>
    </div>

    {{-- TANDA TANGAN --}}
    <div class="section">
        <p class="center">
            {{ $info['tempat'] ?? 'Bandung' }},
            {{ $info['tgl_bukti'] ?? '-' }}
        </p>

        <table class="no-border">
            <tr>
                <td class="signature">
                    Operator
                    <div class="signature-line">
                        {{ $info['operator_nama'] ?? '-' }}
                    </div>
                </td>

                <td class="signature">
                    Originator
                    <div class="signature-line">
                        {{ $info['originator_nama'] ?? '-' }}
                    </div>
                </td>

                <td class="signature">
                    Pejabat Berwenang
                    <div class="signature-line">
                        {{ $info['pj_nama'] ?? '-' }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

</body>
</html>