<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Currency Rates</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            color: #333;
        }
        h1 {
            font-size: 20px;
            margin-bottom: 15px;
        }
        table {
            border-collapse: collapse;
            width: 100%;
            max-width: 600px;
        }
        th, td {
            border: 1px solid #ccc;
            padding: 8px 12px;
            text-align: left;
        }
        th {
            background-color: #f2f2f2;
        }
        .spinner {
            display: inline-block;
            width: 12px;
            height: 12px;
            border: 2px solid #ccc;
            border-top-color: #333;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
            vertical-align: middle;
            margin-right: 5px;
        }
        @keyframes spin {
            to { transform: rotate(360deg); }
        }
    </style>
</head>
<body>
    <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
        <h1 style="margin: 0;">Currency Rates</h1>
        <form method="POST" action="{{ route('currency-rates.refresh') }}" id="refresh-form" style="margin: 0; display: inline-flex; align-items: center;">
            @csrf
            <button type="submit" id="refresh-btn" style="padding: 4px 10px; font-size: 13px; cursor: pointer;">Refresh</button>
            <span id="refresh-loader" style="display: none; font-size: 13px; color: #666; margin-left: 10px;">
                <span class="spinner"></span> Fetching latest data...
            </span>
        </form>
    </div>

    @php
        $byDate = isset($ratesByDate) ? $ratesByDate : (
            isset($currencies) ? $currencies->flatMap(function($currency) {
                return $currency->exchangeRates->map(function($rate) use ($currency) {
                    return (object)[
                        'currency_code' => $currency->currency,
                        'rate' => $rate->rate,
                        'date' => $rate->date ? $rate->date->format('Y-m-d') : (string)$rate->date,
                    ];
                });
            })->groupBy('date')->sortKeysDesc() : collect()
        );
    @endphp

    @if($byDate->isEmpty())
        <p>No exchange rates available.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Dates</th>
                    <th>USD Rate</th>
                    <th>EUR Rate</th>
                </tr>
            </thead>
            <tbody>
                @foreach($byDate as $date => $items)
                    @php
                        $usd = $items->first(fn($i) => ($i->currency->currency ?? $i->currency_code ?? '') === 'USD');
                        $eur = $items->first(fn($i) => ($i->currency->currency ?? $i->currency_code ?? '') === 'EUR');
                    @endphp
                    <tr>
                        <td>{{ $date }}</td>
                        <td>{{ $usd ? number_format((float) $usd->rate, 4) : '-' }}</td>
                        <td>{{ $eur ? number_format((float) $eur->rate, 4) : '-' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <script>
        document.getElementById('refresh-form').addEventListener('submit', function() {
            var btn = document.getElementById('refresh-btn');
            var loader = document.getElementById('refresh-loader');
            btn.disabled = true;
            btn.style.opacity = '0.6';
            btn.style.cursor = 'not-allowed';
            loader.style.display = 'inline-block';
        });
    </script>
</body>
</html>
