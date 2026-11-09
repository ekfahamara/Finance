<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $judul }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #000; }
        h2 { text-align: center; font-size: 15px; margin: 0 0 2px 0; }
        h2:last-of-type { margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; }
        th, td { border: 1px solid #000; padding: 4px 6px; }
        th { background: #6992d1; color: #fff; font-weight: bold; text-align: center; }
        td.num { text-align: right; }
        td.ctr { text-align: center; }
        tr.total td { font-weight: bold; background:#ffffff; }
        tr.subhead td { font-weight: bold; background:#ffffff; }
        tr.grp td { font-weight: bold; background:#dbe5f1; }
        tr.subtotal td { font-weight: bold; background:#ffffff; border-top:1px solid #000; }
        .ttd { margin-top: 18px; }
        .ttd td { border: none; text-align: center; width: 33%; }
        .page-break { page-break-before: always; }
    </style>
</head>
<body>
    {{-- Bank/lokasi tidak dipilih = semua bank/lokasi ikut tercetak, satu
         lembar per kelompok. Tiap lembar memakai judul lengkap sendiri dengan
         VIA <kode bank> dan/atau (<kode lokasi>). --}}
    @php
        $grupBank = $grup_bank ?? [];
        $grouped = ! empty($grupBank);
        $judulHalaman = $judulLines ?? [$judul];
    @endphp

    @if (($jenis ?? 'rekap') !== 'rincian')
        @if ($grouped)
            @foreach ($grupBank as $noUrutGrup => $grup)
                @php
                    $lokasiGrup = trim((string) ($grup['lokasi'] ?? ''));
                    $labelGrup = $grup['bank'].($lokasiGrup !== '' ? ' ('.$lokasiGrup.')' : '');
                @endphp
                <div class="{{ $noUrutGrup === 0 ? '' : 'page-break' }}">
                    @foreach (($grup['judul_lines'] ?? $judulHalaman) as $baris)
                        <h2>{{ $baris }}</h2>
                    @endforeach

                    <table>
                        <thead>
                            <tr><th style="width:5%">No</th><th style="width:10%">KD.ESL</th><th>NAMA ESELON</th><th style="width:17%">BESAR GAJI</th><th style="width:17%">POTONGAN</th><th style="width:17%">JUMLAH DIBAYAR</th></tr>
                        </thead>
                        <tbody>
                            <tr class="grp">
                                <td colspan="6">BANK : {{ $labelGrup }}</td>
                            </tr>
                            @foreach ($grup['rows'] as $r)
                                <tr>
                                    <td class="ctr">{{ $r['no'] }}</td>
                                    <td class="ctr">{{ $r['kd_esl'] }}</td>
                                    <td>{{ $r['nama_eselon'] }}</td>
                                    <td class="num">{{ number_format($r['besar_gaji'], 0, ',', '.') }}</td>
                                    <td class="num">{{ number_format($r['potongan'], 0, ',', '.') }}</td>
                                    <td class="num">{{ number_format($r['jumlah_dibayar'], 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                            <tr class="subtotal">
                                <td class="ctr" colspan="3">SUBTOTAL {{ $labelGrup }}</td>
                                <td class="num">{{ number_format($grup['total']['besar_gaji'], 0, ',', '.') }}</td>
                                <td class="num">{{ number_format($grup['total']['potongan'], 0, ',', '.') }}</td>
                                <td class="num">{{ number_format($grup['total']['jumlah_dibayar'], 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                    </table>

                    @include('pdf.partials.collecting-gaji-ttd')
                </div>
            @endforeach
        @else
            @foreach ($judulHalaman as $baris)
                <h2>{{ $baris }}</h2>
            @endforeach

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
                        <td class="ctr" colspan="3">TOTAL GAJI VIA {{ $info['bankNama'] ?? '' }}</td>
                        <td class="num">{{ number_format($tGaji, 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($tPot, 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($tBayar, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>

            @include('pdf.partials.collecting-gaji-ttd')
        @endif
    @else
        @if ($grouped)
            @foreach ($grupBank as $noUrutGrup => $grup)
                @php
                    $lokasiGrup = trim((string) ($grup['lokasi'] ?? ''));
                    $labelGrup = $grup['bank'].($lokasiGrup !== '' ? ' ('.$lokasiGrup.')' : '');
                @endphp
                <div class="{{ $noUrutGrup === 0 ? '' : 'page-break' }}">
                    @foreach (($grup['judul_lines'] ?? $judulHalaman) as $baris)
                        <h2>{{ $baris }}</h2>
                    @endforeach

                    <table>
                        <thead>
                            <tr><th style="width:4%">No</th><th style="width:10%">NIK</th><th>Nama</th><th style="width:9%">Unit Org</th><th style="width:7%">Via</th><th style="width:7%">Lokasi</th><th style="width:14%">BESAR GAJI</th><th style="width:14%">POTONGAN</th><th style="width:14%">JUMLAH DIBAYAR</th></tr>
                        </thead>
                        <tbody>
                            <tr class="grp">
                                <td colspan="9">BANK : {{ $labelGrup }}</td>
                            </tr>
                            @php
                                $no = 1;
                            @endphp
                            @foreach ($grup['rows'] as $org)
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
                            @endforeach
                            <tr class="subtotal">
                                <td class="ctr" colspan="6">SUBTOTAL {{ $labelGrup }}</td>
                                <td class="num">{{ number_format($grup['total']['besar_gaji'], 0, ',', '.') }}</td>
                                <td class="num">{{ number_format($grup['total']['potongan'], 0, ',', '.') }}</td>
                                <td class="num">{{ number_format($grup['total']['jumlah_dibayar'], 0, ',', '.') }}</td>
                            </tr>
                        </tbody>
                    </table>

                    @include('pdf.partials.collecting-gaji-ttd')
                </div>
            @endforeach
        @else
            @foreach ($judulHalaman as $baris)
                <h2>{{ $baris }}</h2>
            @endforeach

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
                            @php
                                $gGaji += $it['besar_gaji']; $gPot += $it['pihak_lain']; $gBayar += $it['yang_bersangkutan'];
                            @endphp
                        @empty
                            <tr><td class="ctr">-</td><td colspan="8">(tidak ada data karyawan)</td></tr>
                        @endforelse
                    @endforeach
                    <tr class="total">
                        <td class="ctr" colspan="6">TOTAL GAJI VIA {{ $info['bankNama'] ?? '' }}</td>
                        <td class="num">{{ number_format($gGaji, 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($gPot, 0, ',', '.') }}</td>
                        <td class="num">{{ number_format($gBayar, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>

            @include('pdf.partials.collecting-gaji-ttd')
        @endif
    @endif
</body>
</html>
