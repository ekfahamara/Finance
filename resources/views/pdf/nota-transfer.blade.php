@php
    $logoPath = public_path('images/logo-perusahaan.png');
    $logoSrc = file_exists($logoPath)
        ? 'data:image/png;base64,'.base64_encode(file_get_contents($logoPath))
        : null;
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota Transfer</title>

    <style>
        @page {
            size: A4 portrait;
            margin: 10mm 12mm;
        }

        html,
        body {
            margin: 0;
            padding: 0;
            background: #ffffff;
        }
    </style>
</head>

<body>
    @include('pdf.partials.nota-transfer-form', [
        'info' => $info,
        'rows' => $rows,
        'total' => $total,
        'logoSrc' => $logoSrc,
    ])
</body>
</html>
