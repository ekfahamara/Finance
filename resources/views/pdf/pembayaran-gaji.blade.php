<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $info['judul'] ?? 'BUKTI KAS/BANK PENGELUARAN' }} - {{ $info['nomor'] ?? '-' }}</title>
    <style>
        @page { margin: 10mm 12mm; }

        * { box-sizing: border-box; }

        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #000; }

        table { width: 100%; border-collapse: collapse; }

        .kop { margin-bottom: 2px; }
        .kop td { border: none; vertical-align: middle; }
        .kop .logo { width: 70px; }
        .kop .logo img { width: 58px; height: 58px; }
        .kop .judul { text-align: center; }
        .kop .judul h1 { font-size: 15px; margin: 0; text-transform: uppercase; letter-spacing: .4px; }
        .kop .judul .nomor { font-size: 9px; margin-top: 2px; }
        .kop .corporate { text-align: right; font-size: 10px; font-weight: bold; text-transform: uppercase; }

        .line { border-bottom: 2px solid #000; margin: 3px 0 5px; }

        .info td { border: 1px solid #000; padding: 2px 4px; vertical-align: top; }
        .info .label { font-weight: bold; }
        .info .value { padding-left: 8px; }

        .pay { margin-top: 4px; }
        .pay td { border: 1px solid #000; padding: 2px 4px; vertical-align: top; }
        .pay .label { width: 18%; }
        .pay .colon { width: 2%; text-align: center; }

        .support { margin-top: 4px; }
        .support > tbody > tr > td { border: 1px solid #000; padding: 3px 4px; vertical-align: top; }
        .support .sub { width: 100%; }
        .support .sub td { border: none; padding: 1px 0; }
        .support .dotted { border-bottom: 1px dotted #000; padding: 1px 3px; }

        .detail { margin-top: 3px; }
        .detail th, .detail td { border: 1px solid #000; padding: 3px 4px; }
        .detail th { background: #e5e5e5; text-align: center; font-size: 8px; }
        .detail td { font-size: 8px; }
        .detail .num { text-align: right; }
        .detail .ctr { text-align: center; }
        .detail tr.total td { font-weight: bold; background: #efefef; }

        .ttd { margin-top: 8mm; page-break-inside: avoid; }
        .ttd td { border: none; text-align: center; width: 25%; vertical-align: top; font-size: 8px; }
        .ttd .garis { border-top: 1px solid #000; margin-top: 14mm; padding-top: 3px; }

        .page-break { page-break-before: always; }
        .cont-head { margin-bottom: 4px; }
        .cont-head td { border: none; vertical-align: middle; }
        .cont-head .cont-title { font-size: 11px; font-weight: bold; text-transform: uppercase; }
        .cont-head .cont-nomor { text-align: right; font-size: 8px; }
    </style>
</head>
<body>
    @php
        $logoPath = str_replace('\\', '/', public_path('images/logo-perusahaan.png'));
    @endphp

    @foreach ($pages as $pageIndex => $pageRows)
        @php $lastPage = $loop->last; @endphp

        @if ($pageIndex > 0)
            <div class="page-break"></div>
        @endif

        @if ($pageIndex === 0)
            <table class="kop">
                <tr>
                    <td class="logo">
                        <img src="{{ $logoPath }}" alt="Logo PT DI">
                    </td>
                    <td class="judul">
                        <h1>{{ $info['judul'] ?? 'BUKTI KAS/BANK PENGELUARAN' }}</h1>
                        <div class="nomor">Nomor : {{ $info['nomor'] ?? '-' }}</div>
                    </td>
                    <td class="corporate" style="width: 15%;">Corporate</td>
                </tr>
            </table>

            <div class="line"></div>

            <table class="info">
                <tr>
                    <td style="width: 33%;" rowspan="2">
                        <div class="label">Nomor Transaksi :</div>
                        <div class="value">{{ $info['nomor_transaksi'] ?? '-' }}</div>
                    </td>
                    <td style="width: 33%;">
                        <div class="label">Tanggal Transaksi :</div>
                        <div class="value">{{ $info['tanggal_transaksi'] ?? '-' }}</div>
                    </td>
                    <td style="width: 34%;">
                        <div class="label">Kode Organisasi :</div>
                        <div class="value">{{ $info['kode_organisasi'] ?? '-' }}</div>
                    </td>
                </tr>
                <tr>
                    <td>
                        <div class="label">Tanggal Pembayaran :</div>
                        <div class="value">{{ $info['tanggal_pembayaran'] ?? '-' }}</div>
                    </td>
                    <td>
                        <div class="label">Kode PON :</div>
                        <div class="value">{{ $info['kode_pon'] ?? '-' }}</div>
                    </td>
                </tr>
            </table>

            <table class="pay">
                <tr>
                    <td class="label">Harap dibayarkan kepada</td>
                    <td class="colon">:</td>
                    <td>{{ $info['dibayarkan_kepada'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td class="label">Uang sejumlah</td>
                    <td class="colon">:</td>
                    <td>
                        <strong>IDR</strong>
                        <span style="float: right;">{{ number_format((float) ($info['uang_sejumlah'] ?? 0), 2, ',', '.') }}</span>
                    </td>
                </tr>
                <tr>
                    <td class="label">Terbilang</td>
                    <td class="colon">:</td>
                    <td><em># {{ $info['terbilang'] ?? '-' }} #</em></td>
                </tr>
                <tr>
                    <td class="label">Untuk Keperluan</td>
                    <td class="colon">:</td>
                    <td style="text-transform: uppercase; font-weight: bold;">{{ $info['untuk_keperluan'] ?? '-' }}</td>
                </tr>
            </table>

            <table class="support">
                <tr>
                    <td style="width: 50%;">
                        <div style="font-weight: bold;">Bukti Pendukung :</div>

                        @forelse (($info['bukti_pendukung'] ?? []) as $ref)
                            <div style="padding-left: 6px;">{{ $ref }}</div>
                        @empty
                            <div style="padding-left: 6px;">-</div>
                        @endforelse
                    </td>
                    <td style="width: 50%;">
                        <div style="font-weight: bold;">Cara Pembayaran : {{ $info['cara_pembayaran'] ?? '-' }}</div>

                        <table class="sub">
                            <tr>
                                <td style="width: 18%;">Cek/Giro No.</td>
                                <td class="dotted">{{ $info['cek_giro'] ?? '-' }}</td>
                                <td style="width: 18%;">dari Rek. No.</td>
                                <td class="dotted">{{ $info['rek_sumber'] ?? '-' }}</td>
                            </tr>
                            <tr>
                                <td></td>
                                <td></td>
                                <td>(IDR)</td>
                                <td style="text-align: right;">Tanggal : {{ $info['tanggal_pembayaran'] ?? '-' }}</td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>

            <div style="margin-top: 4px; font-weight: bold;">Rincian Pembayaran :</div>
        @else
            <table class="cont-head">
                <tr>
                    <td class="logo" style="width: 40px;">
                        <img src="{{ $logoPath }}" alt="Logo PT DI" style="width: 30px; height: 30px;">
                    </td>
                    <td class="cont-title">{{ $info['judul'] ?? 'BUKTI KAS/BANK PENGELUARAN' }} (lanjutan)</td>
                    <td class="cont-nomor">
                        {{ $info['nomor'] ?? '-' }} &mdash; Halaman {{ $pageIndex + 1 }} / {{ count($pages) }}
                    </td>
                </tr>
            </table>
        @endif

        <table class="detail">
            <thead>
                <tr>
                    <th style="width: 4%;">No.</th>
                    <th style="width: 8%;">Unit Org.</th>
                    <th style="width: 15%;">Nomor Ref./Item</th>
                    <th style="width: 9%;">COA</th>
                    <th style="width: 25%;">Uraian</th>
                    <th style="width: 13%;">Nilai Transaksi</th>
                    <th style="width: 6%;">Kurs</th>
                    <th style="width: 14%;">Jumlah</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pageRows as $row)
                    <tr>
                        <td class="ctr">{{ $row['no'] }}</td>
                        <td class="ctr">{{ $row['unit_org'] }}</td>
                        <td>{{ $row['nomor_ref'] }}</td>
                        <td class="ctr">{{ $row['coa'] }}</td>
                        <td>{{ $row['uraian'] }}</td>
                        <td class="num">{{ number_format((float) $row['nilai_transaksi'], 2, ',', '.') }}</td>
                        <td class="ctr">{{ $row['kurs'] }}</td>
                        <td class="num">{{ number_format((float) $row['jumlah'], 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="ctr" colspan="8">Tidak ada data rincian pembayaran.</td>
                    </tr>
                @endforelse

                @if ($lastPage)
                    <tr class="total">
                        <td class="ctr" colspan="5">TOTAL PEMBAYARAN GAJI</td>
                        <td class="num">{{ number_format((float) ($total['jumlah_dibayar'] ?? 0), 2, ',', '.') }}</td>
                        <td class="ctr">-</td>
                        <td class="num">{{ number_format((float) ($total['jumlah_dibayar'] ?? 0), 2, ',', '.') }}</td>
                    </tr>
                @endif
            </tbody>
        </table>

        @if ($lastPage)
            <table class="ttd">
                <tr>
                    <td>
                        Disiapkan Oleh
                        <div class="garis"><strong>{{ $info['printedBy'] ?? 'Staff Cash Out' }}</strong><br>Staf Perbendaharaan</div>
                    </td>
                    <td>
                        Penanggung Jawab
                        <div class="garis"><strong>{{ $info['pj_nama'] ?? '-' }}</strong><br>NIK: {{ $info['pj_kode'] ?? '-' }}</div>
                    </td>
                    <td>
                        Otorisator
                        <div class="garis"><strong>{{ $info['otorisator'] ?? '-' }}</strong><br>{{ $info['otorisator_jabatan'] ?? '' }}</div>
                    </td>
                    <td>
                        Originator
                        <div class="garis"><strong>{{ $info['originator'] ?? '-' }}</strong><br>&nbsp;</div>
                    </td>
                </tr>
            </table>
        @endif
    @endforeach
</body>
</html>
