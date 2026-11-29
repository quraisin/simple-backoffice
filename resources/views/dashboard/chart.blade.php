<article class="chart-card">
    <h2>{{ $title }}</h2>
    <p class="muted">{{ $subtitle }}</p>
    @if(count($data))
        @php
            $maxValue = max(1, max(array_column($data, 'value')));
            $totalValue = array_sum(array_column($data, 'value'));
            $pointList = [];
            foreach ($data as $index => $point) {
                $x = count($data) === 1 ? 320 : 20 + ($index * 600 / (count($data) - 1));
                $y = 174 - ($point['value'] / $maxValue * 145);
                $pointList[] = round($x, 1).','.round($y, 1);
            }
        @endphp
        <p class="muted">Total periode: <strong style="color:#e8eeeb">{{ $format === 'currency' ? 'Rp '.number_format($totalValue, 0, ',', '.') : number_format($totalValue, 0, ',', '.') }}</strong></p>
        <svg viewBox="0 0 640 220" role="img" aria-label="{{ $title }}: {{ number_format($totalValue, 0, ',', '.') }} total">
            <line class="chart-axis" x1="20" y1="174" x2="620" y2="174" />
            <line class="chart-axis" x1="20" y1="29" x2="620" y2="29" stroke-dasharray="3 5" />
            <polyline class="chart-line" points="{{ implode(' ', $pointList) }}" />
            @foreach($data as $index => $point)
                @php
                    $x = count($data) === 1 ? 320 : 20 + ($index * 600 / (count($data) - 1));
                    $y = 174 - ($point['value'] / $maxValue * 145);
                    $labelEvery = max(1, (int) ceil(count($data) / 6));
                @endphp
                <circle class="chart-dot" cx="{{ round($x, 1) }}" cy="{{ round($y, 1) }}" r="3.5"><title>{{ $point['label'] }}: {{ $format === 'currency' ? 'Rp '.number_format($point['value'], 0, ',', '.') : number_format($point['value'], 0, ',', '.') }}</title></circle>
                @if($index % $labelEvery === 0 || $index === count($data) - 1)
                    <text class="chart-label" x="{{ round($x, 1) }}" y="198" text-anchor="middle">{{ $point['label'] }}</text>
                @endif
            @endforeach
        </svg>
    @else
        <div class="chart-empty">Tidak ada data pada rentang ini.</div>
    @endif
</article>
