<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Stock Opname — {{ $opname->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; line-height: 1.45; }
        .header { text-align: center; border-bottom: 2px solid #111; padding-bottom: 8px; margin-bottom: 14px; }
        .org-name { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .org-addr { font-size: 10px; color: #4B4B4B; }
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-decoration: underline; margin-top: 10px; }
        .doc-number { text-align: center; font-size: 11px; margin-bottom: 14px; }
        table.summary { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        table.summary td, table.summary th { border: 1px solid #D6D3CC; padding: 5px 8px; text-align: center; }
        table.summary th { background: #F6F5F2; }
        table.items { width: 100%; border-collapse: collapse; }
        table.items th, table.items td { border: 1px solid #D6D3CC; padding: 4px 6px; vertical-align: top; }
        table.items th { background: #F6F5F2; text-align: left; }
    </style>
</head>
<body>
    <div class="header">
        <div class="org-name">{{ $orgName }}</div>
        @if($orgAddress)
            <div class="org-addr">{{ $orgAddress }}</div>
        @endif
    </div>

    <div class="doc-title">BERITA ACARA HASIL STOCK OPNAME ASET</div>
    <div class="doc-number">Nomor: {{ $opname->number }} — {{ $opname->name }}</div>

    <p>
        Periode: {{ $opname->period_start?->format('d/m/Y') }} s.d. {{ $opname->period_end?->format('d/m/Y') }}
        @if($opname->signer)
            • Ditandatangani oleh: <strong>{{ $opname->signer->name }}</strong> ({{ $opname->signed_at?->format('d/m/Y H:i') }})
        @endif
    </p>

    <table class="summary">
        <thead>
            <tr>
                <th>Total Aset</th>
                <th>Sesuai</th>
                <th>Lokasi Lain</th>
                <th>Tidak Ditemukan</th>
                <th>Temuan Baru</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>{{ $summary['total'] }}</td>
                <td>{{ $summary['sesuai'] }}</td>
                <td>{{ $summary['lokasi_lain'] }}</td>
                <td>{{ $summary['tidak_ditemukan'] }}</td>
                <td>{{ $summary['findings'] }}</td>
            </tr>
        </tbody>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th>Kode & Nama Aset</th>
                <th>Ruangan Sistem</th>
                <th>Ruangan Ditemukan</th>
                <th>Hasil</th>
                <th>Tindak Lanjut</th>
            </tr>
        </thead>
        <tbody>
            @foreach($opname->items as $item)
                <tr>
                    <td>{{ $item->asset?->inventory_code }} — {{ $item->asset?->name }}</td>
                    <td>{{ $item->expectedRoom?->name ?? '-' }}</td>
                    <td>{{ $item->foundRoom?->name ?? '-' }}</td>
                    <td>{{ $item->result->label() }}</td>
                    <td>{{ $item->follow_up->label() }} {{ $item->follow_up_ref ? "({$item->follow_up_ref})" : '' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
