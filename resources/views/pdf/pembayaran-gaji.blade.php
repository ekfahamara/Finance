{{-- <!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $info['judul'] ?? 'BUKTI KAS/BANK PENGELUARAN' }} - {{ $info['nomor'] ?? '-' }}</title>
    <style>
        @page { margin: 10mm 12mm; }

        * { box-sizing: border-box; }

        body { margin: 0; padding-bottom: 45mm; font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #000; line-height: 1.333; }

        table { width: 100%; border-collapse: collapse; }

        .kop { margin-bottom: 12px; }
        .kop td { border: none; padding: 0; vertical-align: middle; }
        .kop .logo { width: 64px; }
        .kop .logo img { width: 64px; height: 64px; display: inline-block; vertical-align: middle; }
        .kop .judul { text-align: center; }
        .kop .judul h1 { font-size: 18px; line-height: 28px; margin: 0; font-weight: bold; text-transform: uppercase; letter-spacing: .4px; }
        .kop .nomor { text-align: center; font-size: 12px; line-height: 16px; margin-top: 0; }
        .kop .corporate { text-align: right; font-size: 12px; line-height: 12px; font-weight: bold; text-transform: uppercase; margin-top: 0; }

        .info td { border: 1px solid #000; padding: 4px 8px; vertical-align: top; font-size: 12px; line-height: 16px; }
        .info .label { font-weight: 600; }
        .info .value { padding-left: 8px; }
        .info tr:first-child td { border-top: none; }
        .info tr:last-child td { border-bottom: none; }
        .info td[rowspan] { border-bottom: none; }

        .pay { margin-top: 0; }
        .pay td { border: 1px solid #000; padding: 4px 8px; vertical-align: top; font-size: 12px; line-height: 16px; }
        .pay .label { width: 20%; }
        .pay .colon { width: 2%; text-align: center; }
        .pay tr:first-child td { border-top: none; }
        .pay tr:last-child td { border-bottom: none; }

        .support { margin-top: 0; }
        .support td { border: 1px solid #000; border-top: none; border-bottom: none; padding: 4px 8px; vertical-align: top; font-size: 12px; line-height: 16px; }
        .support .label { font-weight: 600; }
        .support .no-border-right { border-right: none; }
        .support .no-border-left { border-left: none; }

        .rincian-title { padding: 4px 8px; font-size: 12px; line-height: 16px; font-weight: 600; }

        .detail { margin-top: 0; }
        .detail th, .detail td { border: 1px solid #000; font-size: 12px; line-height: 16px; }
        .detail th {
            padding: 4px;
            background: #f3f4f6;
            text-align: center;
            font-weight: bold;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .detail td { padding: 4px 8px; }
        .detail .num { text-align: right; white-space: nowrap; }
        .detail .ctr { text-align: center; }
        .detail .num, .detail .ctr { padding-left: 4px; padding-right: 4px; }

        .ttd {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: #fff;
            page-break-inside: avoid;
        }
        .ttd .tanggal { text-align: center; padding-bottom: 4px; font-size: 12px; line-height: 16px; font-weight: 600; }
        .ttd table { width: 100%; border-collapse: collapse; }
        .ttd td { border: none; text-align: center; vertical-align: top; font-size: 12px; line-height: 16px; padding: 0; }
        .ttd .penerima { width: 28%; text-align: left; }
        .ttd .jabatan { width: 36%; }
        .ttd .kasir { width: 36%; }
        .ttd .header { font-weight: 600; }
        .ttd .spasi-nama { height: 64px; }
        .ttd .nama { font-weight: bold; }
        .ttd .nama-garis { display: inline-block; width: 75%; border-bottom: 1px solid #000; padding-bottom: 4px; }
    </style>
</head>
<body>
    @php
        $logoPath = str_replace('\\', '/', public_path('images/logo-perusahaan.png'));
        $buktiPendukung = array_values($info['bukti_pendukung'] ?? []);
        $jumlahBarisPendukung = max(3, count($buktiPendukung));
        $cekGiroLine = 'Cek/Giro No. '.($info['cek_giro'] ?? '-').' dari Rek. No. '.($info['rek_sumber'] ?? '-').' (IDR)';
        $jabatanOtorisator = filled($info['otorisator_jabatan'] ?? null) && $info['otorisator_jabatan'] !== '-'
            ? $info['otorisator_jabatan']
            : 'JABATAN OTORISATOR';
    @endphp

    <table class="kop">
        <tr>
            <td class="logo" rowspan="2">
                <img src="{{ $logoPath }}" alt="Logo PT DI">
            </td>
            <td class="judul">
                <h1>{{ $info['judul'] ?? 'BUKTI KAS/BANK PENGELUARAN' }}</h1>
            </td>
        </tr>
        <tr>
            <td>
                <div class="nomor">Nomor : {{ $info['nomor'] ?? '-' }}</div>
                <div class="corporate">Corporate</div>
            </td>
        </tr>
    </table>


    <table class="info">
        <tr>
            <td style="width: 28%;" rowspan="2">
                <div class="label">Nomor Transaksi :</div>
                <div class="value">{{ $info['nomor_transaksi'] ?? '-' }}</div>
            </td>
            <td style="width: 26%;">
                <div class="label">Tanggal Transaksi :</div>
                <div class="value">{{ $info['tanggal_transaksi'] ?? '-' }}</div>
            </td>
            <td style="width: 46%;">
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
                {{ number_format((float) ($info['uang_sejumlah'] ?? 0), 2, ',', '.') }}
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
            <td class="label" style="width: 19%;">Bukti Pendukung :</td>
            <td class="label no-border-right" style="width: 67%;">Cara Pembayaran : {{ $info['cara_pembayaran'] ?? '-' }}</td>
            <td class="label no-border-left" style="width: 14%;">Tanggal :</td>
        </tr>
        @for ($i = 0; $i < $jumlahBarisPendukung; $i++)
            <tr>
                <td>{{ $buktiPendukung[$i] ?? '-' }}</td>
                <td class="no-border-right">{{ $i === 0 ? $cekGiroLine : '-' }}</td>
                <td class="no-border-left">{{ $i === 0 ? ($info['tanggal_pembayaran'] ?? '-') : '-' }}</td>
            </tr>
        @endfor
    </table>

    <div class="rincian-title">Rincian Pembayaran :</div>

    <table class="detail">
        <thead>
            <tr>
                <th style="width: 4%;">No.</th>
                <th style="width: 19%;">Unit Org. / Nomor Ref./Item</th>
                <th style="width: 9%;">COA</th>
                <th style="width: 22%;">Uraian</th>
                <th style="width: 22%;">Nilai Transaksi</th>
                <th style="width: 6%;">Kurs</th>
                <th style="width: 18%;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="ctr">{{ $row['no'] }}</td>
                    <td>{{ $row['unit_org'] }}</td>
                    <td class="ctr">{{ $row['coa'] }}</td>
                    <td>{{ $row['uraian'] }}</td>
                    <td class="num">{{ $row['kurs'] }} {{ number_format((float) $row['nilai_transaksi'], 2, ',', '.') }}</td>
                    <td class="ctr"></td>
                    <td class="num">{{ number_format((float) $row['jumlah'], 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td class="ctr" colspan="7">Tidak ada data rincian pembayaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="ttd">
        <table>
            <tr>
                <td></td>
                <td></td>
                <td class="kasir tanggal">Bandung, {{ $info['tanggal_cetak'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="penerima header">PENERIMA</td>
                <td class="jabatan header">({{ $jabatanOtorisator }})</td>
                <td class="kasir header">KASIR</td>
            </tr>
            <tr>
                <td colspan="3" class="spasi-nama"></td>
            </tr>
            <tr>
                <td></td>
                <td class="nama"><span class="nama-garis">{{ $info['otorisator_nama'] ?? '-' }}</span></td>
                <td class="nama"><span class="nama-garis">{{ $info['originator_nama'] ?? '-' }}</span></td>
            </tr>
        </table>
    </div>
</body>
</html> --}}

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $info['judul'] ?? 'BUKTI KAS/BANK PENGELUARAN' }} - {{ $info['nomor'] ?? '-' }}</title>
    <style>
        @page { margin: 10mm 12mm; }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding-bottom: 0;
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #000;
            line-height: 1.333;
        }

        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        td, th { word-wrap: break-word; }

        /* Hanya pakai bold (DejaVu Sans tidak punya weight 600 -> jatuh ke font serif) */
        .bold { font-weight: bold; }

        /* ================= KOP ================= */
        .kop { margin-bottom: 16px; border-bottom: 1px solid #000; }
        .kop td { border: none; padding: 0; vertical-align: middle; }
        .kop .logo { text-align: left; }
        .kop .logo img { display: block; width: 56px; height: auto; }
        .kop .judul { text-align: center; }
        .kop .judul h1 {
            font-size: 18px; line-height: 28px; margin: 0;
            font-weight: bold; text-transform: uppercase; letter-spacing: .4px;
        }
        .kop .nomor { text-align: center; font-size: 12px; line-height: 16px; font-weight: bold; }
        .kop .corporate {
            text-align: right; vertical-align: bottom; font-size: 12px; line-height: 16px;
            font-weight: bold; text-transform: uppercase;
        }

        /* ================= KOTAK UTAMA =================
           Satu garis luar utuh; antar blok dipisah border-bottom baris terakhir. */
        .box { border: 1px solid #000; }

        .box td {
            padding: 4px 8px;
            vertical-align: top;
            font-size: 12px;
            line-height: 16px;
            border-right: 1px solid #000;
            border-bottom: 1px solid #000;
        }
        .box td.last { border-right: none; }

        .label { font-weight: bold; }
        .value { padding-left: 8px; }

        /* Info transaksi */
        .info td { padding: 4px 8px; }

        /* Pembayaran */
        .pay .lbl { width: 24%; white-space: nowrap; border-right-color: #fff; }
        .pay .colon {
            width: 2%; text-align: center; padding-left: 0; padding-right: 0;
            border-left-color: #fff; border-right-color: #fff;
        }
        .pay td.last { border-left-color: #fff; }
        .box .pay .amount td { border: none; padding: 0; line-height: 16px; }
        .box .pay .amount td.num { text-align: right; white-space: nowrap; font-weight: bold; }

        /* Bukti pendukung: blok terakhir di kotak -> tanpa garis bawah (sudah ada garis kotak) */
        .support td { border-bottom: none; padding: 4px 8px; }
        .support td.sep { border-right: 1px solid #000; }
        .support td.nb  { border-right: none; }

        /* ================= RINCIAN ================= */
        .rincian-title {
            margin-top: 8px;
            padding: 4px 0;
            font-size: 12px;
            line-height: 16px;
            font-weight: bold;
        }

        .detail th, .detail td {
            border: 1px solid #000;
            font-size: 12px;
            line-height: 16px;
        }
        .detail th {
            padding: 3px 4px;
            background: #f3f4f6;
            text-align: center;
            vertical-align: middle;
            font-weight: bold;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .detail td { padding: 3px 6px; vertical-align: middle; }
        .detail tr { page-break-inside: avoid; }
        .detail thead { display: table-header-group; }
        .detail .num { text-align: right; white-space: nowrap; }
        .detail .ctr { text-align: center; }

        /* ================= TANDA TANGAN ================= */
        .ttd {
            margin-top: 8mm;
            background: #fff;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .ttd table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .ttd td {
            border: none; text-align: center; vertical-align: top;
            font-size: 12px; line-height: 16px; padding: 0;
        }
        .ttd .penerima { width: 30%; }
        .ttd .jabatan  { width: 38%; }
        .ttd .kasir    { width: 32%; }
        .ttd .tanggal  { font-weight: bold; padding-bottom: 4px; }
        .ttd .header   { font-weight: bold; }
        .ttd .spasi-nama { height: 64px; }
        .ttd .nama { font-weight: bold; }
        .ttd td.penerima-garis { border-bottom: 2px solid #000; padding-bottom: 4px; }
    </style>
</head>
<body>
    @php
        $logoPath = str_replace('\\', '/', public_path('images/logo-perusahaan-pdf.png'));
        $buktiPendukung = array_values($info['bukti_pendukung'] ?? []);
        $jumlahBarisPendukung = max(3, count($buktiPendukung));
        $cekGiroLine = 'Cek/Giro No. '.($info['cek_giro'] ?? '-').' dari Rek. No. '.($info['rek_sumber'] ?? '-').' (IDR)';
        $jabatanOtorisator = filled($info['otorisator_jabatan'] ?? null) && $info['otorisator_jabatan'] !== '-'
            ? $info['otorisator_jabatan']
            : 'JABATAN OTORISATOR';
    @endphp

    {{-- ===== KOP ===== --}}
    <table class="kop">
        <tr>
            <td class="logo" rowspan="2" style="width: 20%;">
                <img src="{{ $logoPath }}" alt="Logo PT DI">
            </td>
            <td class="judul" style="width: 60%;">
                <h1>{{ $info['judul'] ?? 'BUKTI KAS/BANK PENGELUARAN' }}</h1>
            </td>
            <td style="width: 20%;"></td>
        </tr>
        <tr>
            <td class="nomor">Nomor : {{ $info['nomor'] ?? '-' }}</td>
            <td class="corporate">Corporate</td>
        </tr>
    </table>

    {{-- ===== KOTAK UTAMA: info + pembayaran + bukti pendukung ===== --}}
    <div class="box">
        <table class="info">
            <tr>
                <td style="width: 33.33%;" rowspan="2">
                    <div class="label">Nomor Transaksi :</div>
                    <div class="value">{{ $info['nomor_transaksi'] ?? '-' }}</div>
                </td>
                <td style="width: 33.33%;">
                    <div class="label">Tanggal Transaksi :</div>
                    <div class="value">{{ $info['tanggal_transaksi'] ?? '-' }}</div>
                </td>
                <td class="last" style="width: 33.34%;">
                    <div class="label">Kode Organisasi :</div>
                    <div class="value">{{ $info['kode_organisasi'] ?? '-' }}</div>
                </td>
            </tr>
            <tr>
                <td>
                    <div class="label">Tanggal Pembayaran :</div>
                    <div class="value">{{ $info['tanggal_pembayaran'] ?? '-' }}</div>
                </td>
                <td class="last">
                    <div class="label">Kode PON :</div>
                    <div class="value">{{ $info['kode_pon'] ?? '-' }}</div>
                </td>
            </tr>
        </table>

        <table class="pay">
            <tr>
                <td class="lbl">Harap dibayarkan&nbsp;kepada</td>
                <td class="colon">:</td>
                <td class="last">{{ $info['dibayarkan_kepada'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="lbl">Uang sejumlah</td>
                <td class="colon">:</td>
                <td class="last">
                    <table class="amount">
                        <tr>
                            <td style="width: 10%;"><strong>IDR</strong></td>
                            <td class="num" style="width: 90%;">{{ number_format((float) ($info['uang_sejumlah'] ?? 0), 2, ',', '.') }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
            <tr>
                <td class="lbl">Terbilang</td>
                <td class="colon">:</td>
                <td class="last"><em># {{ $info['terbilang'] ?? '-' }} #</em></td>
            </tr>
            <tr>
                <td class="lbl">Untuk Keperluan</td>
                <td class="colon">:</td>
                <td class="last" style="text-transform: uppercase; font-weight: bold;">{{ $info['untuk_keperluan'] ?? '-' }}</td>
            </tr>
        </table>

        <table class="support">
            <tr>
                <td class="label sep" style="width: 25%;">Bukti Pendukung :</td>
                <td class="label nb" style="width: 55%;">Cara Pembayaran : {{ $info['cara_pembayaran'] ?? '-' }}</td>
                <td class="label nb last" style="width: 20%;">Tanggal :</td>
            </tr>
            @for ($i = 0; $i < $jumlahBarisPendukung; $i++)
                <tr>
                    <td class="sep">{{ $buktiPendukung[$i] ?? '-' }}</td>
                    <td class="nb">{{ $i === 0 ? $cekGiroLine : '-' }}</td>
                    <td class="nb last">{{ $i === 0 ? ($info['tanggal_pembayaran'] ?? '-') : '-' }}</td>
                </tr>
            @endfor
        </table>
    </div>

    {{-- ===== RINCIAN ===== --}}
    <div class="rincian-title">Rincian Pembayaran :</div>

    <table class="detail">
        <thead>
            <tr>
                <th style="width: 5%;">No.</th>
                <th style="width: 25%;">Unit Org. / Nomor Ref./Item</th>
                <th style="width: 9%;">COA</th>
                <th style="width: 24%;">Uraian</th>
                <th style="width: 15%;">Nilai Transaksi</th>
                <th style="width: 6%;">Kurs</th>
                <th style="width: 16%;">Jumlah</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    <td class="ctr">{{ $row['no'] }}</td>
                    <td>{{ $row['unit_org'] }}</td>
                    <td class="ctr">{{ $row['coa'] }}</td>
                    <td>{{ $row['uraian'] }}</td>
                    <td class="num">{{ number_format((float) $row['nilai_transaksi'], 2, ',', '.') }}</td>
                    <td class="ctr">{{ $row['kurs'] }}</td>
                    <td class="num">{{ number_format((float) $row['jumlah'], 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td class="ctr" colspan="7">Tidak ada data rincian pembayaran.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- ===== TANDA TANGAN ===== --}}
    <div class="ttd">
        <table>
            <tr>
                <td class="penerima"></td>
                <td class="jabatan"></td>
                <td class="kasir tanggal">Bandung, {{ $info['tanggal_cetak'] ?? '-' }}</td>
            </tr>
            <tr>
                <td class="penerima header">PENERIMA</td>
                <td class="jabatan header">({{ $jabatanOtorisator }})</td>
                <td class="kasir header">KASIR</td>
            </tr>
            <tr>
                <td colspan="3" class="spasi-nama"></td>
            </tr>
            <tr>
                <td class="nama penerima-garis">&nbsp;</td>
                <td class="nama">{{ $info['otorisator_nama'] ?? '-' }}</td>
                <td class="nama">{{ $info['originator_nama'] ?? '-' }}</td>
            </tr>
        </table>
    </div>
</body>
</html>