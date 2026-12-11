<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Berita Acara Usulan Penghapusan — {{ $disposal->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; line-height: 1.45; }
        .header { text-align: center; border-bottom: 2px solid #111; padding-bottom: 8px; margin-bottom: 14px; }
        .org-name { font-size: 15px; font-weight: bold; text-transform: uppercase; }
        .org-addr { font-size: 10px; color: #4B4B4B; }
        .doc-title { text-align: center; font-size: 13px; font-weight: bold; text-decoration: underline; margin-top: 10px; }
        .doc-number { text-align: center; font-size: 11px; margin-bottom: 14px; }
        table.items { width: 100%; border-collapse: collapse; margin-top: 10px; }
        table.items th, table.items td { border: 1px solid #D6D3CC; padding: 5px 6px; vertical-align: top; }
        table.items th { background: #F6F5F2; text-align: left; }
        .meta { margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="org-name">{{ $orgName }}</div>
        @if($orgAddress)
            <div class="org-addr">{{ $orgAddress }}</div>
        @endif
    </div>

    <div class="doc-title">BERITA ACARA USULAN PENGHAPUSAN ASET</div>
    <div class="doc-number">Nomor: {{ $disposal->number }}</div>

    <div class="meta">
        <div><strong>Alasan:</strong> {{ $disposal->reason_type->label() }} — {{ $disposal->description }}</div>
        <div><strong>Status:</strong> {{ $disposal->status->label() }}</div>
        @if($disposal->sk_number)
            <div><strong>SK Penghapusan:</strong> {{ $disposal->sk_number }} ({{ $disposal->sk_date?->format('d/m/Y') }}) — Tindak lanjut: {{ $disposal->follow_up_type?->label() }}</div>
        @endif
    </div>

    <table class="items">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode & Nama Aset</th>
                <th>Unit</th>
                <th>Nilai Perolehan</th>
                <th>Nilai Buku</th>
                <th>Rekomendasi Teknis</th>
            </tr>
        </thead>
        <tbody>
            @foreach($disposal->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->asset?->inventory_code }}<br>{{ $item->asset?->name }}</td>
                    <td>{{ $item->asset?->unit?->name ?? '-' }}</td>
                    <td>Rp {{ number_format((float) ($item->asset?->acquisition_value ?? 0), 0, ',', '.') }}</td>
                    <td>Rp {{ number_format((float) $item->book_value_at_proposal, 0, ',', '.') }}</td>
                    <td>{{ $item->technical_recommendation ?? '-' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
