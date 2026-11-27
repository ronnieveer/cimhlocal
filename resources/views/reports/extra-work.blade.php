<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        /* DejaVu Sans ships with dompdf; the default PDF font has no rupee glyph. */
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #222; margin: 18px; }
h1 { font-size: 14px; margin: 0 0 4px; color: #000; }
  .meta { color: #666; font-size: 9px; margin-bottom: 10px; }
  .company { font-size: 13px; font-weight: bold; color: #000; margin-bottom: 2px; }
  .meta-grid { margin: 0 0 10px; border-collapse: collapse; }
  .meta-grid td { border: none; padding: 1px 14px 1px 0; font-size: 9px; color: #444; }
  .meta-grid td.meta-key { color: #777; }
  .meta-grid td.meta-val { font-weight: bold; color: #000; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #eeedfd; text-align: left; padding: 5px 6px; font-size: 9px; border-bottom: 1px solid #d6d5e8; }
        td { border-bottom: 1px solid #e4e4ef; padding: 4px 6px; }
        tbody tr:nth-child(even) td { background: #f7f7fa; }
        .num { text-align: right; }
        tfoot td { border-top: 2px solid #b9b8d8; border-bottom: none; font-weight: bold; padding-top: 6px; }
        .empty { color: #666; padding: 14px 0; font-style: italic; }
    </style>
</head>
<body>
    <h1>{{ $title }}</h1>
    @if (! empty($headerHtml))
      <div class="meta">{!! $headerHtml !!}</div>
    @endif
    @if (($companyName = $metaLines['Company'] ?? null))
      <div class="company">{{ $companyName }}</div>
    @endif

    @if ($metaLines)
      <table class="meta-grid">
        <tr>
          @foreach ($metaLines as $label => $value)
            @if ($label === 'Company')
              <td class="meta-key"></td>
              <td class="meta-val"></td>
            @else
              <td class="meta-key">{{ $label }}</td>
              <td class="meta-val">{{ $value }}</td>
            @endif
          @endforeach
        </tr>
      </table>
    @endif

    <div class="meta">{{ $rowCount }} record{{ $rowCount === 1 ? '' : 's' }} &middot; Generated {{ now()->format('d M Y, H:i') }}</div>

    <table>
        <thead>
            <tr>
                @foreach ($headers as $index => $header)
                    <th class="{{ in_array($index, [6, 7, 8], true) ? 'num' : '' }}">{{ $header }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $index => $cell)
                        <td class="{{ in_array($index, [6, 7, 8], true) ? 'num' : '' }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($headers) }}" class="empty">No records match the selected filters.</td></tr>
            @endforelse
        </tbody>

        @if ($rowCount > 0 && $totals)
            <tfoot>
                <tr>
                    @foreach ($totals as $cell)
                        <td class="num">{{ is_numeric($cell) ? number_format((float) $cell, 2) : $cell }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>
    @if (! empty($footerHtml))
      <div class="meta" style="margin-top:10px;">{!! $footerHtml !!}</div>
    @endif
</body>
</html>