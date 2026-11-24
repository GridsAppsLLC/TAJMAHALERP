<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Sale;
use App\Services\CustomerExchangeService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class CustomerExchangeController extends BaseController
{
    public function profile(Request $request, $id, CustomerExchangeService $service)
    {
        $this->authorizeForUser($request->user('api'), 'view', Sale::class);
        $client = Client::where('deleted_at', '=', null)->findOrFail($id);
        list($from, $to) = $this->periodDates($request);

        return response()->json([
            'stats' => $service->stats($client, $from, $to),
            'timeline' => $service->timeline($client, $from, $to),
        ]);
    }

    public function alert(Request $request, $id, CustomerExchangeService $service)
    {
        // POS loads this for the selected customer, so POS access is enough.
        $user = $request->user('api');
        if (!$user->can('view', Sale::class)) {
            $this->authorizeForUser($user, 'Sales_pos', Sale::class);
        }
        $client = Client::where('deleted_at', '=', null)->findOrFail($id);

        return response()->json($service->alert($client));
    }

    public function report(Request $request, CustomerExchangeService $service)
    {
        // The sidebar shows this report under the customers report permission.
        $user = $request->user('api');
        if (!$user->can('view', Sale::class)) {
            $this->authorizeForUser($user, 'Reports_customers', Client::class);
        }
        list($from, $to) = $this->periodDates($request);

        return response()->json([
            'customers' => $service->report($from, $to, $request->sort_by),
        ]);
    }

    private function periodDates(Request $request)
    {
        $to = Carbon::now()->endOfDay();
        if ($request->date_from && $request->date_to) {
            return [
                Carbon::parse($request->date_from)->startOfDay(),
                Carbon::parse($request->date_to)->endOfDay(),
            ];
        }

        switch ($request->period) {
            case 'month':
                return [Carbon::now()->subMonth()->startOfDay(), $to];
            case '3months':
                return [Carbon::now()->subMonths(3)->startOfDay(), $to];
            case '6months':
                return [Carbon::now()->subMonths(6)->startOfDay(), $to];
            case 'year':
                return [Carbon::now()->subYear()->startOfDay(), $to];
            default:
                return [null, null];
        }
    }
}
