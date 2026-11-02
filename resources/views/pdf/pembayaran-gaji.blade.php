<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $info['judul'] ?? 'BUKTI PEMBAYARAN GAJI' }} - {{ $info['no_bukti_media'] ?? '-' }}</title>
    <style>
        @page { margin: 12mm 15mm; }

        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #000; }
        h1 { font-size: 15px; margin: 0; text-transform: uppercase; }
        h2 { text-align: center; font-size: 14px; margin: 0 0 8px 0; border: 2px solid #000; padding: 4px 8px; display: inline-block; }
        .sub { font-size: 9px; color: #333; margin: 1px 0; }
        .kop { width: 100%; border-bottom: 2px solid #000; margin-bottom: 10px; padding-bottom: 8px; }
        .kop td { border: none; vertical-align: middle; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #000; padding: 4px 6px; }
        th { background: #eee; font-weight: bold; text-align: center; }
        td.num { text-align: right; }
        td.ctr { text-align: center; }
        tr.total td { font-weight: bold; }
        .info td { border: none; padding: 1px 4px; vertical-align: top; }
        .box { border: 1px solid #000; padding: 6px; margin-bottom: 8px; }
        .box-title { font-weight: bold; text-transform: uppercase; margin-bottom: 4px; }

        .detail-table { page-break-inside: auto; }
        .detail-table thead { display: table-header-group; }
        .detail-table tr { page-break-inside: avoid; }
        .page-break { page-break-before: always; }

        .ttd { width: 100%; page-break-inside: avoid; margin-bottom: 0; }
        .ttd td { border: none; text-align: center; width: 25%; vertical-align: top; }
        .ttd .garis { border-top: 1px solid #000; padding-top: 4px; margin-top: 48px; }
        .ttd-last-page { margin-top: 170mm; }
        .ttd-single-page { margin-top: 12mm; }
    </style>
</head>
<body>
    {{-- Kop, informasi pembayaran, dan nota transfer hanya ditampilkan pada halaman pertama. --}}
    <table class="kop">
        <tr>
            <td>
                <h1>{{ $info['perusahaan'] ?? 'PT DIRGANTARA INDONESIA (PERSERO)' }}</h1>
                <p class="sub">{{ $info['direktorat'] ?? '' }}</p>
                <p class="sub">{{ $info['divisi'] ?? '' }}</p>
            </td>
            <td style="text-align: right;">
                <h2>{{ $info['judul'] ?? 'BUKTI PEMBAYARAN GAJI' }}</h2>
                <p class="sub" style="text-align: right; font-weight: bold;">{{ $info['no_bukti_media'] ?? '-' }}</p>
            </td>
        </tr>
    </table>

    <table class="info">
        <tr>
            <td style="width:20%">No. Bukti Media</td><td style="width:2%">:</td><td style="width:28%">{{ $info['no_bukti_media'] ?? '-' }} ({{ $info['prefix'] ?? 'KU0000' }})</td>
            <td style="width:20%">Cara Pembayaran</td><td style="width:2%">:</td><td>{{ $info['cara'] ?? 'TRF' }}</td>
        </tr>
        <tr>
            <td>Tanggal Pembayaran</td><td>:</td><td>{{ $info['tgl_bukti'] ?? '-' }}</td>
            <td>Sumber Rekening</td><td>:</td><td>{{ $info['rek_bayar_no'] ?? '-' }} ({{ $info['rek_bayar_nama'] ?? '-' }})</td>
        </tr>
        <tr>
            <td>Periode Gaji</td><td>:</td><td>{{ $info['tgl_proses'] ?? '-' }}</td>
            <td>Bank / Rek. Tujuan</td><td>:</td><td>{{ $info['bank_tujuan'] ?? '-' }}</td>
        </tr>
        <tr>
            <td>Uraian</td><td>:</td><td>{{ $info['uraian'] ?? '-' }}</td>
            <td>No. Cek / Bilyet Giro</td><td>:</td><td>{{ $info['no_giro'] ?? '-' }}</td>
        </tr>
        <tr>
            <td>Dicetak oleh</td><td>:</td><td colspan="4">{{ $info['printedBy'] ?? 'System' }} pada {{ $info['printedAt'] ?? '-' }}</td>
        </tr>
    </table>

    <div class="box">
        <p class="box-title">Form Nota Transfer</p>
        <table class="info">
            <tr>
                <td style="width:20%">Jenis Transfer</td><td style="width:2%">:</td><td style="width:28%">{{ $info['jenis_transfer'] ?? '-' }}</td>
                <td style="width:20%">Rekening A/n</td><td style="width:2%">:</td><td>{{ $info['rekening_an'] ?? '-' }}</td>
            </tr>
            <tr>
                <td>Otorisator</td><td>:</td><td>{{ $info['otorisator'] ?? '-' }} ({{ $info['otorisator_jabatan'] ?? '-' }})</td>
                <td>Nama Penerima</td><td>:</td><td>{{ $info['nama_penerima'] ?? '-' }}</td>
            </tr>
            <tr>
                <td>Originator</td><td>:</td><td>{{ $info['originator'] ?? '-' }}</td>
                <td>Alamat Penerima</td><td>:</td><td>{{ $info['alamat_penerima'] ?? '-' }}</td>
            </tr>
            <tr>
                <td>Biaya Bank</td><td>:</td><td>{{ $info['biaya_bank'] ?? '-' }}</td>
                <td>No. Rekening</td><td>:</td><td>{{ $info['no_rekening'] ?? '-' }}</td>
            </tr>
            <tr>
                <td>Berita</td><td>:</td><td>{{ $info['berita'] ?? '-' }}</td>
                <td>Bank Penerima</td><td>:</td><td>{{ $info['bank_penerima'] ?? '-' }}</td>
            </tr>
        </table>
    </div>

    {{-- Maksimal 10 baris rincian pada setiap halaman. --}}
    @foreach ($pages as $pageIndex => $pageRows)
        @if ($pageIndex > 0)
            <div class="page-break"></div>
        @endif

        <table class="detail-table">
            <thead>
                <tr>
                    <th style="width:5%">No</th>
                    <th style="width:12%">Unit Org</th>
                    <th>Nama Unit Organisasi</th>
                    <th style="width:10%">Via</th>
                    <th style="width:16%">Besar Gaji (Rp)</th>
                    <th style="width:16%">Potongan (Rp)</th>
                    <th style="width:17%">Jumlah Dibayar (Rp)</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pageRows as $r)
                    <tr>
                        <td class="ctr">{{ $r['no'] }}</td>
                        <td class="ctr">{{ $r['unit_org'] }}</td>
                        <td>{{ $r['nama_unit'] }}</td>
                        <td class="ctr">{{ $r['via'] }}</td>
                        <td class="num">{{ number_format($r['besar_gaji'], 2, ',', '.') }}</td>
                        <td class="num">{{ number_format($r['potongan'], 2, ',', '.') }}</td>
                        <td class="num">{{ number_format($r['jumlah_dibayar'], 2, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td class="ctr" colspan="7">Tidak ada data rincian gaji.</td></tr>
                @endforelse
            </tbody>

            {{-- Total hanya dicetak pada halaman terakhir. --}}
            @if ($loop->last)
                <tfoot>
                    <tr class="total">
                        <td class="ctr" colspan="4">TOTAL PEMBAYARAN GAJI</td>
                        <td class="num">{{ number_format($total['besar_gaji'] ?? 0, 2, ',', '.') }}</td>
                        <td class="num">{{ number_format($total['potongan'] ?? 0, 2, ',', '.') }}</td>
                        <td class="num">{{ number_format($total['jumlah_dibayar'] ?? 0, 2, ',', '.') }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        {{-- Tanda tangan hanya pada halaman terakhir. --}}
        @if ($loop->last)
            <table class="ttd {{ $pageIndex > 0 ? 'ttd-last-page' : 'ttd-single-page' }}">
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