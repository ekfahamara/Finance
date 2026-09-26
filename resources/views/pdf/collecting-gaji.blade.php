<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #000; }
        h2 { text-align: center; font-size: 15px; margin: 0 0 2px 0; }
        .periode { text-align: center; font-size: 11px; margin: 0 0 10px 0; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #000; padding: 4px 6px; }
        th { background: #17365D; color: #fff; font-weight: bold; text-align: center; }
        td.num { text-align: right; }
        td.ctr { text-align: center; }
        tr.total td { font-weight: bold; background: #FFF2CC; }
        tr.subhead td { font-weight: bold; background: #DCE6F1; }
        .info td { border: none; padding: 1px 4px; }
        .ttd { margin-top: 18px; }
        .ttd td { border: none; text-align: center; width: 50%; }
    </style>
</head>
<body>
    <h2>{{ $judul }}</h2>
    <p class="periode">Periode : {{ $info['periode'] ?? '-' }}</p>

    <table class="info">
        <tr><td style="width:18%">Tanggal Proses Gaji</td><td style="width:2%">:</td><td style="width:30%">{{ $info['tanggal'] ?? '-' }}</td><td style="width:18%">Bank/Kas</td><td style="width:2%">:</td><td>{{ $info['bank'] ?? '-' }}</td></tr>
        <tr><td>No. Bukti Gaji</td><td>:</td><td>{{ $info['noBukti'] ?? '-' }}</td><td>Lokasi</td><td>:</td><td>{{ $info['lokasi'] ?? '-' }}</td></tr>
        <tr><td>Otorisator</td><td>:</td><td>{{ $info['otorisator'] ?? '-' }}</td><td>Originator</td><td>:</td><td>{{ $info['originator'] ?? '-' }}</td></tr>
        <tr><td>Dicetak oleh</td><td>:</td><td colspan="4">{{ $info['printedBy'] ?? 'System' }} pada {{ $info['printedAt'] ?? '-' }}</td></tr>
    </table>

    @if (($jenis ?? 'rekap') !== 'rincian')
        <table>
            <thead>
                <tr><th style="width:5%">No</th><th style="width:10%">KD.ESL</th><th>NAMA ESELON</th><th style="width:17%">BESAR GAJI</th><th style="width:17%">POTONGAN</th><th style="width:17%">JUMLAH DIBAYAR</th></tr>
            </thead>
            <tbody>
                @php
                    $tGaji = 0; $tPot = 0; $tBayar = 0;
                @endphp
                @foreach ($rows as $r)
                    <tr>
                        <td class="ctr">{{ $r['no'] }}</td>
                        <td class="ctr">{{ $r['kd_esl'] }}</td>
                        <td>{{ $r['nama_eselon'] }}</td>
                        <td class="num">{{ number_format($r['besar_gaji'], 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($r['potongan'], 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($r['jumlah_dibayar'], 0, ',', '.') }}</td>
                    </tr>
                     @php
                        $tGaji += $r['besar_gaji']; $tPot += $r['potongan']; $tBayar += $r['jumlah_dibayar'];
                    @endphp
                @endforeach
                <tr class="total">
                    <td class="ctr" colspan="3">TOTAL</td>
                    <td class="num">{{ number_format($tGaji, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($tPot, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($tBayar, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @else
        <table>
            <thead>
                <tr><th style="width:4%">No</th><th style="width:10%">NIK</th><th>Nama</th><th style="width:9%">Unit Org</th><th style="width:7%">Via</th><th style="width:7%">Lokasi</th><th style="width:14%">BESAR GAJI</th><th style="width:14%">POTONGAN</th><th style="width:14%">JUMLAH DIBAYAR</th></tr>
            </thead>
            <tbody>
                @php
                    $no = 1; $gGaji = 0; $gPot = 0; $gBayar = 0;
                @endphp
                @foreach ($rows as $org)
                    <tr class="subhead"><td colspan="9">COST CENTER : {{ $org['cost_center'] }}</td></tr>
                    @forelse ($org['items'] as $it)
                        <tr>
                            <td class="ctr">{{ $no++ }}</td>
                            <td>{{ $it['nik'] }}</td>
                            <td>{{ $it['nama'] }}</td>
                            <td class="ctr">{{ $it['unit_org'] }}</td>
                            <td class="ctr">{{ $it['via'] }}</td>
                            <td class="ctr">{{ $it['lokasi'] }}</td>
                            <td class="num">{{ number_format($it['besar_gaji'], 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($it['pihak_lain'], 0, ',', '.') }}</td>
                            <td class="num">{{ number_format($it['yang_bersangkutan'], 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td class="ctr">-</td><td colspan="8">(tidak ada data karyawan)</td></tr>
                    @endforelse
                    <tr class="total">
                        <td class="ctr" colspan="6">SUBTOTAL</td>
                        <td class="num">{{ number_format($org['sub_besar'], 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($org['sub_pot'], 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($org['sub_bayar'], 0, ',', '.') }}</td>
                    </tr>
                    @php
                        $gGaji += $org['sub_besar']; $gPot += $org['sub_pot']; $gBayar += $org['sub_bayar'];
                    @endphp
                @endforeach
                <tr class="total">
                    <td class="ctr" colspan="6">GRAND TOTAL</td>
                    <td class="num">{{ number_format($gGaji, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($gPot, 0, ',', '.') }}</td>
                    <td class="num">{{ number_format($gBayar, 0, ',', '.') }}</td>
                </tr>
            </tbody>
        </table>
    @endif

    <table class="ttd">
        <tr><td>Otorisator</td><td>Originator</td></tr>
        <tr><td style="height:50px"></td><td></td></tr>
        <tr><td><strong>{{ $info['otorisator'] ?? '' }}</strong></td><td><strong>{{ $info['originator'] ?? '' }}</strong></td></tr>
    </table>
</body>
</html>