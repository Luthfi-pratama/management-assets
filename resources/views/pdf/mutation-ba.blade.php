<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Serah Terima Mutasi — {{ $mutation->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111; line-height: 1.5; }
        .header { text-align: center; border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 18px; }
        .org-name { font-size: 16px; font-weight: bold; text-transform: uppercase; }
        .org-addr { font-size: 11px; color: #4B4B4B; }
        .doc-title { text-align: center; font-size: 14px; font-weight: bold; text-decoration: underline; margin-top: 12px; }
        .doc-number { text-align: center; font-size: 11px; margin-bottom: 18px; }
        table.info { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        table.info td { padding: 6px 8px; border: 1px solid #D6D3CC; vertical-align: top; }
        table.info td.label { width: 32%; background: #F6F5F2; font-weight: bold; }
        .signatures { width: 100%; margin-top: 36px; border-collapse: collapse; }
        .signatures td { width: 50%; text-align: center; vertical-align: top; padding: 8px; }
        .sig-space { height: 70px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="org-name">{{ $orgName }}</div>
        @if($orgAddress)
            <div class="org-addr">{{ $orgAddress }}</div>
        @endif
    </div>

    <div class="doc-title">BERITA ACARA SERAH TERIMA MUTASI ASET</div>
    <div class="doc-number">Nomor: {{ $mutation->number }}</div>

    <p>
        Pada hari ini, tanggal <strong>{{ $dateText }}</strong>, telah dilakukan serah terima mutasi barang/aset milik {{ $orgName }} dengan rincian sebagai berikut:
    </p>

    <table class="info">
        <tr>
            <td class="label">Kode Inventaris</td>
            <td>{{ $mutation->asset?->inventory_code }}</td>
        </tr>
        <tr>
            <td class="label">Nama Aset</td>
            <td>{{ $mutation->asset?->name }}</td>
        </tr>
        <tr>
            <td class="label">Merk / Model / No. Seri</td>
            <td>{{ $mutation->asset?->brand?->name ?? '-' }} / {{ $mutation->asset?->model ?? '-' }} / {{ $mutation->asset?->serial_number ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Asal (Unit / Ruangan)</td>
            <td>{{ $mutation->fromUnit?->name ?? '-' }} — {{ $mutation->fromRoom?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Tujuan (Unit / Ruangan)</td>
            <td>{{ $mutation->toUnit?->name ?? '-' }} — {{ $mutation->toRoom?->name ?? '-' }}</td>
        </tr>
        <tr>
            <td class="label">Alasan Mutasi</td>
            <td>{{ $mutation->reason }}</td>
        </tr>
        <tr>
            <td class="label">Status Mutasi</td>
            <td>{{ $mutation->status->label() }}</td>
        </tr>
    </table>

    <p>Demikian Berita Acara Serah Terima ini dibuat untuk dipergunakan sebagaimana mestinya.</p>

    <table class="signatures">
        <tr>
            <td>
                <div>Yang Menyerahkan,</div>
                <div><strong>{{ $mutation->fromUnit?->name ?? 'Unit Asal' }}</strong></div>
                <div class="sig-space"></div>
                <div>( ________________________ )</div>
                <div>{{ $mutation->requester?->name ?? 'Pemohon' }}</div>
            </td>
            <td>
                <div>Yang Menerima,</div>
                <div><strong>{{ $mutation->toUnit?->name ?? 'Unit Tujuan' }}</strong></div>
                <div class="sig-space"></div>
                <div>( ________________________ )</div>
                <div>{{ $mutation->receiver?->name ?? 'Penanggung Jawab Unit Tujuan' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
