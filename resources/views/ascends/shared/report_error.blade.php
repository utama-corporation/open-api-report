<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <style>
    * {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    @page {
        margin: 20mm 18mm;
    }

    body {
        font-family: "Noto Serif", serif;
        font-size: 12px;
        line-height: 1.5;
        color: #000;
    }

    .title {
        font-size: 16px;
        font-weight: bold;
        text-align: center;
        margin: 0 0 24px;
    }

    .message {
        margin: 0 0 10px;
    }

    .hint {
        margin: 14px 0 0;
    }

    .detail {
        margin: 18px 0 0;
        padding: 8px 10px;
        border: 1px solid #000;
        font-size: 11px;
    }

    .meta {
        margin-top: 24px;
        font-size: 9px;
        color: #636466;
        word-wrap: break-word;
    }
    </style>
</head>

<body>
    <p class="title">Laporan Tidak Dapat Dicetak</p>

    <p class="message">
        Sistem Ascend tidak mengirimkan atau belum mengirimkan data XML yang dibutuhkan untuk laporan ini.
    </p>
    <p class="hint">
        Pastikan query/data source report di aplikasi Ascend sudah benar dan periode laporan yang dipilih
        memiliki data, lalu cetak ulang laporan.
    </p>

    @if (trim((string) ($detail ?? '')) !== '')
        <p class="detail">Detail dari server: {{ $detail }}</p>
    @endif

    <p class="meta">Endpoint: {{ $reportPath ?? '' }}</p>
</body>

</html>
