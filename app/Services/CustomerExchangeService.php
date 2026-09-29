<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Sale;
use App\Models\SaleReturn;
use Carbon\Carbon;

class CustomerExchangeService
{
    public function stats(Client $client, $dateFrom = null, $dateTo = null)
    {
        $sales = Sale::where('deleted_at', '=', null)
            ->where('client_id', $client->id)
            ->where('statut', 'completed');

        $returns = SaleReturn::with('details.product', 'user')
            ->where('deleted_at', '=', null)
            ->where('client_id', $client->id)
            ->where('statut', 'received');

        if ($dateFrom && $dateTo) {
            $sales->whereBetween('date', [$dateFrom, $dateTo]);
            $returns->whereBetween('date', [$dateFrom, $dateTo]);
        }

        $saleCount = (clone $sales)->count();
        $salesValue = (float) (clone $sales)->sum('GrandTotal');
        $exchangeRows = $returns->orderBy('date', 'desc')->get();
        $exchangeCount = $exchangeRows->count();
        $exchangeValue = (float) $exchangeRows->sum('GrandTotal');
        $exchangeItems = (float) $exchangeRows->sum(function ($return) {
            return $return->details->sum('quantity');
        });

        $last = $exchangeRows->first();
        $valueRatio = $salesValue ? round(($exchangeValue / $salesValue) * 100, 2) : 0;

        return [
            'sales_count' => $saleCount,
            'exchange_count' => $exchangeCount,
            'exchange_items' => $exchangeItems,
            'sales_value' => round($salesValue, 2),
            'exchange_value' => round($exchangeValue, 2),
            'count_ratio' => $saleCount ? round(($exchangeCount / $saleCount) * 100, 2) : 0,
            'value_ratio' => $valueRatio,
            'classification' => $this->classification($exchangeCount, $valueRatio),
            'last_exchange_date' => $last ? $last->date : null,
            'last_exchange_ref' => $last ? $last->Ref : null,
        ];
    }

    public function timeline(Client $client, $dateFrom = null, $dateTo = null)
    {
        $query = SaleReturn::with('details.product', 'user')
            ->where('deleted_at', '=', null)
            ->where('client_id', $client->id)
            ->where('statut', 'received')
            ->orderBy('date', 'desc');

        if ($dateFrom && $dateTo) {
            $query->whereBetween('date', [$dateFrom, $dateTo]);
        }

        return $query->limit(100)->get()->map(function ($return) {
            return [
                'id' => $return->id,
                'date' => $return->date,
                'Ref' => $return->Ref,
                'GrandTotal' => $return->GrandTotal,
                'items_count' => $return->details->sum('quantity'),
                'cashier' => optional($return->user)->username,
                'notes' => $return->notes,
                'items' => $return->details->map(function ($detail) {
                    return [
                        'name' => optional($detail->product)->name,
                        'quantity' => $detail->quantity,
                        'price' => $detail->price,
                        'total' => $detail->total,
                    ];
                }),
            ];
        });
    }

    public function alert(Client $client)
    {
        $stats = $this->stats($client, Carbon::now()->subMonths(6)->startOfDay(), Carbon::now());
        if (!in_array($stats['classification'], ['high', 'critical'])) {
            return null;
        }

        return [
            'message' => 'تنبيه: هذا الزبون لديه ' . $stats['exchange_count'] . ' عمليات تبديل خلال آخر 6 أشهر، ونسبة التبديل بالقيمة ' . $stats['value_ratio'] . '%.',
            'stats' => $stats,
        ];
    }

    public function report($dateFrom = null, $dateTo = null, $sortBy = 'exchange_count')
    {
        $allowedSort = ['exchange_count', 'exchange_items', 'exchange_value', 'value_ratio'];
        $sortBy = in_array($sortBy, $allowedSort) ? $sortBy : 'exchange_count';

        return Client::where('deleted_at', '=', null)->get()
            ->map(function ($client) use ($dateFrom, $dateTo) {
                return array_merge([
                    'client_id' => $client->id,
                    'name' => $client->name,
                    'phone' => $client->phone,
                ], $this->stats($client, $dateFrom, $dateTo));
            })
            ->filter(function ($row) {
                return $row['exchange_count'] > 0;
            })
            ->sortByDesc($sortBy)
            ->values()
            ->take(100);
    }

    private function classification($exchangeCount, $valueRatio)
    {
        if ($exchangeCount >= 10 || $valueRatio >= 40) {
            return 'critical';
        }
        if ($exchangeCount >= 6 || $valueRatio >= 25) {
            return 'high';
        }
        if ($exchangeCount >= 3 || $valueRatio >= 10) {
            return 'medium';
        }
        return 'normal';
    }
}
