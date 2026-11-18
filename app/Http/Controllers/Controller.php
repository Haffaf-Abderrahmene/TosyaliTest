<?php

namespace App\Http\Controllers;

use App\Models\Currency;
use App\Models\ExchangeRate;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Http;

class Controller
{
    public const CURRENCY_NAMES = [
        'USD' => 'US Dollar',
        'EUR' => 'Euro',
    ];

    public function index()
    {

        try {
            $this->getData();
        } catch (\Throwable $e) {
            report($e);
        }

        $ratesByDate = ExchangeRate::with('currency')
            ->orderBy('date', 'desc')
            ->get()
            ->groupBy(fn ($item) => $item->date ? $item->date->format('Y-m-d') : (string) $item->date);

        $currencies = Currency::with(['exchangeRates' => function ($query) {
            $query->orderBy('date', 'desc');
        }])->get();

        return view('currency-rates', compact('ratesByDate', 'currencies'));
    }

    public function refresh()
    {
        try {
            $this->getData();
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('currency-rates');
    }

    public function getData(): bool
    {

        $html = Http::withoutVerifying()
            ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
            ->timeout(60)
            ->get('https://www.bank-of-algeria.dz/taux-de-change-journalier/')
            ->throw()
            ->body();
        //  dd('get data');

        libxml_use_internal_errors(true);
        $dom = new DOMDocument;
        $dom->loadHTML($html);
        libxml_clear_errors();

        $xpath = new DOMXPath($dom);

        // get usd and euro row number and the value of the first col

        // so i took the fist column of the table to chekc where is usd and euro
        $allRows = $xpath->query('(//table)[1]//tr');
        $usdRowNumber = null;
        $euroRowNumber = null;

        foreach ($allRows as $index => $row) {

            $content = [];
            foreach ($xpath->query('.//th|.//td', $row) as $cell) {
                $content[] = trim($cell->textContent);
            }
            if (isset($content[0]) && strtoupper($content[0]) === 'USD') {
                $usdRowNumber = $index;
                Currency::firstOrCreate(
                    ['currency' => 'USD'],
                    ['name' => 'US Dollar']
                );

            }
            if (isset($content[0]) && strtoupper($content[0]) === 'EUR') {
                $euroRowNumber = $index;
                Currency::firstOrCreate(
                    ['currency' => 'EUR'],
                    ['name' => 'Euro']
                );
            }
        }
        //  dd("usd row is $usdRowNumber", "eur row is $euroRowNumber");

        $tables = $xpath->query('(//table)');
        // dd($tables);
        foreach ($tables as $index => $table) {

            $theadRows = $xpath->query('.//th', $table);
            $tableRows = $xpath->query('.//tr', $table);
            $usdCells = $xpath->query('.//td|.//th', $tableRows->item($usdRowNumber));
            $euroCells = $xpath->query('.//td|.//th', $tableRows->item($euroRowNumber));
            // dd($usdCells);
            // here i get the last value because the first column has 2 values and the first is empty for dates and for body is the currency name
            $date = Carbon::createFromFormat('d-m-Y', trim($theadRows->item($theadRows->length - 1)->textContent))->toDateString();
            $usdRate = trim($usdCells->item($usdCells->length - 1)->textContent);
            $euroRate = trim($euroCells->item($euroCells->length - 1)->textContent);

            //    dd($date, $usdRate, $euroRate);
            $usdId = Currency::where('currency', 'USD')->value('id');
            $eurId = Currency::where('currency', 'EUR')->value('id');
            ExchangeRate::updateOrCreate(
                ['currency_id' => $usdId, 'date' => $date],
                ['rate' => (float) $usdRate]
            );
            ExchangeRate::updateOrCreate(
                ['currency_id' => $eurId, 'date' => $date],
                ['rate' => (float) $euroRate]
            );

        }

        return true;
    }
}
