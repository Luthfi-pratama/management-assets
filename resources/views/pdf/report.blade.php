<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 20px 24px 36px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        .header { text-align: center; border-bottom: 2px solid #111; padding-bottom: 6px; margin-bottom: 12px; }
        .org-name { font-size: 14px; font-weight: bold; text-transform: uppercase; }
        .org-addr { font-size: 9px; color: #4B4B4B; }
        .title { font-size: 12px; font-weight: bold; margin-bottom: 4px; text-align: center; }
        .meta { font-size: 9px; color: #4B4B4B; margin-bottom: 10px; text-align: center; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #D6D3CC; padding: 4px 5px; text-align: left; }
        th { background: #F6F5F2; font-weight: bold; }
        .footer { position: fixed; bottom: -22px; left: 0; right: 0; font-size: 8px; color: #8A8A86; text-align: right; }
    </style>
</head>
<body>
    <div class="header">
        <div class="org-name">{{ $orgName }}</div>
        @if($orgAddress)
            <div class="org-addr">{{ $orgAddress }}</div>
        @endif
    </div>

    <div class="title">{{ $title }}</div>
    <div class="meta">
        Periode: {{ $periodText }} • Dicetak: {{ $printedAt }} • Oleh: {{ $printedBy }}
    </div>

    <table>
        <thead>
            <tr>
                @foreach($columns as $col)
                    <th>{{ $col }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse($rows as $row)
                <tr>
                    @foreach($row as $cell)
                        <td>{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) }}" style="text-align: center;">Tidak ada data.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        SIM-Aset RSUD — Dicetak {{ $printedAt }}
    </div>

    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_text(500, 815, "Halaman {PAGE_NUM} / {PAGE_COUNT}", null, 8, [0.54, 0.54, 0.52]);
        }
    </script>
</body>
</html>
