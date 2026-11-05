{{--
    Blok tanda tangan FD: Disiapkan (Originator), Diverifikasi
    (Otorisator), Disetujui (TMOWNER TR6). Dipakai ulang oleh setiap
    halaman PDF collecting gaji (per bank maupun jalur tunggal).
--}}
<table class="ttd">
    <tr><td>Disiapkan</td><td>Diverifikasi</td><td>Disetujui</td></tr>
    <tr><td style="height:50px"></td><td></td><td></td></tr>
    <tr><td><strong>{{ $info['disiapkan'] ?? '' }}</strong></td><td><strong>{{ $info['diverifikasi'] ?? '' }}</strong></td><td><strong>{{ $info['disetujui'] ?? '( .................................... )' }}</strong></td></tr>
</table>
