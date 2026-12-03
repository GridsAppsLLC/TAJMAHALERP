<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\CashAddition;
use App\Models\ReservationDeposit;
use App\Models\Client;
use App\Models\Expense;
use App\Models\PaymentPurchase;
use App\Models\PaymentPurchaseReturns;
use App\Models\PaymentSale;
use App\Models\PaymentSaleReturns;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\product_warehouse;
use App\Models\Provider;
use App\Models\Purchase;
use App\Models\PurchaseDetail;
use App\Models\PurchaseReturn;
use App\Models\Quotation;
use App\Models\Role;
use App\Models\Sale;
use App\Models\OnlineEmployee;
use App\Models\SaleDetail;
use App\Models\SaleReturn;
use App\Models\Setting;
use App\Models\Take;
use App\Models\Unit;
use App\Models\User;
use App\Models\Warehouse;
use App\utils\helpers;
use Carbon\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ReportController extends BaseController
{

    //----------------- Sales Chart js -----------------------\\
    public function SalesChart($num_days = 6)
    {
        $format_date = $num_days == 0 ? '%H' : '%Y-%m-%d';
        $format_date_range = $num_days == 0 ? 'H' : 'Y-m-d';

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        // Build an array of the dates we want to show, oldest first
        $dates = collect();
        foreach (range(-$num_days, 0) as $i) {
            $date = Carbon::now()->addDays($i)->format($format_date_range);
            $dates->put($date, 0);
        }

        $date_range = \Carbon\Carbon::today()->subDays($num_days);
        // Get the sales counts
        $sales = Sale::where('date', '>=', $date_range)
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'$format_date')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'$format_date') as date")),
                DB::raw('SUM(GrandTotal) AS count'),
            ])
            ->pluck('count', 'date');


        // Merge the two collections;
        $dates = $dates->merge($sales);

        if ($num_days == 0) {
            $dates = collect();
            for ($i = 0; $i < 24; $i++) {
                $sale = collect($sales)->get($i);
                if ($sale)
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), $sale);
                else
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), 0);
            }
        }

        $data = [];
        $days = [];
        foreach ($dates as $key => $value) {
            $data[] = $value ? $value : null;
            $days[] = $key;
        }


        return response()->json(['data' => $data, 'days' => $days]);

    }

    //----------------- Revenue Chart js -----------------------\\
    public function RevenueChart($num_days = 6)
    {
        $format_date = $num_days == 0 ? '%H' : '%Y-%m-%d';
        $format_date_range = $num_days == 0 ? 'H' : 'Y-m-d';

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        // Build an array of the dates we want to show, oldest first
        $dates = collect();
        foreach (range(-$num_days, 0) as $i) {
            $date = Carbon::now()->addDays($i)->format($format_date_range);
            $dates->put($date, 0);
        }

        $date_range = \Carbon\Carbon::today()->subDays($num_days);
        // Get the sales counts
        $sales = Sale::where('date', '>=', $date_range)
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'$format_date')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'$format_date') as date")),
                DB::raw('SUM(GrandTotal) AS count'),
            ])
            ->pluck('count', 'date');


        // Merge the two collections;
        $dates = $dates->merge($sales);

        if ($num_days == 0) {
            $dates = collect();
            for ($i = 0; $i < 24; $i++) {
                $sale = collect($sales)->get($i);
                if ($sale)
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), $sale);
                else
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), 0);
            }
        }

        $data = [];
        $days = [];
        foreach ($dates as $key => $value) {

            if ($num_days == 0) {
                $start_from = Carbon::createFromDate($key)->startOfHour();
                $end_from = Carbon::createFromDate($key)->endOfHour();
            } else {
                $start_from = Carbon::createFromDate($key)->startOfDay();
                $end_from = Carbon::createFromDate($key)->endOfDay();
            }
            $revenue = $this->calculateProfitLossBetweenDates($start_from, $end_from, 0)['revenue'];
            $data[] = $revenue ? $revenue : null;//$value;
            $days[] = $key;


        }


        return response()->json(['data' => $data, 'days' => $days]);

    }

    //----------------- Profit Chart js -----------------------\\
    public function ProfitChart($num_days = 6)
    {
        $format_date = $num_days == 0 ? '%H' : '%Y-%m-%d';
        $format_date_range = $num_days == 0 ? 'H' : 'Y-m-d';

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        // Build an array of the dates we want to show, oldest first
        $dates = collect();
        foreach (range(-$num_days, 0) as $i) {
            $date = Carbon::now()->addDays($i)->format($format_date_range);
            $dates->put($date, 0);
        }

        $date_range = \Carbon\Carbon::today()->subDays($num_days);
        // Get the sales counts
        $sales = Sale::where('date', '>=', $date_range)
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'$format_date')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'$format_date') as date")),
                DB::raw('SUM(GrandTotal) AS count'),
            ])
            ->pluck('count', 'date');


        // Merge the two collections;
        $dates = $dates->merge($sales);

        if ($num_days == 0) {
            $dates = collect();
            for ($i = 0; $i < 24; $i++) {
                $sale = collect($sales)->get($i);
                if ($sale)
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), $sale);
                else
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), 0);
            }
        }

        $data = [];
        $days = [];
        foreach ($dates as $key => $value) {

            if ($num_days == 0) {
                $start_from = Carbon::createFromDate($key)->startOfHour();
                $end_from = Carbon::createFromDate($key)->endOfHour();
            } else {
                $start_from = Carbon::createFromDate($key)->startOfDay();
                $end_from = Carbon::createFromDate($key)->endOfDay();
            }
            $profit = $this->calculateProfitLossBetweenDates($start_from, $end_from)['profit'];
            $data[] = $profit ? $profit : null;//$value;
            $days[] = $key;


        }


        return response()->json(['data' => $data, 'days' => $days]);

    }

    //----------------- SalesReturn Chart js -----------------------\\

    public function SalesReturnChart($num_days = 6)
    {
        $format_date = $num_days == 0 ? '%H' : '%Y-%m-%d';

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        // Build an array of the dates we want to show, oldest first
        $dates = collect();
        foreach (range(-$num_days, 0) as $i) {
            $date = Carbon::now()->addDays($i)->format('Y-m-d');
            $dates->put($date, 0);
        }

        $date_range = \Carbon\Carbon::today()->subDays($num_days);

        // Get the sales return counts
        $sales_return = SaleReturn::where('date', '>=', $date_range)
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'$format_date')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'$format_date') as date")),
                DB::raw('SUM(GrandTotal) AS count'),
            ])
            ->pluck('count', 'date');

        // Merge the two collections;
        $dates = $dates->merge($sales_return);

        if ($num_days == 0) {
            $dates = collect();
            for ($i = 0; $i < 24; $i++) {
                $sale_return = collect($sales_return)->get($i);
                if ($sale_return)
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), $sale_return);
                else
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), 0);
            }
        }

        $data = [];
        $days = [];
        foreach ($dates as $key => $value) {
            $data[] = $value ? $value : null;
            $days[] = $key;
        }


        return response()->json(['data' => $data, 'days' => $days]);

    }

    //----------------- Purchases Chart -----------------------\\

    public function PurchasesChart($num_days = 6)
    {
        $format_date = $num_days == 0 ? '%H' : '%Y-%m-%d';
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        // Build an array of the dates we want to show, oldest first
        $dates = collect();
        foreach (range(-$num_days, 0) as $i) {
            $date = Carbon::now()->addDays($i)->format('Y-m-d');
            $dates->put($date, 0);
        }

        $date_range = \Carbon\Carbon::today()->subDays($num_days);

        // Get the purchases counts
        $purchases = Purchase::where('date', '>=', $date_range)
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'$format_date')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'$format_date') as date")),
                DB::raw('SUM(GrandTotal) AS count'),
            ])
            ->pluck('count', 'date');

        // Merge the two collections;
        $dates = $dates->merge($purchases);

        if ($num_days == 0) {
            $dates = collect();
            for ($i = 0; $i < 24; $i++) {
                $purchase = collect($purchases)->get($i);
                if ($purchase)
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), $purchase);
                else
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), 0);
            }
        }

        $data = [];
        $days = [];

        foreach ($dates as $key => $value) {
            $data[] = $value ? $value : null;
            ;
            $days[] = $key;
        }

        return response()->json(['data' => $data, 'days' => $days]);

    }

    //----------------- PurchasesReturn Chart -----------------------\\

    public function PurchasesReturnChart($num_days = 6)
    {
        $format_date = $num_days == 0 ? '%H' : '%Y-%m-%d';

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        // Build an array of the dates we want to show, oldest first
        $dates = collect();
        foreach (range(-$num_days, 0) as $i) {
            $date = Carbon::now()->addDays($i)->format('Y-m-d');
            $dates->put($date, 0);
        }

        $date_range = \Carbon\Carbon::today()->subDays($num_days);

        // Get the PurchaseReturn counts
        $purchases_return = PurchaseReturn::where('date', '>=', $date_range)
            ->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'$format_date')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'$format_date') as date")),
                DB::raw('SUM(GrandTotal) AS count'),
            ])
            ->pluck('count', 'date');

        // Merge the two collections;
        $dates = $dates->merge($purchases_return);
        if ($num_days == 0) {
            $dates = collect();
            for ($i = 0; $i < 24; $i++) {
                $purchase_return = collect($purchases_return)->get($i);
                if ($purchase_return)
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), $purchase_return);
                else
                    $dates->put((int) Carbon::createFromTime($i)->format('H'), 0);
            }
        }
        $data = [];
        $days = [];
        foreach ($dates as $key => $value) {
            $data[] = $value ? $value : null;
            ;
            $days[] = $key;
        }


        return response()->json(['data' => $data, 'days' => $days]);

    }

    //-------------------- Get Top 5 Customers -------------\\

    public function TopCustomers()
    {
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        $data = Sale::whereBetween('date', [
            Carbon::now()->startOfMonth(),
            Carbon::now()->endOfMonth(),
        ])->where('sales.deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->join('clients', 'sales.client_id', '=', 'clients.id')
            ->select(DB::raw('clients.name'), DB::raw("count(*) as value"))
            ->groupBy('clients.name')
            ->orderBy('value', 'desc')
            ->take(5)
            ->get();

        return response()->json($data);
    }

    //-------------------- Get Top 5 Categories -------------\\

    public function TopCategories()
    {


        $data = Category::whereHas('products')
            ->withCount(['products', 'products as value'])
            //            ->select(DB::raw('name'), DB::raw("count(*) as value"))
            ->orderBy('value', 'desc')
            ->take(8)
            ->get();
        return response()->json($data);
        return $data;
    }


    //-------------------- Get Top payment method -------------\\

    public function TopPaymentMethod()
    {
        $now = Carbon::now()->format('H:i:s');

        if (strtotime($now) >= strtotime('06:00:00'))
            $start_day_date = \Carbon\Carbon::today()->startOFDay()->addHours(6);
        else
            $start_day_date = \Carbon\Carbon::today()->startOFDay()->subDay()->addHours(6);

        $end_day_date = \Carbon\Carbon::parse($start_day_date)->addMinutes(1439);

        $Payment_Sale = PaymentSale::
            whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])->groupBy('Reglement')
            ->selectRaw('count(*) as value, Reglement as name')
            ->get()->toArray();
        return response()->json($Payment_Sale);
    }

    //-------------------- Get salses with paid and due -------------\\

    public function salesWithPaidDueChart()
    {
        $now = Carbon::now()->format('H:i:s');

        if (strtotime($now) >= strtotime('06:00:00'))
            $start_day_date = \Carbon\Carbon::today()->startOFDay()->addHours(6);
        else
            $start_day_date = \Carbon\Carbon::today()->startOFDay()->subDay()->addHours(6);

        $end_day_date = \Carbon\Carbon::parse($start_day_date)->addMinutes(1439);


        $sales = Sale::where('deleted_at', '=', null)
            ->whereBetween('sales.date', [
                $start_day_date,
                $end_day_date,
            ])
            ->get([
                DB::raw('SUM(GrandTotal) AS GrandTotal'),
                DB::raw('SUM(paid_amount) AS paid_amount'),
            ]);
        $GrandTotal = collect($sales)->first()->GrandTotal;
        $paid_amount = collect($sales)->first()->paid_amount;
        $data = [
            [
                'name' => 'Paid Amount',
                'value' => round($paid_amount, 2)
            ],
            [
                'name' => 'Due',
                'value' => round($GrandTotal - $paid_amount, 2)
            ],
        ];
        return response()->json($data);
    }

    //----------------- report dashboard with_echart -----------------------\\

    public function report_with_echart()
    {
        $salesWithPaidDueChart = $this->salesWithPaidDueChart();
        $TopPaymentMethod = $this->TopPaymentMethod();

        $dataSales = $this->SalesChart();
        $dataSalesReturn = $this->SalesReturnChart();
        $datapurchases = $this->PurchasesChart();
        $datapurchasesReturn = $this->PurchasesReturnChart();
        $dataRevenue = $this->RevenueChart();
        $dataProfit = $this->ProfitChart();

        $dataSalesToday = $this->SalesChart(0);
        $dataSalesReturnToday = $this->SalesReturnChart(0);
        $datapurchasesToday = $this->PurchasesChart(0);
        $datapurchasesReturnToday = $this->PurchasesReturnChart(0);
        $dataRevenueToday = $this->RevenueChart(0);
        $dataProfitToday = $this->ProfitChart(0);


        $Payment_chart = $this->Payment_chart();
        $TopCustomers = $this->TopCustomers();
        $TopCategories = $this->TopCategories();

        $Top_Products_Year = $this->Top_Products_Year();
        $Top_Products_Month = $this->Top_Products_Month();
        $Top_Products_Week = $this->Top_Products_Week();
        $Top_Products_Today = $this->Top_Products_Today();
        $report_dashboard = $this->report_dashboard();

        return response()->json([
            'sales' => $dataSales,
            'sales_today' => $dataSalesToday,
            'return_sales' => $dataSalesReturn,
            'return_sales_today' => $dataSalesReturnToday,
            'purchases' => $datapurchases,
            'purchases_today' => $datapurchasesToday,
            'purchases_return' => $datapurchasesReturn,
            'purchases_return_today' => $datapurchasesReturnToday,
            'revenue' => $dataRevenue,
            'salesWithPaidDueChart' => $salesWithPaidDueChart,
            'TopPaymentMethod' => $TopPaymentMethod,
            'revenue_today' => $dataRevenueToday,
            'profit' => $dataProfit,
            'profit_today' => $dataProfitToday,
            'payments' => $Payment_chart,
            'customers' => $TopCustomers,
            'product_report' => $Top_Products_Year,
            'Top_Categories' => $TopCategories,
            'Top_Products_Month' => $Top_Products_Month,
            'Top_Products_Week' => $Top_Products_Week,
            'Top_Products_Today' => $Top_Products_Today,
            'report_dashboard' => $report_dashboard,
        ]);

    }

    //----------------- Payment Chart js -----------------------\\

    public function Payment_chart()
    {

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        // Build an array of the dates we want to show, oldest first
        $dates = collect();
        foreach (range(-6, 0) as $i) {
            $date = Carbon::now()->addDays($i)->format('Y-m-d');
            $dates->put($date, 0);
        }

        $date_range = \Carbon\Carbon::today()->subDays(6);
        // Get the sales counts
        $Payment_Sale = PaymentSale::where('date', '>=', $date_range)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'%Y-%m-%d')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'%Y-%m-%d') as date")),
                DB::raw('SUM(montant) AS count'),
            ])
            ->pluck('count', 'date');

        $Payment_Sale_Returns = PaymentSaleReturns::where('date', '>=', $date_range)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'%Y-%m-%d')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'%Y-%m-%d') as date")),
                DB::raw('SUM(montant) AS count'),
            ])
            ->pluck('count', 'date');

        $Payment_Purchases = PaymentPurchase::where('date', '>=', $date_range)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'%Y-%m-%d')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'%Y-%m-%d') as date")),
                DB::raw('SUM(montant) AS count'),
            ])
            ->pluck('count', 'date');

        $Payment_Purchase_Returns = PaymentPurchaseReturns::where('date', '>=', $date_range)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'%Y-%m-%d')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'%Y-%m-%d') as date")),
                DB::raw('SUM(montant) AS count'),
            ])
            ->pluck('count', 'date');

        $Payment_Expense = Expense::where('date', '>=', $date_range)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->groupBy(DB::raw("DATE_FORMAT(date,'%Y-%m-%d')"))
            ->orderBy('date', 'asc')
            ->get([
                DB::raw(DB::raw("DATE_FORMAT(date,'%Y-%m-%d') as date")),
                DB::raw('SUM(amount) AS count'),
            ])
            ->pluck('count', 'date');

        $paymen_recieved = $this->array_merge_numeric_values($Payment_Sale, $Payment_Purchase_Returns);
        $payment_sent = $this->array_merge_numeric_values($Payment_Purchases, $Payment_Sale_Returns, $Payment_Expense);

        $dates_recieved = $dates->merge($paymen_recieved);
        $dates_sent = $dates->merge($payment_sent);

        $data_recieved = [];
        $data_sent = [];
        $days = [];
        foreach ($dates_recieved as $key => $value) {
            $data_recieved[] = $value;
            $days[] = $key;
        }

        foreach ($dates_sent as $key => $value) {
            $data_sent[] = $value;
        }

        return response()->json([
            'payment_sent' => $data_sent,
            'payment_received' => $data_recieved,
            'days' => $days,
        ]);

    }

    //----------------- array merge -----------------------\\

    public function array_merge_numeric_values()
    {
        $arrays = func_get_args();
        $merged = array();
        foreach ($arrays as $array) {
            foreach ($array as $key => $value) {
                if (!is_numeric($value)) {
                    continue;
                }
                if (!isset($merged[$key])) {
                    $merged[$key] = $value;
                } else {
                    $merged[$key] += $value;
                }
            }
        }
        return $merged;
    }

    //----------- Get Last 5 Sales --------------\\

    public function Get_last_Sales()
    {

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $Sales = Sale::with('details', 'client', 'facture')->where('deleted_at', '=', null)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        foreach ($Sales as $Sale) {

            $item['Ref'] = $Sale['Ref'];
            $item['statut'] = $Sale['statut'];
            $item['client_name'] = $Sale['client']['name'];
            $item['GrandTotal'] = $Sale['GrandTotal'];
            $item['paid_amount'] = $Sale['paid_amount'];
            $item['due'] = $Sale['GrandTotal'] - $Sale['paid_amount'];
            $item['payment_status'] = $Sale['payment_statut'];

            $data[] = $item;
        }

        return response()->json($data);
    }

    //-------------------- Get Top 5 Products This YEAR -------------\\

    public function Top_Products_Year()
    {

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        $products = SaleDetail::join('sales', 'sale_details.sale_id', '=', 'sales.id')
            ->join('products', 'sale_details.product_id', '=', 'products.id')
            ->whereBetween('sale_details.date', [
                Carbon::now()->startOfYear(),
                Carbon::now()->endOfYear(),
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->select(
                DB::raw('products.name as name'),
                DB::raw('sum(sale_details.total) as value'),
            )
            ->groupBy('products.name')
            ->orderBy('value', 'desc')
            ->take(8)
            ->get();


        // return $products;

        return response()->json($products);
    }

    public function Top_Products_Week()
    {

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        $products = SaleDetail::join('sales', 'sale_details.sale_id', '=', 'sales.id')
            ->join('products', 'sale_details.product_id', '=', 'products.id')
            ->whereBetween('sale_details.date', [
                Carbon::now()->startOfWeek(),
                Carbon::now()->endOfWeek(),
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->select(
                DB::raw('products.name as name'),
                DB::raw('sum(sale_details.total) as value'),
            )
            ->groupBy('products.name')
            ->orderBy('value', 'desc')
            ->take(8)
            ->get();


        // return $products;

        return response()->json($products);
    }

    public function Top_Products_Month()
    {

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        $products = SaleDetail::join('sales', 'sale_details.sale_id', '=', 'sales.id')
            ->join('products', 'sale_details.product_id', '=', 'products.id')
            ->whereBetween('sale_details.date', [
                Carbon::now()->startOfMonth(),
                Carbon::now()->endOfMonth(),
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->select(
                DB::raw('products.name as name'),
                DB::raw('sum(sale_details.total) as value'),
            )
            ->groupBy('products.name')
            ->orderBy('value', 'desc')
            ->take(8)
            ->get();


        // return $products;

        return response()->json($products);
    }

    public function Top_Products_Today()
    {

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        $products = SaleDetail::join('sales', 'sale_details.sale_id', '=', 'sales.id')
            ->join('products', 'sale_details.product_id', '=', 'products.id')
            ->whereBetween('sale_details.date', [
                Carbon::now()->startOfDay(),
                Carbon::now()->endOfDay(),
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->select(
                DB::raw('products.name as name'),
                DB::raw('sum(sale_details.total) as value'),
            )
            ->groupBy('products.name')
            ->orderBy('value', 'desc')
            ->take(8)
            ->get();


        // return $products;

        return response()->json($products);
    }

    //-------------------- General Report dashboard -------------\\

    public function report_dashboard()
    {
        $now = Carbon::now()->format('H:i:s');

        if (strtotime($now) >= strtotime('06:00:00'))
            $start_day_date = \Carbon\Carbon::today()->startOFDay()->addHours(6);
        else
            $start_day_date = \Carbon\Carbon::today()->startOFDay()->subDay()->addHours(6);

        $end_day_date = \Carbon\Carbon::parse($start_day_date)->addMinutes(1439);


        $Role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($Role->id)->inRole('record_view');

        // top selling product this month
        $products = SaleDetail::join('sales', 'sale_details.sale_id', '=', 'sales.id')
            ->join('products', 'sale_details.product_id', '=', 'products.id')
            ->join('units', 'products.unit_sale_id', '=', 'units.id')
            ->whereBetween('sale_details.date', [
                Carbon::now()->startOfMonth(),
                Carbon::now()->endOfMonth(),
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->select(
                DB::raw('products.name as name'),
                DB::raw('units.ShortName as unit_product'),
                DB::raw('count(*) as count'),
                DB::raw('sum(total) as total'),
                DB::raw('sum(quantity) as quantity'),
            )
            ->groupBy('products.name')
            ->orderBy('count', 'desc')
            ->take(5)
            ->get();

        // Stock Alerts
        $product_warehouse_data = product_warehouse::with('warehouse', 'product', 'productVariant')
            ->join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->whereRaw('qte <= stock_alert')
            ->where('product_warehouse.deleted_at', null)
            ->take('5')->get();

        $stock_alert = [];
        if ($product_warehouse_data->isNotEmpty()) {

            foreach ($product_warehouse_data as $product_warehouse) {
                if ($product_warehouse->qte <= $product_warehouse['product']->stock_alert) {
                    if ($product_warehouse->product_variant_id !== null) {
                        $item['code'] = variantCode($product_warehouse['productVariant'], $product_warehouse['product']->code);
                    } else {
                        $item['code'] = $product_warehouse['product']->code;
                    }
                    $item['quantity'] = $product_warehouse->qte;
                    $item['name'] = $product_warehouse['product']->name;
                    $item['warehouse'] = $product_warehouse['warehouse']->name;
                    $item['stock_alert'] = $product_warehouse['product']->stock_alert;
                    $stock_alert[] = $item;
                }
            }

        }

        //calcul profit
        $product_sale_data = Sale::join('sale_details', 'sales.id', '=', 'sale_details.sale_id')
            ->select(DB::raw('sale_details.product_id , sum(sale_details.quantity) as sold_qty , sum(sale_details.total) as sold_amount'))
            ->where('sales.deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->whereBetween('sales.date', [
                $start_day_date,
                $end_day_date,
            ])
            ->groupBy('sale_details.product_id')
            ->get();

        $product_revenue = 0;
        $product_cost = 0;
        $profit = 0;


        foreach ($product_sale_data as $key => $product_sale) {

            $product_purchase_data = PurchaseDetail::where('product_id', $product_sale->product_id)->get();

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale->sold_qty;
            $product_revenue += $product_sale->sold_amount;

            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->quantity;
                $purchased_amount += $product_purchase->total;
                if ($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->quantity;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    break;

                }
            }

            $product_cost += $purchased_amount;
        }

        /*For Sales Return*/
        $product_return_sale_data = SaleReturn::join('sale_return_details', 'sale_returns.id', '=', 'sale_return_details.sale_return_id')
            ->select(DB::raw('sale_return_details.product_id , sum(sale_return_details.quantity) as sold_qty , sum(sale_return_details.total) as sold_amount'))
            ->where('sale_returns.deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sale_returns.user_id', '=', Auth::user()->id);
                }
            })
            ->whereBetween('sale_returns.date', [
                $start_day_date,
                $end_day_date,
            ])
            ->groupBy('sale_return_details.product_id')
            ->get();
        $product_revenue_return = 0;
        $product_cost_return = 0;

        foreach ($product_return_sale_data as $key => $product_sale_return) {

            $product_purchase_data = PurchaseDetail::where('product_id', $product_sale_return->product_id)->get();

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale_return->sold_qty;
            $product_revenue_return += $product_sale_return->sold_amount;

            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->quantity;
                $purchased_amount += $product_purchase->total;
                if ($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->quantity;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    break;

                }
            }

            $product_cost_return += $purchased_amount;
        }


        /*End for Sales return*/

        $data['Amount_EXP'] = Expense::where('deleted_at', '=', null)
            ->whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(amount)  As sum'))
            ->first()->sum;

        $data['Amount_Take'] = Take::where('deleted_at', '=', null)
            ->whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(amount)  As sum'))
            ->first()->sum;

        $data['cash_additions'] = CashAddition::where('deleted_at', '=', null)
            ->where('status', CashAddition::STATUS_ACTIVE)
            ->whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'deduction' THEN -amount ELSE amount END), 0) as total")
            ->value('total');


        $data['today_sales'] = Sale::where('deleted_at', '=', null)
            //            ->where('date', \Carbon\Carbon::today())
            ->whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $data['return_sales'] = SaleReturn::where('deleted_at', '=', null)
            //            ->where('date', \Carbon\Carbon::today())
            ->whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $data['expenses'] = Expense::where('deleted_at', '=', null)
            //            ->where('date', \Carbon\Carbon::today())
            ->whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(amount)  As sum'))
            ->first()->sum;

        $data['takes'] = Take::where('deleted_at', '=', null)
            //            ->where('date', \Carbon\Carbon::today())
            ->whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(amount)  As sum'))
            ->first()->sum;

        $data['stocks'] = product_warehouse::get(DB::raw('SUM(qte)  As sum'))->first()->sum;

        $data['revenue'] = $data['today_sales'] - $data['return_sales'] - $data['Amount_EXP'] - $data['Amount_Take'];

        $data['today_purchases'] = Purchase::where('deleted_at', '=', null)
            //            ->where('date', \Carbon\Carbon::today())
            ->whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $data['purchases_return'] = PurchaseReturn::where('deleted_at', '=', null)
            //            ->where('date', \Carbon\Carbon::today())
            ->whereBetween('date', [
                $start_day_date,
                $end_day_date,
            ])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $data['profit'] = $data['revenue'] + $data['Amount_Take'] + $product_cost_return - $product_cost;
        // - $data['Amount_EXP'];

        $last_sales = [];

        //last sales
        $Sales = Sale::with('details', 'client', 'facture')->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        foreach ($Sales as $Sale) {

            $item_sale['Ref'] = $Sale['Ref'];
            $item_sale['statut'] = $Sale['statut'];
            $item_sale['client_name'] = $Sale['client']['name'];
            $item_sale['GrandTotal'] = $Sale['GrandTotal'];
            $item_sale['paid_amount'] = $Sale['paid_amount'];
            $item_sale['due'] = $Sale['GrandTotal'] - $Sale['paid_amount'];
            $item_sale['payment_status'] = $Sale['payment_statut'];

            $last_sales[] = $item_sale;
        }

        $last_purchases = [];


        //last purchases
        $Purchases = Purchase::with('facture', 'provider', 'warehouse', 'details.product.unitPurchase')->where('deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->orderBy('id', 'desc')
            ->take(5)
            ->get();

        foreach ($Purchases as $Purchase) {

            $item['date'] = $Purchase->date;
            $item['Ref'] = $Purchase->Ref;
            $item['warehouse_name'] = $Purchase['warehouse']->name;
            $item['statut'] = $Purchase->statut;
            $item['provider_id'] = $Purchase['provider']->id;
            $item['provider_name'] = $Purchase['provider']->name;
            $item['GrandTotal'] = number_format($Purchase->GrandTotal, 2, '.', '');
            $item['paid_amount'] = number_format($Purchase->paid_amount, 2, '.', '');
            $item['due'] = number_format($Purchase->GrandTotal - $Purchase->paid_amount, 2, '.', '');
            $item['payment_status'] = $Purchase->payment_statut;
            $last_purchases[] = $item;
        }

        return response()->json([
            'products' => $products,
            'stock_alert' => $stock_alert,
            'report' => $data,
            'last_sales' => $last_sales,
            'last_purchases' => $last_purchases,
        ]);

    }

    //----------------- Customers Report -----------------------\\

    public function Client_Report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);

        // How many items do you want to display.
        $perPage = (int) $request->get('limit', 10);
        $perPage = $perPage > 0 ? min($perPage, 100) : 10;
        $pageStart = max((int) \Request::get('page', 1), 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->get('SortField', 'id');
        $dir = $request->SortType == "none" ? 'desc' : $request->get('SortType', 'desc');
        $dir = strtolower($dir) === 'asc' ? 'asc' : 'desc';

        $data = array();

        $clients = Client::where('deleted_at', '=', null)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $clients->count();
        $clients = $clients->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        foreach ($clients as $client) {
            $item['total_sales'] = DB::table('sales')
                ->where('deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->count();

            $item['total_amount'] = DB::table('sales')
                ->where('deleted_at', '=', null)
                ->where('client_id', $client->id)
                ->sum('GrandTotal');

            $item['total_paid'] = DB::table('sales')
                ->leftjoin('payment_sales', 'sales.id', '=', 'payment_sales.sale_id')
                ->where('sales.deleted_at', '=', null)
                ->where('sales.client_id', $client->id)
                ->sum('payment_sales.montant');

            $item['due'] = $item['total_amount'] - $item['total_paid'];
            $item['name'] = $client->name;
            $item['phone'] = $client->phone;
            $item['code'] = $client->code;
            $item['id'] = $client->id;
            $data[] = $item;
        }

        return response()->json([
            'report' => $data,
            'totalRows' => $totalRows,
        ]);

    }

    //----------------- Customers Report By ID-----------------------\\

    public function Client_Report_detail(request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);

        $client = Client::where('deleted_at', '=', null)->findOrFail($id);

        $data['total_sales'] = DB::table('sales')->where('deleted_at', '=', null)->where('client_id', $id)->count();

        $data['total_amount'] = DB::table('sales')->where('deleted_at', '=', null)->where('client_id', $id)
            ->sum('GrandTotal');

        $data['total_paid'] = DB::table('sales')
            ->where('sales.deleted_at', '=', null)
            ->join('payment_sales', 'sales.id', '=', 'payment_sales.sale_id')
            ->where('payment_sales.deleted_at', '=', null)
            ->where('sales.client_id', $client->id)->sum('payment_sales.montant');

        $data['due'] = $data['total_amount'] - $data['total_paid'];

        return response()->json(['report' => $data]);
    }

    //----------------- Provider Report By ID-----------------------\\

    public function Provider_Report_detail(request $request, $id)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);

        $provider = Provider::where('deleted_at', '=', null)->findOrFail($id);

        $data['total_purchase'] = DB::table('purchases')->where('deleted_at', '=', null)->where('provider_id', $id)->count();

        $data['total_amount'] = DB::table('purchases')->where('deleted_at', '=', null)->where('provider_id', $id)
            ->sum('GrandTotal');

        $data['total_paid'] = DB::table('purchases')
            ->where('purchases.deleted_at', '=', null)
            ->join('payment_purchases', 'purchases.id', '=', 'payment_purchases.purchase_id')
            ->where('payment_purchases.deleted_at', '=', null)
            ->where('purchases.provider_id', $id)->sum('payment_purchases.montant');

        $data['due'] = $data['total_amount'] - $data['total_paid'];

        return response()->json(['report' => $data]);

    }

    //-------------------- Get Sales By Clients -------------\\

    public function Sales_Client(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $sales = Sale::where('deleted_at', '=', null)->with('client')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where('client_id', $request->id);

        $totalRows = $sales->count();
        $sales = $sales->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        $data = [];
        foreach ($sales as $sale) {
            $item['date'] = $sale->date;
            $item['Ref'] = $sale->Ref;
            $item['statut'] = $sale->statut;
            $item['GrandTotal'] = $sale->GrandTotal;
            $item['paid_amount'] = $sale->paid_amount;
            $item['due'] = $sale->GrandTotal - $sale->paid_amount;
            $item['payment_status'] = $sale->payment_statut;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'sales' => $data,
        ]);

    }

    //-------------------- Get Payments By Clients -------------\\

    public function Payments_Client(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $payments = DB::table('payment_sales')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('payment_sales.user_id', '=', Auth::user()->id);
                }
            })
            ->where('payment_sales.deleted_at', '=', null)
            ->join('sales', 'payment_sales.sale_id', '=', 'sales.id')
            ->where('sales.client_id', $request->id)
            ->select(
                'payment_sales.date',
                'payment_sales.Ref AS Ref',
                'sales.Ref AS Sale_Ref',
                'payment_sales.Reglement',
                'payment_sales.montant'
            );

        $totalRows = $payments->count();
        $payments = $payments->offset($offSet)
            ->limit($perPage)
            ->orderBy('payment_sales.id', 'desc')
            ->get();

        return response()->json([
            'payments' => $payments,
            'totalRows' => $totalRows,
        ]);

    }

    //-------------------- Get Quotations By Clients -------------\\

    public function Quotations_Client(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $Quotations = Quotation::where('deleted_at', '=', null)
            ->with('client')
            ->where('client_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            });
        $totalRows = $Quotations->count();
        $Quotations = $Quotations->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        return response()->json([
            'quotations' => $Quotations,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------------- Get Returns By Client -------------\\

    public function Returns_Client(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_customers', Client::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        //  Check If User Has Permission Show All Records
        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $SaleReturn = SaleReturn::where('deleted_at', '=', null)->with('client')
            ->where('client_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            });

        $totalRows = $SaleReturn->count();
        $SaleReturn = $SaleReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($SaleReturn as $Sale_Return) {
            $item['Ref'] = $Sale_Return->Ref;
            $item['statut'] = $Sale_Return->statut;
            $item['client_name'] = $Sale_Return['client']->name;
            $item['GrandTotal'] = $Sale_Return->GrandTotal;
            $item['paid_amount'] = $Sale_Return->paid_amount;
            $item['due'] = $Sale_Return->GrandTotal - $Sale_Return->paid_amount;
            $item['payment_status'] = $Sale_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'returns_customer' => $data,
        ]);
    }

    //------------- Show Report Purchases ----------\\
    public function Report_Purchases(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'ReportPurchases', Purchase::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->get('SortField', 'id');
        $dir = $request->SortType == "none" ? 'desc' : $request->get('SortType', 'desc');
        $dir = strtolower($dir) === 'asc' ? 'asc' : 'desc';

        $helpers = new helpers();
        // Filter fields With Params to retrieve
        $param = array(0 => 'like', 1 => 'like', 2 => '=', 3 => 'like');
        $columns = array(0 => 'Ref', 1 => 'statut', 2 => 'provider_id', 3 => 'payment_statut');
        $data = array();
        $total = 0;

        $Purchases = Purchase::select('purchases.*')
            ->with('facture', 'provider', 'warehouse', 'details.product.unitPurchase')
            ->join('providers', 'purchases.provider_id', '=', 'providers.id')
            ->where('purchases.deleted_at', '=', null);

        //  Check If User Has Permission Show All Records
        $Purchases = $helpers->Show_Records($Purchases);
        //Multiple Filter
        $Filtred = $helpers->filter($Purchases, $columns, $param, $request)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {

                    return $query->where('purchases.Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('purchases.statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('purchases.GrandTotal', $request->search)
                        ->orWhere('purchases.payment_statut', 'like', "$request->search")
                        ->orWhere('providers.name', 'LIKE', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('details.product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%")
                                    ->orWhere('code', 'LIKE', "%{$request->search}%");

                            });
                        });
                });
            });

        //start filter between date
        if ($request->date_from && $request->date_to)
            $Filtred = $Filtred->whereBetween('date', [$request->date_from, $request->date_to]);
        //end filter between dat

        $totalRows = $Filtred->count();
        $Purchases = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy('purchases.' . $order, $dir)
            ->get();

        foreach ($Purchases as $Purchase) {

            $item['id'] = $Purchase->id;
            $item['date'] = $Purchase->date;
            $item['Ref'] = $Purchase->Ref;
            $item['warehouse_name'] = $Purchase['warehouse']->name;
            $item['discount'] = $Purchase->discount;
            $item['shipping'] = $Purchase->shipping;
            $item['statut'] = $Purchase->statut;
            $item['provider_name'] = $Purchase['provider']->name;
            $item['provider_email'] = $Purchase['provider']->email;
            $item['provider_tele'] = $Purchase['provider']->phone;
            $item['provider_code'] = $Purchase['provider']->code;
            $item['provider_adr'] = $Purchase['provider']->adresse;
            $item['GrandTotal'] = $Purchase['GrandTotal'];
            $item['paid_amount'] = $Purchase['paid_amount'];
            $item['due'] = $Purchase['GrandTotal'] - $Purchase['paid_amount'];
            $item['payment_status'] = $Purchase['payment_statut'];

            //Add products columns
            $item['details'] = $Purchase->details;
            $details_data = [];
            foreach ($item['details'] as $detail) {

                //-------check if detail has purchase_unit_id Or Null
                if ($detail->purchase_unit_id !== null) {
                    $unit = Unit::where('id', $detail->purchase_unit_id)->first();
                } else {
                    $product_unit_purchase_id = Product::with('unitPurchase')
                        ->where('id', $detail->product_id)
                        ->first();
                    $unit = Unit::where('id', $product_unit_purchase_id['unitPurchase']->id)->first();
                }

                if ($detail->product_variant_id) {

                    $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                        ->where('id', $detail->product_variant_id)->first();

                    $detail_data['code'] = variantCode($productsVariants, $detail['product']['code']);

                } else {
                    $detail_data['code'] = $detail['product']['name'] . '-' . $detail['product']['code'];
                }

                $detail_data['quantity'] = $detail->quantity;
                $detail_data['total'] = $detail->total;
                $detail_data['name'] = $detail['product']['name'];
                $detail_data['cost'] = $detail->cost;
                $detail_data['unit_purchase'] = $unit->ShortName;

                if ($detail->discount_method == '2') {
                    $detail_data['DiscountNet'] = $detail->discount;
                } else {
                    $detail_data['DiscountNet'] = $detail->cost * $detail->discount / 100;
                }

                $tax_cost = $detail->TaxNet * (($detail->cost - $detail_data['DiscountNet']) / 100);
                $detail_data['Unit_cost'] = $detail->cost;
                $detail_data['discount'] = $detail->discount;

                if ($detail->tax_method == '1') {

                    $detail_data['Net_cost'] = $detail->cost - $detail_data['DiscountNet'];
                    $detail_data['taxe'] = $tax_cost;
                } else {
                    $detail_data['Net_cost'] = ($detail->cost - $detail_data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                    $detail_data['taxe'] = $detail->cost - $detail_data['Net_cost'] - $detail_data['DiscountNet'];
                }

                $details_data[] = $detail_data;
                //                $item['details'] = $detail_data;
            }
            $item['details'] = $details_data;
            //end Products columns

            $data[] = $item;
        }

        $suppliers = provider::where('deleted_at', '=', null)->get(['id', 'name']);
        return response()->json([
            'totalRows' => $totalRows,
            'purchases' => $data,
            'suppliers' => $suppliers,
        ]);
    }

    //------------- Show Report Items ----------\\
    public function Report_Items(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Item_report', Product::class);

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        $user_auth = Auth::user();

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType == "none" ? 'desc' : $request->SortType;

        $helpers = new helpers();
        // Filter fields With Params to retrieve
        $param = array(0 => 'like', 1 => 'like');
        $columns = array(0 => 'code', 1 => 'name');
        $data = array();
        $total = 0;

        $products = Product::query()
            ->where('deleted_at', '=', null);

        if (!$view_records) {
            $products->whereIn('products.id', function ($query) use ($user_auth) {
                $query->select('product_id')
                    ->from('sale_details')
                    ->join('sales', 'sale_details.sale_id', '=', 'sales.id')
                    ->where('sales.user_id', $user_auth->id)
                    ->where('sales.deleted_at', '=', null);
            });
        }

        //Multiple Filter
        $Filtred = $helpers->filter($products, $columns, $param, $request)
            // Search With Multiple Param
            ->when($request->filled('search'), function ($query) use ($request) {
                return $query->where(function ($query) use ($request) {
                    $query->where('products.code', 'LIKE', "%{$request->search}%")
                        ->orWhere('products.name', 'LIKE', "%{$request->search}%");
                });
            });

        $from = $request->date_from;
        $to = $request->date_to;
        $date_from = $from && $to ? $from : '1970-01-01T00:00';
        $date_to = $from && $to ? $to : Carbon::now()->endOfDay()->format('Y-m-d\TH:i');

        $cacheKey = 'report_items:' . md5(json_encode([
            'user_id' => $user_auth->id,
            'view_records' => $view_records,
            'page' => $pageStart,
            'limit' => $perPage,
            'sort_field' => $order,
            'sort_type' => $dir,
            'name' => $request->name,
            'date_from' => $date_from,
            'date_to' => $date_to,
            'search' => $request->search,
        ]));

        if ($cachedReport = Cache::get($cacheKey)) {
            return response()->json($cachedReport);
        }

        $productSortColumns = [
            'id' => 'products.id',
            'code' => 'products.code',
            'name' => 'products.name',
        ];

        $productSortColumn = $productSortColumns[$order] ?? 'products.id';
        $quantitySortColumns = ['old_qty', 'in_qty', 'out_qty_online', 'out_qty_offline', 'out_qty', 'end_qty', 'current_qty'];
        $needsQuantitySort = in_array($order, $quantitySortColumns);

        if ($needsQuantitySort) {
            $oldQtySub = DB::table('product_quantities as pq')
                ->select('pq.product_id', 'pq.qty')
                ->joinSub(
                    DB::table('product_quantities')
                        ->select(DB::raw('MAX(id) as id'), 'product_id')
                        ->where('deleted_at', '=', null)
                        ->where('created_at', '<', $date_from)
                        ->groupBy('product_id'),
                    'latest_pq',
                    function ($join) {
                        $join->on('pq.id', '=', 'latest_pq.id');
                    }
                );

            $purchaseQtySub = DB::table('purchase_details')
                ->select('product_id', DB::raw('SUM(quantity) as qty'))
                ->whereBetween('created_at', [$date_from, $date_to])
                ->groupBy('product_id');

            $purchaseReturnQtySub = DB::table('purchase_returns')
                ->join('purchase_return_details', 'purchase_returns.id', '=', 'purchase_return_details.purchase_return_id')
                ->select('purchase_return_details.product_id', DB::raw('SUM(purchase_return_details.quantity) as qty'))
                ->whereBetween('purchase_returns.date', [$date_from, $date_to])
                ->groupBy('purchase_return_details.product_id');

            $saleQtyBaseSub = DB::table('sale_details')
                ->select('sale_details.product_id', DB::raw('SUM(sale_details.quantity) as qty'))
                ->join('sales', 'sale_details.sale_id', '=', 'sales.id')
                ->whereBetween('sale_details.date', [$date_from, $date_to])
                ->where('sales.deleted_at', '=', null);

            if (!$view_records) {
                $saleQtyBaseSub->where('sales.user_id', $user_auth->id);
            }

            $saleQtyOnlineSub = (clone $saleQtyBaseSub)
                ->where('sales.type_sale', Sale::$Sale_TYPE_ONLINE)
                ->groupBy('sale_details.product_id');

            $saleQtyOfflineSub = (clone $saleQtyBaseSub)
                ->where('sales.type_sale', Sale::$Sale_TYPE_OFFLINE)
                ->groupBy('sale_details.product_id');

            $saleReturnQtyBaseSub = DB::table('sale_returns')
                ->join('sale_return_details', 'sale_returns.id', '=', 'sale_return_details.sale_return_id')
                ->select('sale_return_details.product_id', DB::raw('SUM(sale_return_details.quantity) as qty'))
                ->whereBetween('sale_returns.date', [$date_from, $date_to]);

            if (!$view_records) {
                $saleReturnQtyBaseSub->where('sale_returns.user_id', $user_auth->id);
            }

            $saleReturnQtyOnlineSub = (clone $saleReturnQtyBaseSub)
                ->where('sale_returns.type_sale', Sale::$Sale_TYPE_ONLINE)
                ->groupBy('sale_return_details.product_id');

            $saleReturnQtyOfflineSub = (clone $saleReturnQtyBaseSub)
                ->where('sale_returns.type_sale', Sale::$Sale_TYPE_OFFLINE)
                ->groupBy('sale_return_details.product_id');

            $currentQtySub = DB::table('product_warehouse')
                ->select('product_id', DB::raw('SUM(qte) as qty'))
                ->where('deleted_at', '=', null)
                ->groupBy('product_id');

            $Filtred->leftJoinSub($oldQtySub, 'old_qty_report', function ($join) {
                    $join->on('products.id', '=', 'old_qty_report.product_id');
                })
                ->leftJoinSub($purchaseQtySub, 'purchase_qty_report', function ($join) {
                    $join->on('products.id', '=', 'purchase_qty_report.product_id');
                })
                ->leftJoinSub($purchaseReturnQtySub, 'purchase_return_qty_report', function ($join) {
                    $join->on('products.id', '=', 'purchase_return_qty_report.product_id');
                })
                ->leftJoinSub($saleQtyOnlineSub, 'sale_online_qty_report', function ($join) {
                    $join->on('products.id', '=', 'sale_online_qty_report.product_id');
                })
                ->leftJoinSub($saleQtyOfflineSub, 'sale_offline_qty_report', function ($join) {
                    $join->on('products.id', '=', 'sale_offline_qty_report.product_id');
                })
                ->leftJoinSub($saleReturnQtyOnlineSub, 'sale_return_online_qty_report', function ($join) {
                    $join->on('products.id', '=', 'sale_return_online_qty_report.product_id');
                })
                ->leftJoinSub($saleReturnQtyOfflineSub, 'sale_return_offline_qty_report', function ($join) {
                    $join->on('products.id', '=', 'sale_return_offline_qty_report.product_id');
                })
                ->leftJoinSub($currentQtySub, 'current_qty_report', function ($join) {
                    $join->on('products.id', '=', 'current_qty_report.product_id');
                });

            $quantitySelect = [
                'old_qty' => 'COALESCE(old_qty_report.qty, 0)',
                'in_qty' => '(COALESCE(purchase_qty_report.qty, 0) + COALESCE(purchase_return_qty_report.qty, 0))',
                'out_qty_online' => '(COALESCE(sale_online_qty_report.qty, 0) + COALESCE(sale_return_online_qty_report.qty, 0))',
                'out_qty_offline' => '(COALESCE(sale_offline_qty_report.qty, 0) + COALESCE(sale_return_offline_qty_report.qty, 0))',
                'out_qty' => '(COALESCE(sale_online_qty_report.qty, 0) + COALESCE(sale_return_online_qty_report.qty, 0) + COALESCE(sale_offline_qty_report.qty, 0) + COALESCE(sale_return_offline_qty_report.qty, 0))',
                'end_qty' => '(COALESCE(old_qty_report.qty, 0) + COALESCE(purchase_qty_report.qty, 0) + COALESCE(purchase_return_qty_report.qty, 0) - COALESCE(sale_online_qty_report.qty, 0) - COALESCE(sale_return_online_qty_report.qty, 0) - COALESCE(sale_offline_qty_report.qty, 0) - COALESCE(sale_return_offline_qty_report.qty, 0))',
                'current_qty' => 'COALESCE(current_qty_report.qty, 0)',
            ][$order];

            $productSortColumn = DB::raw($quantitySelect);
        }

        $totalRows = (clone $Filtred)->count('products.id');

        $products = $Filtred
            ->select('products.id', 'products.code', 'products.name');

        if ($needsQuantitySort) {
            $products->orderByRaw($quantitySelect . ' ' . $dir);
        } else {
            $products->orderBy($productSortColumn, $dir);
        }

        $products = $products
            ->orderBy('products.id', 'asc')
            ->offset($offSet)
            ->limit($perPage)
            ->get();

        $product_ids = $products->pluck('id')->toArray();

        if (empty($product_ids)) {
            $payload = [
                'totalRows' => $totalRows,
                'items' => []
            ];

            Cache::put($cacheKey, $payload, now()->addSeconds(30));

            return response()->json($payload);
        }

        $old_qty_ids = DB::table('product_quantities')
            ->select(DB::raw('MAX(id) as id'), 'product_id')
            ->where('deleted_at', '=', null)
            ->whereIn('product_id', $product_ids)
            ->where('created_at', '<', $date_from)
            ->groupBy('product_id');

        $old_qty = DB::table('product_quantities')
            ->joinSub($old_qty_ids, 'latest_product_quantities', function ($join) {
                $join->on('product_quantities.id', '=', 'latest_product_quantities.id');
            })
            ->pluck('product_quantities.qty', 'product_quantities.product_id');

        $purchase_qty = DB::table('purchase_details')
            ->select('product_id', DB::raw('SUM(quantity) as qty'))
            ->whereIn('product_id', $product_ids)
            ->whereBetween('created_at', [$date_from, $date_to])
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        $purchase_return_qty = DB::table('purchase_returns')
            ->join('purchase_return_details', 'purchase_returns.id', '=', 'purchase_return_details.purchase_return_id')
            ->select('purchase_return_details.product_id', DB::raw('SUM(purchase_return_details.quantity) as qty'))
            ->whereIn('purchase_return_details.product_id', $product_ids)
            ->whereBetween('purchase_returns.date', [$date_from, $date_to])
            ->groupBy('purchase_return_details.product_id')
            ->pluck('qty', 'purchase_return_details.product_id');

        $sale_qty_base = DB::table('sale_details')
            ->select('sale_details.product_id', DB::raw('SUM(sale_details.quantity) as qty'))
            ->join('sales', 'sale_details.sale_id', '=', 'sales.id')
            ->whereIn('sale_details.product_id', $product_ids)
            ->whereBetween('sale_details.date', [$date_from, $date_to])
            ->where('sales.deleted_at', '=', null);

        if (!$view_records) {
            $sale_qty_base->where('sales.user_id', $user_auth->id);
        }

        $sale_qty_online = (clone $sale_qty_base)
            ->where('sales.type_sale', Sale::$Sale_TYPE_ONLINE)
            ->groupBy('sale_details.product_id')
            ->pluck('qty', 'sale_details.product_id');

        $sale_qty_offline = (clone $sale_qty_base)
            ->where('sales.type_sale', Sale::$Sale_TYPE_OFFLINE)
            ->groupBy('sale_details.product_id')
            ->pluck('qty', 'sale_details.product_id');

        $sale_return_qty_base = DB::table('sale_returns')
            ->join('sale_return_details', 'sale_returns.id', '=', 'sale_return_details.sale_return_id')
            ->select('sale_return_details.product_id', DB::raw('SUM(sale_return_details.quantity) as qty'))
            ->whereIn('sale_return_details.product_id', $product_ids)
            ->whereBetween('sale_returns.date', [$date_from, $date_to]);

        if (!$view_records) {
            $sale_return_qty_base->where('sale_returns.user_id', $user_auth->id);
        }

        $sale_return_qty_online = (clone $sale_return_qty_base)
            ->where('sale_returns.type_sale', Sale::$Sale_TYPE_ONLINE)
            ->groupBy('sale_return_details.product_id')
            ->pluck('qty', 'sale_return_details.product_id');

        $sale_return_qty_offline = (clone $sale_return_qty_base)
            ->where('sale_returns.type_sale', Sale::$Sale_TYPE_OFFLINE)
            ->groupBy('sale_return_details.product_id')
            ->pluck('qty', 'sale_return_details.product_id');

        $current_qty = DB::table('product_warehouse')
            ->select('product_id', DB::raw('SUM(qte) as qty'))
            ->whereIn('product_id', $product_ids)
            ->where('deleted_at', '=', null)
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        foreach ($products as $product) {

            $item['id'] = $product->id;
            $item['code'] = $product->code;
            $item['name'] = $product->name;
            $item['old_qty'] = (int) ($old_qty[$product->id] ?? 0);
            $item['in_qty'] = (float) (($purchase_qty[$product->id] ?? 0) + ($purchase_return_qty[$product->id] ?? 0));
            $item['out_qty_online'] = (float) (($sale_qty_online[$product->id] ?? 0) + ($sale_return_qty_online[$product->id] ?? 0));
            $item['out_qty_offline'] = (float) (($sale_qty_offline[$product->id] ?? 0) + ($sale_return_qty_offline[$product->id] ?? 0));
            $item['out_qty'] = (float) ($item['out_qty_online'] + $item['out_qty_offline']);
            $item['end_qty'] = $item['old_qty'] + $item['in_qty'] - $item['out_qty'];
            $item['current_qty'] = (float) ($current_qty[$product->id] ?? 0);
            //            if ($item['in_qty'] > 0 || $item['out_qty'] > 0)
            $data[] = $item;
        }

        if (!isset($productSortColumns[$order]) && !$needsQuantitySort) {
            if ($dir == "desc")
                $data = collect($data)->sortByDesc($order)->values()->toArray();
            else
                $data = collect($data)->sortBy($order)->values()->toArray();
        }

        $payload = [
            'totalRows' => $totalRows,
            'items' => $data
        ];

        Cache::put($cacheKey, $payload, now()->addSeconds(30));

        return response()->json($payload);
    }

    //------------- Cashiers Report -----------\\
    public function Report_Cashiers(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Reports_sales', Sale::class);

        $perPage = $request->limit ? (int) $request->limit : 10;
        $pageStart = \Request::get('page', 1);
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField ? $request->SortField : 'username';
        $dir = $request->SortType == "none" ? 'asc' : $request->SortType;

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        $date_from = $request->date_from;
        $date_to = $request->date_to;

        $salesSub = DB::table('sales')
            ->select(
                'user_id',
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('COALESCE(SUM(GrandTotal), 0) as sales_total'),
                DB::raw('COALESCE(SUM(discount), 0) as sales_discount')
            )
            ->whereNull('deleted_at');

        $returnsSub = DB::table('sale_returns')
            ->select(
                'user_id',
                DB::raw('COUNT(*) as returns_count'),
                DB::raw('COALESCE(SUM(GrandTotal), 0) as returns_total'),
                DB::raw('COALESCE(SUM(discount), 0) as returns_discount')
            )
            ->whereNull('deleted_at');

        $cashSalesSub = DB::table('payment_sales')
            ->join('sales', 'payment_sales.sale_id', '=', 'sales.id')
            ->select(
                'payment_sales.user_id',
                DB::raw('COALESCE(SUM(payment_sales.montant), 0) as cash_sales_total')
            )
            ->whereNull('payment_sales.deleted_at')
            ->whereNull('sales.deleted_at')
            ->where('payment_sales.Reglement', 'Cash');

        $cashAdditionsSub = DB::table('cash_additions')
            ->select(
                'user_id',
                DB::raw("COALESCE(SUM(CASE WHEN type = 'deduction' THEN -amount ELSE amount END), 0) as cash_additions_total"),
                // Deposits are already counted by their actual receipt/refund below.
                DB::raw("COALESCE(SUM(CASE WHEN reservation_deposit_id IS NOT NULL THEN 0 WHEN type = 'deduction' THEN -amount ELSE amount END), 0) as other_cash_total")
            )
            ->whereNull('deleted_at')
            ->where('status', CashAddition::STATUS_ACTIVE);

        $depositsReceivedSub = DB::table('reservation_deposits')
            ->select(
                'received_by as user_id',
                DB::raw('COALESCE(SUM(amount), 0) as deposits_received_total')
            )
            ->whereNull('deleted_at')
            ->whereIn('status', [ReservationDeposit::STATUS_ACTIVE, ReservationDeposit::STATUS_USED, ReservationDeposit::STATUS_REFUNDED]);

        $depositsRefundedSub = DB::table('reservation_deposits')
            ->select(
                'refunded_by as user_id',
                DB::raw('COALESCE(SUM(amount), 0) as deposits_refunded_total')
            )
            ->whereNull('deleted_at')
            ->where('status', ReservationDeposit::STATUS_REFUNDED)
            ->whereNotNull('refunded_by');

        $takesSub = DB::table('takes')
            ->select(
                'user_id',
                DB::raw('COALESCE(SUM(amount), 0) as takes_total')
            )
            ->whereNull('deleted_at');

        if ($date_from && $date_to) {
            $salesSub->whereBetween('date', [$date_from, $date_to]);
            $returnsSub->whereBetween('date', [$date_from, $date_to]);
            $cashSalesSub->whereBetween('payment_sales.date', [$date_from, $date_to]);
            $cashAdditionsSub->whereBetween('date', [$date_from, $date_to]);
            $depositsReceivedSub->whereBetween('paid_at', [$date_from, $date_to]);
            $depositsRefundedSub->whereBetween('refunded_at', [$date_from, $date_to]);
            $takesSub->whereBetween('date', [$date_from, $date_to]);
        }

        if (!$view_records) {
            $salesSub->where('user_id', Auth::user()->id);
            $returnsSub->where('user_id', Auth::user()->id);
            $cashSalesSub->where('payment_sales.user_id', Auth::user()->id);
            $cashAdditionsSub->where('user_id', Auth::user()->id);
            $depositsReceivedSub->where('received_by', Auth::user()->id);
            $depositsRefundedSub->where('refunded_by', Auth::user()->id);
            $takesSub->where('user_id', Auth::user()->id);
        }

        $salesSub->groupBy('user_id');
        $returnsSub->groupBy('user_id');
        $cashSalesSub->groupBy('payment_sales.user_id');
        $cashAdditionsSub->groupBy('user_id');
        $depositsReceivedSub->groupBy('received_by');
        $depositsRefundedSub->groupBy('refunded_by');
        $takesSub->groupBy('user_id');

        $query = User::query()
            ->select(
                'users.id',
                'users.username',
                'users.firstname',
                'users.lastname',
                DB::raw('COALESCE(cashier_sales.sales_count, 0) as sales_count'),
                DB::raw('COALESCE(cashier_sales.sales_total, 0) as sales_total'),
                DB::raw('COALESCE(cashier_returns.returns_count, 0) as returns_count'),
                DB::raw('COALESCE(cashier_returns.returns_total, 0) as returns_total'),
                DB::raw('COALESCE(cashier_cash_sales.cash_sales_total, 0) as cash_sales_total'),
                DB::raw('COALESCE(cashier_cash_additions.cash_additions_total, 0) as cash_additions_total'),
                DB::raw('COALESCE(cashier_deposits_received.deposits_received_total, 0) as deposits_received_total'),
                DB::raw('COALESCE(cashier_deposits_refunded.deposits_refunded_total, 0) as deposits_refunded_total'),
                DB::raw('COALESCE(cashier_takes.takes_total, 0) as takes_total'),
                DB::raw('COALESCE(cashier_sales.sales_discount, 0) as discounts_total'),
                DB::raw('(COALESCE(cashier_sales.sales_total, 0) - COALESCE(cashier_returns.returns_total, 0) - COALESCE(cashier_sales.sales_discount, 0)) as net_total'),
                DB::raw('(COALESCE(cashier_cash_sales.cash_sales_total, 0) + COALESCE(cashier_cash_additions.other_cash_total, 0) + COALESCE(cashier_deposits_received.deposits_received_total, 0) - COALESCE(cashier_deposits_refunded.deposits_refunded_total, 0) - COALESCE(cashier_takes.takes_total, 0)) as expected_cash_total')
            )
            ->leftJoinSub($salesSub, 'cashier_sales', function ($join) {
                $join->on('users.id', '=', 'cashier_sales.user_id');
            })
            ->leftJoinSub($returnsSub, 'cashier_returns', function ($join) {
                $join->on('users.id', '=', 'cashier_returns.user_id');
            })
            ->leftJoinSub($cashSalesSub, 'cashier_cash_sales', function ($join) {
                $join->on('users.id', '=', 'cashier_cash_sales.user_id');
            })
            ->leftJoinSub($cashAdditionsSub, 'cashier_cash_additions', function ($join) {
                $join->on('users.id', '=', 'cashier_cash_additions.user_id');
            })
            ->leftJoinSub($depositsReceivedSub, 'cashier_deposits_received', function ($join) {
                $join->on('users.id', '=', 'cashier_deposits_received.user_id');
            })
            ->leftJoinSub($depositsRefundedSub, 'cashier_deposits_refunded', function ($join) {
                $join->on('users.id', '=', 'cashier_deposits_refunded.user_id');
            })
            ->leftJoinSub($takesSub, 'cashier_takes', function ($join) {
                $join->on('users.id', '=', 'cashier_takes.user_id');
            })
            ->whereNull('users.deleted_at');

        if (!$view_records) {
            $query->where('users.id', Auth::user()->id);
        }

        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($query) use ($search) {
                $query->where('users.username', 'LIKE', "%{$search}%")
                    ->orWhere('users.firstname', 'LIKE', "%{$search}%")
                    ->orWhere('users.lastname', 'LIKE', "%{$search}%");
            });
        }

        $query->where(function ($query) {
            $query->whereNotNull('cashier_sales.user_id')
                ->orWhereNotNull('cashier_returns.user_id')
                ->orWhereNotNull('cashier_cash_additions.user_id')
                ->orWhereNotNull('cashier_deposits_received.user_id')
                ->orWhereNotNull('cashier_deposits_refunded.user_id')
                ->orWhereNotNull('cashier_takes.user_id');
        });

        $sortable = [
            'username' => 'users.username',
            'sales_count' => 'sales_count',
            'sales_total' => 'sales_total',
            'returns_count' => 'returns_count',
            'returns_total' => 'returns_total',
            'cash_sales_total' => 'cash_sales_total',
            'cash_additions_total' => 'cash_additions_total',
            'deposits_received_total' => 'deposits_received_total',
            'deposits_refunded_total' => 'deposits_refunded_total',
            'takes_total' => 'takes_total',
            'expected_cash_total' => 'expected_cash_total',
            'discounts_total' => 'discounts_total',
            'net_total' => 'net_total',
        ];

        $totalRows = $query->count();
        $rows = $query
            ->orderBy($sortable[$order] ?? 'users.username', $dir)
            ->offset($offSet)
            ->limit($perPage)
            ->get();

        $data = [];
        foreach ($rows as $row) {
            $data[] = [
                'id' => $row->id,
                'cashier_name' => trim($row->firstname . ' ' . $row->lastname) ?: $row->username,
                'username' => $row->username,
                'sales_count' => (int) $row->sales_count,
                'sales_total' => number_format((float) $row->sales_total, 2, '.', ''),
                'returns_count' => (int) $row->returns_count,
                'returns_total' => number_format((float) $row->returns_total, 2, '.', ''),
                'cash_sales_total' => number_format((float) $row->cash_sales_total, 2, '.', ''),
                'cash_additions_total' => number_format((float) $row->cash_additions_total, 2, '.', ''),
                'deposits_received_total' => number_format((float) $row->deposits_received_total, 2, '.', ''),
                'deposits_refunded_total' => number_format((float) $row->deposits_refunded_total, 2, '.', ''),
                'takes_total' => number_format((float) $row->takes_total, 2, '.', ''),
                'discounts_total' => number_format((float) $row->discounts_total, 2, '.', ''),
                'net_total' => number_format((float) $row->net_total, 2, '.', ''),
                'expected_cash_total' => number_format((float) $row->expected_cash_total, 2, '.', ''),
            ];
        }

        return response()->json([
            'cashiers' => $data,
            'totalRows' => $totalRows,
        ]);
    }

    //------------- Online Cashiers Report -----------\\
    public function Report_Online_Cashiers(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Reports_online', Sale::class);

        $onlineEmployeeNames = [
            'هدى قاسم',
            'بتول ابو سمري',
            'ليان عفانة',
            'مي عربي',
            'ياسمين ورني',
            'سميرة الخطيب',
            'دانا أبو فارة',
        ];

        $onlineEmployeeNames = OnlineEmployee::activeNames();

        $perPage = $request->limit ? (int) $request->limit : 10;
        $pageStart = \Request::get('page', 1);
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField ? $request->SortField : 'cashier_name';
        $dir = $request->SortType == "none" ? 'asc' : $request->SortType;

        $date_from = $request->date_from;
        $date_to = $request->date_to;

        $salesEmployeeExpression = "COALESCE(NULLIF(sales.online_employee_name, ''), NULLIF(TRIM(CONCAT(COALESCE(users.firstname, ''), ' ', COALESCE(users.lastname, ''))), ''), users.username)";
        $returnsEmployeeExpression = "COALESCE(NULLIF(sale_returns.online_employee_name, ''), NULLIF(TRIM(CONCAT(COALESCE(users.firstname, ''), ' ', COALESCE(users.lastname, ''))), ''), users.username)";

        $salesSub = DB::table('sales')
            ->leftJoin('users', 'users.id', '=', 'sales.user_id')
            ->select(
                DB::raw($salesEmployeeExpression . ' as online_employee_name'),
                DB::raw('COUNT(*) as sales_count'),
                DB::raw('COALESCE(SUM(GrandTotal), 0) as sales_total'),
                DB::raw('COALESCE(SUM(discount), 0) as sales_discount')
            )
            ->whereNull('sales.deleted_at')
            ->whereNotNull('sales.online_employee_name')
            ->where('sales.online_employee_name', '<>', '');

        $returnsSub = DB::table('sale_returns')
            ->leftJoin('users', 'users.id', '=', 'sale_returns.user_id')
            ->select(
                DB::raw($returnsEmployeeExpression . ' as online_employee_name'),
                DB::raw('COUNT(*) as returns_count'),
                DB::raw('COALESCE(SUM(GrandTotal), 0) as returns_total'),
                DB::raw('COALESCE(SUM(discount), 0) as returns_discount')
            )
            ->whereNull('sale_returns.deleted_at')
            ->whereNotNull('sale_returns.online_employee_name')
            ->where('sale_returns.online_employee_name', '<>', '');

        if ($date_from && $date_to) {
            $salesSub->whereBetween('sales.date', [$date_from, $date_to]);
            $returnsSub->whereBetween('sale_returns.date', [$date_from, $date_to]);
        }

        $sales = $salesSub->groupBy(DB::raw($salesEmployeeExpression))->get()->keyBy('online_employee_name');
        $returns = $returnsSub->groupBy(DB::raw($returnsEmployeeExpression))->get()->keyBy('online_employee_name');

        $employeeNames = collect($onlineEmployeeNames)
            ->merge($sales->keys())
            ->merge($returns->keys())
            ->unique()
            ->values();

        $rows = $employeeNames->map(function ($name) use ($sales, $returns) {
            $sale = $sales->get($name);
            $return = $returns->get($name);
            $salesTotal = (float) ($sale->sales_total ?? 0);
            $returnsTotal = (float) ($return->returns_total ?? 0);
            $discountTotal = (float) ($sale->sales_discount ?? 0);

            return [
                'cashier_name' => $name,
                'username' => $name,
                'sales_count' => (int) ($sale->sales_count ?? 0),
                'sales_total' => number_format($salesTotal, 2, '.', ''),
                'returns_count' => (int) ($return->returns_count ?? 0),
                'returns_total' => number_format($returnsTotal, 2, '.', ''),
                'discounts_total' => number_format($discountTotal, 2, '.', ''),
                'net_total' => number_format($salesTotal - $returnsTotal - $discountTotal, 2, '.', ''),
            ];
        })->filter(function ($row) use ($request) {
            if (!$request->filled('search')) {
                return true;
            }

            return stripos($row['cashier_name'], trim($request->search)) !== false;
        });

        $sortable = [
            'cashier_name',
            'username',
            'sales_count',
            'sales_total',
            'returns_count',
            'returns_total',
            'discounts_total',
            'net_total',
        ];

        if (in_array($order, $sortable)) {
            $rows = $dir === 'desc' ? $rows->sortByDesc($order) : $rows->sortBy($order);
        }

        $totalRows = $rows->count();
        $data = $rows->values()->slice($offSet, $perPage)->values();

        return response()->json([
            'cashiers' => $data,
            'totalRows' => $totalRows,
        ]);
    }

    //------------- Show Report SALES -----------\\
    public function Report_Sales(request $request)
    {
        $this->authorizeForUser($request->user('api'), 'Reports_sales', Sale::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType == "none" ? 'desc' : $request->SortType;

        $helpers = new helpers();
        // Filter fields With Params to retrieve
        $param = array(0 => 'like', 1 => 'like', 2 => '=', 3 => 'like');
        $columns = array(0 => 'Ref', 1 => 'statut', 2 => 'client_id', 3 => 'payment_statut');
        $data = array();

        $Sales = Sale::select('sales.*')
            ->with('facture', 'client', 'warehouse', 'details.product.unitPurchase')
            ->join('clients', 'sales.client_id', '=', 'clients.id')
            ->where('sales.deleted_at', '=', null);

        //  Check If User Has Permission Show All Records
        $Sales = $helpers->Show_Records($Sales);
        //Multiple Filter
        $Filtred = $helpers->filter($Sales, $columns, $param, $request)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('sales.Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('sales.statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('sales.GrandTotal', $request->search)
                        ->orWhere('sales.payment_statut', 'like', "$request->search")
                        ->orWhere('clients.name', 'LIKE', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('details.product', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%")
                                    ->orWhere('code', 'LIKE', "%{$request->search}%");

                            });
                        });
                });
            });

        //start filter between date
        if ($request->date_from && $request->date_to)
            $Filtred = $Filtred->whereBetween('date', [$request->date_from, $request->date_to]);
        //end filter between dat

        $totalRows = $Filtred->count();
        $Sales = $Filtred->offset($offSet)
            ->limit($perPage)
            ->orderBy('sales.' . $order, $dir)
            ->get();

        foreach ($Sales as $Sale) {

            $item['id'] = $Sale['id'];
            $item['date'] = $Sale['date'];
            $item['Ref'] = $Sale['Ref'];
            $item['statut'] = $Sale['statut'];
            $item['discount'] = $Sale['discount'];
            $item['shipping'] = $Sale['shipping'];
            $item['warehouse_name'] = $Sale['warehouse']['name'];
            $item['client_name'] = $Sale['client']['name'];
            $item['client_email'] = $Sale['client']['email'];
            $item['client_tele'] = $Sale['client']['phone'];
            $item['client_code'] = $Sale['client']['code'];
            $item['client_adr'] = $Sale['client']['adresse'];
            $item['GrandTotal'] = $Sale['GrandTotal'];
            $item['paid_amount'] = $Sale['paid_amount'];
            $item['due'] = $Sale['GrandTotal'] - $Sale['paid_amount'];
            $item['payment_status'] = $Sale['payment_statut'];

            //Add products columns
            $item['details'] = $Sale->details;
            $details_data = [];
            foreach ($item['details'] as $detail) {

                //-------check if detail has purchase_unit_id Or Null
                if ($detail->purchase_unit_id !== null) {
                    $unit = Unit::where('id', $detail->purchase_unit_id)->first();
                } else {
                    $product_unit_purchase_id = Product::with('unitPurchase')
                        ->where('id', $detail->product_id)
                        ->first();
                    $unit = Unit::where('id', $product_unit_purchase_id['unitPurchase']->id)->first();
                }

                if ($detail->product_variant_id) {

                    $productsVariants = ProductVariant::where('product_id', $detail->product_id)
                        ->where('id', $detail->product_variant_id)->first();

                    $detail_data['code'] = variantCode($productsVariants, $detail['product']['code']);

                } else {
                    $detail_data['code'] = $detail['product']['name'] . '-' . $detail['product']['code'];
                }

                $detail_data['quantity'] = $detail->quantity;
                $detail_data['total'] = $detail->total;
                $detail_data['name'] = $detail['product']['name'];
                $detail_data['cost'] = $detail->cost;
                $detail_data['unit_purchase'] = $unit->ShortName;

                if ($detail->discount_method == '2') {
                    $detail_data['DiscountNet'] = $detail->discount;
                } else {
                    $detail_data['DiscountNet'] = $detail->cost * $detail->discount / 100;
                }

                $tax_cost = $detail->TaxNet * (($detail->cost - $detail_data['DiscountNet']) / 100);
                $detail_data['Unit_cost'] = $detail->cost;
                $detail_data['discount'] = $detail->discount;

                if ($detail->tax_method == '1') {

                    $detail_data['Net_cost'] = $detail->cost - $detail_data['DiscountNet'];
                    $detail_data['taxe'] = $tax_cost;
                } else {
                    $detail_data['Net_cost'] = ($detail->cost - $detail_data['DiscountNet']) / (($detail->TaxNet / 100) + 1);
                    $detail_data['taxe'] = $detail->cost - $detail_data['Net_cost'] - $detail_data['DiscountNet'];
                }

                $details_data[] = $detail_data;
                //                $item['details'] = $detail_data;
            }
            $item['details'] = $details_data;
            //end Products columns

            $data[] = $item;
        }

        $customers = client::where('deleted_at', '=', null)->get(['id', 'name']);
        return response()->json(['totalRows' => $totalRows, 'sales' => $data, 'customers' => $customers]);
    }

    //----------------- Providers Report -----------------------\\
    public function Providers_Report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField;
        $dir = $request->SortType == "none" ? 'desc' : $request->SortType;

        $data = array();

        $providers = Provider::where('deleted_at', '=', null)
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%")
                        ->orWhere('code', 'LIKE', "%{$request->search}%")
                        ->orWhere('phone', 'LIKE', "%{$request->search}%");
                });
            });

        $totalRows = $providers->count();
        $providers = $providers->offset($offSet)
            ->limit($perPage)
            ->orderBy($order, $dir)
            ->get();

        foreach ($providers as $provider) {
            $item['total_purchase'] = DB::table('purchases')
                ->where('deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->count();

            $item['total_amount'] = DB::table('purchases')
                ->where('deleted_at', '=', null)
                ->where('provider_id', $provider->id)
                ->sum('GrandTotal');

            $item['total_paid'] = DB::table('purchases')
                ->leftjoin('payment_purchases', 'purchases.id', '=', 'payment_purchases.purchase_id')
                ->where('purchases.provider_id', $provider->id)
                ->where('purchases.deleted_at', '=', null)
                ->sum('payment_purchases.montant');

            $item['due'] = $item['total_amount'] - $item['total_paid'];
            $item['name'] = $provider->name;
            $item['phone'] = $provider->phone;
            $item['code'] = $provider->code;
            $item['id'] = $provider->id;
            $data[] = $item;
        }

        return response()->json([
            'report' => $data,
            'totalRows' => $totalRows,
        ]);

    }

    //-------------------- Get Purchases By Provider -------------\\
    public function Purchases_Provider(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $purchases = Purchase::where('deleted_at', '=', null)
            ->with('provider')
            ->where('provider_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            });

        $totalRows = $purchases->count();
        $purchases = $purchases->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($purchases as $purchase) {
            $item['Ref'] = $purchase->Ref;
            $item['statut'] = $purchase->statut;
            $item['GrandTotal'] = $purchase->GrandTotal;
            $item['paid_amount'] = $purchase->paid_amount;
            $item['due'] = $purchase->GrandTotal - $purchase->paid_amount;
            $item['payment_status'] = $purchase->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'purchases' => $data,
        ]);

    }

    //-------------------- Get Payments By Provider -------------\\
    public function Payments_Provider(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $payments = DB::table('payment_purchases')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where('payment_purchases.deleted_at', '=', null)
            ->join('purchases', 'payment_purchases.purchase_id', '=', 'purchases.id')
            ->where('purchases.provider_id', $request->id)
            ->select(
                'payment_purchases.date',
                'payment_purchases.Ref AS Ref',
                'purchases.Ref AS purchase_Ref',
                'payment_purchases.Reglement',
                'payment_purchases.montant'
            );

        $totalRows = $payments->count();
        $payments = $payments->offset($offSet)
            ->limit($perPage)
            ->orderBy('payment_purchases.id', 'desc')
            ->get();

        return response()->json([
            'payments' => $payments,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------------- Get Returns By Providers -------------\\

    public function Returns_Provider(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $PurchaseReturn = PurchaseReturn::where('deleted_at', '=', null)
            ->with('provider')
            ->where('provider_id', $request->id)
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            });

        $totalRows = $PurchaseReturn->count();
        $PurchaseReturn = $PurchaseReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($PurchaseReturn as $Purchase_Return) {
            $item['Ref'] = $Purchase_Return->Ref;
            $item['statut'] = $Purchase_Return->statut;
            $item['provider_name'] = $Purchase_Return['provider']->name;
            $item['GrandTotal'] = $Purchase_Return->GrandTotal;
            $item['paid_amount'] = $Purchase_Return->paid_amount;
            $item['due'] = $Purchase_Return->GrandTotal - $Purchase_Return->paid_amount;
            $item['payment_status'] = $Purchase_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'returns_supplier' => $data,
        ]);

    }

    //-------------------- Top 5 Suppliers -------------\\

    public function ToProviders(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_suppliers', Provider::class);

        $results = DB::table('purchases')->where('purchases.deleted_at', '=', null)
            ->join('providers', 'purchases.provider_id', '=', 'providers.id')
            ->select(DB::raw('providers.name'), DB::raw('count(*) as count'))
            ->groupBy('providers.name')
            ->orderBy('count', 'desc')
            ->take(5)
            ->get();

        $data = [];
        $providers = [];
        foreach ($results as $result) {
            $providers[] = $result->name;
            $data[] = $result->count;
        }
        $data[] = 0;
        return response()->json(['providers' => $providers, 'data' => $data]);
    }

    //----------------- Warehouse Report By ID-----------------------\\

    public function Warehouse_Report(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);

        $data['sales'] = Sale::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })->count();

        $data['purchases'] = Purchase::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })->count();

        $data['ReturnPurchase'] = PurchaseReturn::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })->count();

        $data['ReturnSale'] = SaleReturn::where('deleted_at', '=', null)
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })->count();

        $warehouses = Warehouse::where('deleted_at', '=', null)->get(['id', 'name']);

        return response()->json([
            'data' => $data,
            'warehouses' => $warehouses,
        ], 200);

    }

    //-------------------- Get Sales By Warehouse -------------\\

    public function Sales_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = [];

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $sales = Sale::where('deleted_at', '=', null)->with('client')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            // Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('GrandTotal', $request->search)
                        ->orWhere('payment_statut', 'like', "$request->search")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $sales->count();
        $sales = $sales->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($sales as $sale) {
            $item['date'] = $sale->date;
            $item['Ref'] = $sale->Ref;
            $item['client_name'] = $sale['client']->name;
            $item['statut'] = $sale->statut;
            $item['GrandTotal'] = $sale->GrandTotal;
            $item['paid_amount'] = $sale->paid_amount;
            $item['due'] = $sale->GrandTotal - $sale->paid_amount;
            $item['payment_status'] = $sale->payment_statut;

            $data[] = $item;
        }
        return response()->json([
            'totalRows' => $totalRows,
            'sales' => $data,
        ]);

    }

    //-------------------- Get Quotations By Warehouse -------------\\

    public function Quotations_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = [];

        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $Quotations = Quotation::where('deleted_at', '=', null)
            ->with('client')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('GrandTotal', $request->search)
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });
        $totalRows = $Quotations->count();
        $Quotations = $Quotations->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($Quotations as $Quotation) {
            $item['date'] = $Quotation->date;
            $item['Ref'] = $Quotation->Ref;
            $item['client_name'] = $Quotation['client']->name;
            $item['statut'] = $Quotation->statut;
            $item['GrandTotal'] = $Quotation->GrandTotal;

            $data[] = $item;
        }

        return response()->json([
            'quotations' => $data,
            'totalRows' => $totalRows,
        ]);
    }

    //-------------------- Get Returns Sale By Warehouse -------------\\

    public function Returns_Sale_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        //  Check If User Has Permission Show All Records
        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $SaleReturn = SaleReturn::where('deleted_at', '=', null)
            ->with('client')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('GrandTotal', $request->search)
                        ->orWhere('payment_statut', 'like', "$request->search")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('client', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $SaleReturn->count();
        $SaleReturn = $SaleReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($SaleReturn as $Sale_Return) {
            $item['Ref'] = $Sale_Return->Ref;
            $item['statut'] = $Sale_Return->statut;
            $item['client_name'] = $Sale_Return['client']->name;
            $item['GrandTotal'] = $Sale_Return->GrandTotal;
            $item['paid_amount'] = $Sale_Return->paid_amount;
            $item['due'] = $Sale_Return->GrandTotal - $Sale_Return->paid_amount;
            $item['payment_status'] = $Sale_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'returns_sale' => $data,
        ]);
    }

    //-------------------- Get Returns Purchase By Warehouse -------------\\

    public function Returns_Purchase_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        //  Check If User Has Permission Show All Records
        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $PurchaseReturn = PurchaseReturn::where('deleted_at', '=', null)
            ->with('provider')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('statut', 'LIKE', "%{$request->search}%")
                        ->orWhere('GrandTotal', $request->search)
                        ->orWhere('payment_statut', 'like', "$request->search")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('provider', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $PurchaseReturn->count();
        $PurchaseReturn = $PurchaseReturn->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($PurchaseReturn as $Purchase_Return) {
            $item['Ref'] = $Purchase_Return->Ref;
            $item['statut'] = $Purchase_Return->statut;
            $item['provider_name'] = $Purchase_Return['provider']->name;
            $item['GrandTotal'] = $Purchase_Return->GrandTotal;
            $item['paid_amount'] = $Purchase_Return->paid_amount;
            $item['due'] = $Purchase_Return->GrandTotal - $Purchase_Return->paid_amount;
            $item['payment_status'] = $Purchase_Return->payment_statut;

            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'returns_purchase' => $data,
        ]);
    }

    //-------------------- Get Expenses By Warehouse -------------\\

    public function Expenses_Warehouse(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);
        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();

        //  Check If User Has Permission Show All Records
        $Role = Auth::user()->roles()->first();
        $ShowRecord = Role::findOrFail($Role->id)->inRole('record_view');

        $Expenses = Expense::where('deleted_at', '=', null)
            ->with('expense_category')
            ->where(function ($query) use ($ShowRecord) {
                if (!$ShowRecord) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('warehouse_id'), function ($query) use ($request) {
                    return $query->where('warehouse_id', $request->warehouse_id);
                });
            })
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('Ref', 'LIKE', "%{$request->search}%")
                        ->orWhere('date', 'LIKE', "%{$request->search}%")
                        ->orWhere('details', 'LIKE', "%{$request->search}%")
                        ->orWhere(function ($query) use ($request) {
                            return $query->whereHas('expense_category', function ($q) use ($request) {
                                $q->where('name', 'LIKE', "%{$request->search}%");
                            });
                        });
                });
            });

        $totalRows = $Expenses->count();
        $Expenses = $Expenses->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();

        foreach ($Expenses as $Expense) {

            $item['date'] = $Expense->date;
            $item['Ref'] = $Expense->Ref;
            $item['details'] = $Expense->details;
            $item['amount'] = $Expense->amount;
            $item['category_name'] = $Expense['expense_category']->name;
            $data[] = $item;
        }

        return response()->json([
            'totalRows' => $totalRows,
            'expenses' => $data,
        ]);
    }

    //----------------- Warhouse Count Stock -----------------------\\

    public function Warhouse_Count_Stock(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);

        $stock_count = product_warehouse::join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->join('warehouses', 'product_warehouse.warehouse_id', '=', 'warehouses.id')
            ->where('product_warehouse.deleted_at', '=', null)
            ->select(
                DB::raw("count(DISTINCT products.id) as value"),
                DB::raw("warehouses.name as name"),
                DB::raw('(IFNULL(SUM(qte),0)) AS value1'),
            )
            ->where('qte', '>', 0)
            ->groupBy('warehouses.name')
            ->get();

        $stock_value = product_warehouse::join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->join('warehouses', 'product_warehouse.warehouse_id', '=', 'warehouses.id')
            ->where('product_warehouse.deleted_at', '=', null)
            ->select(
                DB::raw("SUM(products.price) as price"),
                DB::raw("SUM(products.cost) as cost"),
                DB::raw("warehouses.name as name"),
            )
            ->where('qte', '>', 0)
            ->groupBy('warehouses.name')
            ->get();

        $data = [];
        foreach ($stock_value as $key => $value) {
            $item['name'] = $value->name;
            $item['value'] = $value->price;
            $item['value1'] = $value->cost;
            // $item['value2'] = $value->price - $value->cost;
            $data[] = $item;
        }

        $warehouses = Warehouse::where('deleted_at', '=', null)->pluck('name');

        return response()->json([
            'stock_count' => $stock_count,
            'stock_value' => $data,
            'warehouses' => $warehouses,
        ]);

    }

    //----------------- Products Count Stock -----------------------\\

    public function Products_Count_Stock(Request $request)
    {
        $this->authorizeForUser($request->user('api'), 'WarehouseStock', Product::class);

        // How many items do you want to display.
        $perPage = $request->limit;
        $pageStart = \Request::get('page', 1);
        // Start displaying items from this number;
        $offSet = ($pageStart * $perPage) - $perPage;
        $data = array();


        $products = Product::with('unit', 'category', 'sub_category', 'sub_sub_category', 'brand')
            ->where('deleted_at', '=', null)
            //Search With Multiple Param
            ->where(function ($query) use ($request) {
                return $query->when($request->filled('search'), function ($query) use ($request) {
                    return $query->where('name', 'LIKE', "%{$request->search}%");
                });
            });

        $warehouses = Warehouse::where('deleted_at', '=', null)->get();

        $totalRows = $products->count();
        $products = $products->offset($offSet)
            ->limit($perPage)
            ->orderBy('id', 'desc')
            ->get();


        foreach ($products as $pro) {
            $Product = Product::where('deleted_at', '=', null)->find($pro->id);
            $item['id'] = $Product->id;
            $item['code'] = $Product->code;
            $item['Type_barcode'] = $Product->Type_barcode;
            $item['name'] = $Product->name;
            $item['category'] = $Product['category']->name;
            $item['brand'] = $Product['brand'] ? $Product['brand']->name : 'N/D';
            $item['unit'] = $Product['unit']->ShortName;
            $item['price'] = $Product->price;
            $item['cost'] = $Product->cost;
            $item['stock_alert'] = $Product->stock_alert;
            $item['taxe'] = $Product->TaxNet;
            $item['tax_method'] = $Product->tax_method = 1 ? 'Exclusive' : 'Inclusive';
            if ($Product->is_variant) {
                $item['is_variant'] = 'yes';
                $productsVariants = ProductVariant::where('product_id', $pro->id)
                    ->where('deleted_at', null)
                    ->get();
                foreach ($productsVariants as $variant) {
                    $item['ProductVariant'][] = $variant->name;

                    foreach ($warehouses as $warehouse) {
                        $product_warehouse = DB::table('product_warehouse')
                            ->where('product_id', $pro->id)
                            ->where('deleted_at', '=', null)
                            ->where('warehouse_id', $warehouse->id)
                            ->where('product_variant_id', $variant->id)
                            ->select(DB::raw('SUM(product_warehouse.qte) AS sum'))
                            ->first();

                        $war_var['mag'] = $warehouse->name;
                        $war_var['variant'] = $variant->name;
                        $war_var['qte'] = $product_warehouse->sum;
                        $item['CountQTY_variants'][] = $war_var;
                    }

                }
            } else {
                $item['is_variant'] = 'no';
                $item['CountQTY_variants'] = [];
            }
            $item['CountQTY'] = [];
            $war['date'] = '2021-10-08';
            $war['name'] = $Product->name;
            $war['cost'] = $Product->cost;
            $war['price'] = $Product->price;
            $war['mag'] = "";
            $war['qte'] = 0;


            foreach ($warehouses as $warehouse) {
                $product_warehouse_data = DB::table('product_warehouse')
                    ->where('deleted_at', '=', null)
                    ->where('product_id', $pro->id)
                    ->where('warehouse_id', $warehouse->id)
                    ->select(DB::raw('SUM(product_warehouse.qte) AS sum'))
                    ->first();

                $war['mag'] = $warehouse->name;
                $war['qte'] += $product_warehouse_data->sum;

            }
            $war['total'] = $war['cost'] * $war['qte'];
            $item['CountQTY'] = $war;
            $data[] = $item['CountQTY'];

        }
        return response()->json([
            'totalRows' => $totalRows,
            'products' => $data,
            'calculateCurrentTotalCostProducts' => calculateCurrentTotalCostProducts(),
        ]);

    }

    //-------------- Count  Product Quantity Alerts ---------------\\

    public function count_quantity_alert(request $request)
    {

        $products_alerts = product_warehouse::join('products', 'product_warehouse.product_id', '=', 'products.id')
            ->whereRaw('qte <= stock_alert')
            ->count();

        return response()->json($products_alerts);
    }

    //-----------------Profit And Loss ---------------------------\\

    public function ProfitAndLoss(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_profit', Client::class);

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        //        dd($request->from, $request->to);

        $from = Carbon::createFromDate($request->from)->startOfDay();
        $to = Carbon::createFromDate($request->to)->endOfDay();

        $data = [];

        $item['sales'] = Sale::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $sales_discount_order = Sale::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(discount) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();


        $item['purchases'] = Purchase::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $item['returns_sales'] = SaleReturn::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $item['returns_purchases'] = PurchaseReturn::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $item['paiement_sales'] = PaymentSale::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['PaymentSaleReturns'] = PaymentSaleReturns::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['PaymentPurchaseReturns'] = PaymentPurchaseReturns::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['paiement_purchases'] = PaymentPurchase::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['expenses'] = Expense::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(amount) AS sum')
            )->first();

        $item['takes'] = Take::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(amount) AS sum')
            )->first();

        $item['return_sales'] = SaleReturn::where('deleted_at', '=', null)
            ->whereBetween('date', array($from, $to))
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $item['today_purchases'] = Purchase::where('deleted_at', '=', null)
            ->whereBetween('date', array($from, $to))
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $item['purchases_return'] = PurchaseReturn::where('deleted_at', '=', null)
            ->whereBetween('date', array($from, $to))
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;


        //calcul profit
        $product_sale_data = Sale::join('sale_details', 'sales.id', '=', 'sale_details.sale_id')
            ->select(DB::raw('sale_details.product_id , sum(sale_details.quantity) as sold_qty , sum(sale_details.total) as sold_amount, sum(sale_details.extra_discount) as extra_discount, sum(sale_details.extra_discount_dynamic) as extra_discount_dynamic,sum(sale_details.discount) as discount'))
            ->where('sales.deleted_at', '=', null)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->whereBetween('sales.date', array($from, $to))
            ->groupBy('sale_details.product_id')
            ->get();

        $product_revenue = 0;
        $product_cost = 0;
        $product_cost = 0;
        $profit = 0;
        $sales_discount = 0;


        foreach ($product_sale_data as $key => $product_sale) {

            $product_purchase_data = PurchaseDetail::where('product_id', $product_sale->product_id)->get();

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale->sold_qty;
            $product_revenue += $product_sale->sold_amount;

            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->quantity;
                $purchased_amount += $product_purchase->total;
                if ($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->quantity;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    break;

                }
            }

            $product_cost += $purchased_amount;

            //for calc discount sales
            $sales_discount += $product_sale->extra_discount + $product_sale->extra_discount_dynamic + $product_sale->discount;
        }


        $item['revenue'] = $item['sales']['sum'] - $item['return_sales'] - $item['expenses']['sum'] - $item['takes']['sum'];
        $item['profit'] = $item['revenue'] + $item['takes']['sum'] - $product_cost;
        // - $item['expenses']['sum'];
        $item['payment_received'] = $item['paiement_sales']['sum'] + $item['PaymentPurchaseReturns']['sum'];
        $item['payment_sent'] = $item['paiement_purchases']['sum'] + $item['PaymentSaleReturns']['sum'] + $item['expenses']['sum'];
        $item['paiement_net'] = $item['payment_received'] - $item['payment_sent'];

        $item['sales_discount'] = $sales_discount_order['sum'] + $sales_discount;//for order and items details
        $item['purchases_discount'] = 0;

        return response()->json(['data' => $item]);
    }

    //-----------------IncomeListReport ---------------------------\\
    public function IncomeListReport(request $request)
    {

        $this->authorizeForUser($request->user('api'), 'Reports_profit', Client::class);

        return response()->json(['data' => $this->buildIncomeList($request)]);
    }

    //-----------------Dashboard cards (same numbers as IncomeListReport) ---------------------------\\
    public function DashboardIncomeCards(request $request)
    {
        $user = Auth::user();
        $isAdmin = $user->hasAdminFeatureAccess();
        $permissions = $user->roles()->first()->permissions->pluck('name');
        $can = function ($permission) use ($isAdmin, $permissions) {
            return $isAdmin || $permissions->contains($permission);
        };

        $cards = [
            'net_sales' => 'home_card_sales',
            'return_sales' => 'home_card_return_sales',
            'purchases_return' => 'home_card_return_purchases',
            'revenue' => 'home_card_revenue',
            'net_purchases' => 'home_card_purchases',
            'end_capital' => 'home_card_end_capital',
            'expenses' => 'home_card_expenses',
            'takes' => 'home_card_takes',
            'cash_additions' => 'home_card_cash_additions',
            'net_profit' => 'home_card_profit',
        ];

        $allowed = array_filter($cards, $can);
        if (empty($allowed)) {
            return response()->json(['data' => []]);
        }

        $item = $this->buildIncomeList($request);

        $values = [
            'net_sales' => $item['net_sales'],
            'return_sales' => $item['return_sales'],
            'purchases_return' => $item['purchases_return'],
            'revenue' => $item['revenue'],
            'net_purchases' => $item['net_purchases'],
            'end_capital' => $item['end_capital'],
            'expenses' => $item['expenses']['sum'],
            'takes' => $item['takes']['sum'],
            'cash_additions' => $item['cash_additions']['sum'],
            'net_profit' => $item['net_profit'],
        ];

        return response()->json(['data' => array_intersect_key($values, $allowed)]);
    }

    private function buildIncomeList(request $request)
    {
        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        if (!$request->has('filter')) {
            $from = Carbon::createFromDate($request->from)->startOfDay();
            $to = Carbon::createFromDate($request->to)->endOfDay();
        } else {
            $from = Carbon::createFromDate($request->from)->startOfDay();
            $to = Carbon::createFromDate($request->to)->endOfDay();
        }

        $data = [];
        $type_sale = $request->input('type_sale');
        if ($type_sale == "all")
            $type_sale = "";

        // Without record_view a user only counts the records they made
        $ownRecords = function ($query) use ($view_records) {
            if (!$view_records) {
                $query->where('user_id', '=', Auth::user()->id);
            }
        };

        $item['sales'] = Sale::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->where($ownRecords)
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $sales_discount_order = Sale::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->where($ownRecords)
            ->select(
                DB::raw('SUM(discount) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();


        $item['purchases'] = Purchase::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $item['returns_sales'] = SaleReturn::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $item['returns_purchases'] = PurchaseReturn::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )
            ->first();

        $item['paiement_sales'] = PaymentSale::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )
            ->first();

        $item['PaymentSaleReturns'] = PaymentSaleReturns::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['PaymentPurchaseReturns'] = PaymentPurchaseReturns::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['paiement_purchases'] = PaymentPurchase::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['expenses'] = Expense::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->where($ownRecords)
            ->select(
                DB::raw('SUM(amount) AS sum')
            )->first();

        $item['takes'] = Take::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->where($ownRecords)
            ->select(
                DB::raw('SUM(amount) AS sum')
            )->first();

        $cash_additions = CashAddition::where('deleted_at', '=', null)
            ->where('status', CashAddition::STATUS_ACTIVE)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->whereBetween('date', array($from, $to));

        $item['cash_additions'] = $cash_additions->select(
            DB::raw("SUM(CASE WHEN type = 'deduction' THEN -amount ELSE amount END) AS sum"),
            DB::raw("count(*) as nmbr")
        )->first();


        $item['return_sales'] = SaleReturn::where('deleted_at', '=', null)
            ->whereBetween('date', array($from, $to))
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $item['today_purchases'] = Purchase::where('deleted_at', '=', null)
            ->whereBetween('date', array($from, $to))
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $item['purchases_return'] = PurchaseReturn::where('deleted_at', '=', null)
            ->whereBetween('date', array($from, $to))
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;


        //calcul profit
        $product_sale_data = Sale::join('sale_details', 'sales.id', '=', 'sale_details.sale_id')
            ->select(DB::raw('sale_details.product_id , sum(sale_details.quantity) as sold_qty , sum(sale_details.total) as sold_amount, sum(sale_details.extra_discount) as extra_discount, sum(sale_details.extra_discount_dynamic) as extra_discount_dynamic,sum(sale_details.discount) as discount'))
            ->where('sales.deleted_at', '=', null)
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->whereBetween('sales.date', array($from, $to))
            ->groupBy('sale_details.product_id')
            ->get();

        $product_revenue = 0;
        $product_cost = 0;
        $product_cost = 0;
        $profit = 0;
        $sales_discount = 0;


        foreach ($product_sale_data as $key => $product_sale) {

            $product_purchase_data = PurchaseDetail::where('product_id', $product_sale->product_id)->get();

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale->sold_qty;
            $product_revenue += $product_sale->sold_amount;

            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->quantity;
                $purchased_amount += $product_purchase->total;
                if ($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->quantity;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    break;

                }
            }

            $product_cost += $purchased_amount;

            //for calc discount sales
            $sales_discount += $product_sale->extra_discount + $product_sale->extra_discount_dynamic + $product_sale->discount;
        }


        /*For Sales Return*/
        $product_return_sale_data = SaleReturn::join('sale_return_details', 'sale_returns.id', '=', 'sale_return_details.sale_return_id')
            ->select(DB::raw('sale_return_details.product_id , sum(sale_return_details.quantity) as sold_qty , sum(sale_return_details.total) as sold_amount'))
            ->where('sale_returns.deleted_at', '=', null)
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sale_returns.user_id', '=', Auth::user()->id);
                }
            })
            ->whereBetween('sale_returns.date', [
                $from,
                $to,
            ])
            ->groupBy('sale_return_details.product_id')
            ->get();
        $product_revenue_return = 0;
        $product_cost_return = 0;

        foreach ($product_return_sale_data as $key => $product_sale_return) {

            $product_purchase_data = PurchaseDetail::where('product_id', $product_sale_return->product_id)->get();

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale_return->sold_qty;
            $product_revenue_return += $product_sale_return->sold_amount;

            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->quantity;
                $purchased_amount += $product_purchase->total;
                if ($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->quantity;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    break;

                }
            }

            $product_cost_return += $purchased_amount;
        }

        /*End for Sales return*/

        $item['sales_discount'] = $sales_discount_order['sum'] + $sales_discount;//for order and items details
        $item['purchases_discount'] = 0;

        $item['revenue'] = $item['sales']['sum'] - $item['return_sales'] - $item['expenses']['sum'] - $item['takes']['sum'];

        // - $item['expenses']['sum'];
        $item['payment_received'] = $item['paiement_sales']['sum'] + $item['PaymentPurchaseReturns']['sum'];
        $item['payment_sent'] = $item['paiement_purchases']['sum'] + $item['PaymentSaleReturns']['sum'] + $item['expenses']['sum'];
        $item['paiement_net'] = $item['payment_received'] - $item['payment_sent'];


        $item['sales_before_discount'] = round($item['sales']['sum'] + $item['sales_discount'], 2);
        $item['sales_discount'] = round($item['sales_discount'], 2);
        $item['net_sales'] = round($item['sales_before_discount'] - $item['sales_discount'] - $item['return_sales'], 2);//$item['sales']['sum'] after discount

        $item['purchases_before_discount'] = round($item['purchases']['sum'] + $item['purchases_discount'], 2);
        $item['purchases_discount'] = round($item['purchases_discount'], 2);
        $item['net_purchases'] = round($item['purchases_before_discount'] - $item['purchases_discount'] - $item['purchases_return'], 2);

        $item['cost_of_goods_sold'] = round($product_cost - $product_cost_return, 2);
        $item['cogs'] = $item['cost_of_goods_sold'];

        $item['start_capital'] = round(getCostProducts($from), 2);
        $item['end_capital'] = round($item['start_capital'] + $item['net_purchases'] - $item['cost_of_goods_sold'], 2);

        $item['profit'] = round($item['net_sales'] - $item['cost_of_goods_sold'], 2);
        $item['net_profit'] = round($item['profit'] - $item['expenses']['sum'], 2);


        /* start info message*/
        $item['footer_card']['expenses'] = "مجموع المصروف";
        $item['footer_card']['takes'] = "مجموع الماخوذ";
        $item['footer_card']['cash_additions'] = "صافي حركات الكاش";
        $item['footer_card']['cost_of_goods_sold'] = "تكلفة البضاعة المباعة = تكلفة المنتجات (" . number_format($product_cost, 2) . ") - تكلفة مردود المبيعات (" . number_format($product_cost_return, 2) . ")";

        $item['footer_card']['profit'] = "الربح الإجمالي = صافي المبيعات (" . number_format($item['net_sales'], 2) . ") - تكلفة البضاعة المباعة (" . number_format($item['cost_of_goods_sold'], 2) . ")";
        $item['footer_card']['net_profit'] = "الربح المبدئي (" . number_format($item['profit'], 2) . ") - المصاريف (" . number_format((float) $item['expenses']['sum'], 2) . ")";

        $item['footer_card']['sales'] = "مجموع كامل المبيعات";
        $item['footer_card']['returns_sales'] = "مجموع كامل مردود المبيعات";
        $item['footer_card']['sales_discount'] = "مجموع كامل خصم المبيعات";
        $item['footer_card']['net_sales'] = "المبيعات - مردود المبيعات - خصم المبيعات ";


        $item['footer_card']['purchases'] = "مجموع المشتريات";
        $item['footer_card']['returns_purchases'] = "مجموع مردود المشتريات";
        $item['footer_card']['purchases_discount'] = "مجموع خصم المشتريات";
        $item['footer_card']['net_purchases'] = "المشتريات - خصم المشتريات - مردود المشتريات";

        $item['footer_card']['start_capital'] = "رأس المال في بداية المدة";
        $item['footer_card']['end_capital'] = "نهاية رأس المال = بداية رأس المال + صافي المشتريات - تكلفة البضاعة المباعة";
        /* end info message*/


        return $item;
    }

    //-----------------IncomeListPDFReport ---------------------------\\
    public function IncomeListPDFReport(request $request)
    {

        //        $this->authorizeForUser($request->user('api'), 'Reports_profit', Client::class);

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        if ($request->from && $request->to) {
            $from = Carbon::createFromDate($request->from)->startOfDay();
            $to = Carbon::createFromDate($request->to)->endOfDay();
        } else {

            $from = Carbon::today()->startOfDay();
            $to = Carbon::today()->endOfDay();
        }


        $data = [];
        $type_sale = $request->input('type_sale');
        if ($type_sale == "all")
            $type_sale = "";

        $item['sales'] = Sale::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $sales_discount_order = Sale::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->select(
                DB::raw('SUM(discount) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();


        $item['purchases'] = Purchase::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $item['returns_sales'] = SaleReturn::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )->first();

        $item['returns_purchases'] = PurchaseReturn::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(GrandTotal) AS sum'),
                DB::raw("count(*) as nmbr")
            )
            ->first();

        $item['paiement_sales'] = PaymentSale::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )
            ->first();

        $item['PaymentSaleReturns'] = PaymentSaleReturns::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['PaymentPurchaseReturns'] = PaymentPurchaseReturns::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['paiement_purchases'] = PaymentPurchase::whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(montant) AS sum')
            )->first();

        $item['expenses'] = Expense::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(amount) AS sum')
            )->first();

        $item['takes'] = Take::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
            ->select(
                DB::raw('SUM(amount) AS sum')
            )->first();

        $cash_additions = CashAddition::where('deleted_at', '=', null)
            ->where('status', CashAddition::STATUS_ACTIVE)
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            });

        if ($request->from && $request->to) {
            $cash_additions->whereBetween('date', array($from, $to));
        }

        $item['cash_additions'] = $cash_additions->select(
            DB::raw("SUM(CASE WHEN type = 'deduction' THEN -amount ELSE amount END) AS sum"),
            DB::raw("count(*) as nmbr")
        )->first();


        $item['return_sales'] = SaleReturn::where('deleted_at', '=', null)
            ->whereBetween('date', array($from, $to))
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $item['today_purchases'] = Purchase::where('deleted_at', '=', null)
            ->whereBetween('date', array($from, $to))
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;

        $item['purchases_return'] = PurchaseReturn::where('deleted_at', '=', null)
            ->whereBetween('date', array($from, $to))
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('user_id', '=', Auth::user()->id);
                }
            })
            ->get(DB::raw('SUM(GrandTotal)  As sum'))
            ->first()->sum;


        //calcul profit
        $product_sale_data = Sale::join('sale_details', 'sales.id', '=', 'sale_details.sale_id')
            ->select(DB::raw('sale_details.product_id , sum(sale_details.quantity) as sold_qty , sum(sale_details.total) as sold_amount, sum(sale_details.extra_discount) as extra_discount, sum(sale_details.extra_discount_dynamic) as extra_discount_dynamic,sum(sale_details.discount) as discount'))
            ->where('sales.deleted_at', '=', null)
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sales.user_id', '=', Auth::user()->id);
                }
            })
            ->whereBetween('sales.date', array($from, $to))
            ->groupBy('sale_details.product_id')
            ->get();

        $product_revenue = 0;
        $product_cost = 0;
        $product_cost = 0;
        $profit = 0;
        $sales_discount = 0;


        foreach ($product_sale_data as $key => $product_sale) {

            $product_purchase_data = PurchaseDetail::where('product_id', $product_sale->product_id)->get();

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale->sold_qty;
            $product_revenue += $product_sale->sold_amount;

            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->quantity;
                $purchased_amount += $product_purchase->total;
                if ($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->quantity;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    break;

                }
            }

            $product_cost += $purchased_amount;

            //for calc discount sales
            $sales_discount += $product_sale->extra_discount + $product_sale->extra_discount_dynamic + $product_sale->discount;
        }


        /*For Sales Return*/
        $product_return_sale_data = SaleReturn::join('sale_return_details', 'sale_returns.id', '=', 'sale_return_details.sale_return_id')
            ->select(DB::raw('sale_return_details.product_id , sum(sale_return_details.quantity) as sold_qty , sum(sale_return_details.total) as sold_amount'))
            ->where('sale_returns.deleted_at', '=', null)
            ->whereIn('type_sale', $type_sale ? [$type_sale] : [Sale::$Sale_TYPE_ONLINE, Sale::$Sale_TYPE_OFFLINE])
            ->where(function ($query) use ($view_records) {
                if (!$view_records) {
                    return $query->where('sale_returns.user_id', '=', Auth::user()->id);
                }
            })
            ->whereBetween('sale_returns.date', [
                $from,
                $to,
            ])
            ->groupBy('sale_return_details.product_id')
            ->get();

        $product_revenue_return = 0;
        $product_cost_return = 0;

        foreach ($product_return_sale_data as $key => $product_sale_return) {

            $product_purchase_data = PurchaseDetail::where('product_id', $product_sale_return->product_id)->get();

            $purchased_qty = 0;
            $purchased_amount = 0;
            $sold_qty = $product_sale_return->sold_qty;
            $product_revenue_return += $product_sale_return->sold_amount;

            foreach ($product_purchase_data as $key => $product_purchase) {
                $purchased_qty += $product_purchase->quantity;
                $purchased_amount += $product_purchase->total;
                if ($purchased_qty >= $sold_qty) {
                    $qty_diff = $purchased_qty - $sold_qty;
                    $unit_cost = $product_purchase->total / $product_purchase->quantity;
                    $purchased_amount -= ($qty_diff * $unit_cost);
                    break;

                }
            }

            $product_cost_return += $purchased_amount;
        }

        /*End for Sales return*/

        $item['sales_discount'] = $sales_discount_order['sum'] + $sales_discount;//for order and items details
        $item['purchases_discount'] = 0;

        $item['revenue'] = $item['sales']['sum'] - $item['return_sales'] - $item['expenses']['sum'] - $item['takes']['sum'];

        // - $item['expenses']['sum'];
        $item['payment_received'] = $item['paiement_sales']['sum'] + $item['PaymentPurchaseReturns']['sum'];
        $item['payment_sent'] = $item['paiement_purchases']['sum'] + $item['PaymentSaleReturns']['sum'] + $item['expenses']['sum'];
        $item['paiement_net'] = $item['payment_received'] - $item['payment_sent'];


        $item['sales_before_discount'] = round($item['sales']['sum'] + $item['sales_discount'], 2);
        $item['sales_discount'] = round($item['sales_discount'], 2);
        $item['net_sales'] = round($item['sales_before_discount'] - $item['sales_discount'] - $item['return_sales'], 2);//$item['sales']['sum'] after discount

        $item['purchases_before_discount'] = round($item['purchases']['sum'] + $item['purchases_discount'], 2);
        $item['purchases_discount'] = round($item['purchases_discount'], 2);
        $item['net_purchases'] = round($item['purchases_before_discount'] - $item['purchases_discount'] - $item['purchases_return'], 2);

        $item['cost_of_goods_sold'] = round($product_cost - $product_cost_return, 2);
        $item['cogs'] = $item['cost_of_goods_sold'];

        $item['start_capital'] = round(getCostProducts($from), 2);
        $item['end_capital'] = round($item['start_capital'] + $item['net_purchases'] - $item['cost_of_goods_sold'], 2);

        $item['profit'] = round($item['net_sales'] - $item['cost_of_goods_sold'], 2);
        $item['net_profit'] = round($item['profit'] - $item['expenses']['sum'], 2);


        /* start info message*/
        $item['footer_card']['expenses'] = "مجموع المصروف";
        $item['footer_card']['takes'] = "مجموع الماخوذ";
        $item['footer_card']['cost_of_goods_sold'] = "تكلفة البضاعة المباعة = تكلفة المنتجات (" . number_format($product_cost, 2) . ") - تكلفة مردود المبيعات (" . number_format($product_cost_return, 2) . ")";

        $item['footer_card']['profit'] = "الربح الإجمالي = صافي المبيعات (" . number_format($item['net_sales'], 2) . ") - تكلفة البضاعة المباعة (" . number_format($item['cost_of_goods_sold'], 2) . ")";
        $item['footer_card']['net_profit'] = "الربح المبدئي (" . number_format($item['profit'], 2) . ") - المصاريف (" . number_format($item['expenses']['sum'], 2) . ")";

        $item['footer_card']['sales'] = "مجموع كامل المبيعات";
        $item['footer_card']['returns_sales'] = "مجموع كامل مردود المبيعات";
        $item['footer_card']['sales_discount'] = "مجموع كامل خصم المبيعات";
        $item['footer_card']['net_sales'] = "المبيعات - مردود المبيعات - خصم المبيعات ";


        $item['footer_card']['purchases'] = "مجموع المشتريات";
        $item['footer_card']['returns_purchases'] = "مجموع مردود المشتريات";
        $item['footer_card']['purchases_discount'] = "مجموع خصم المشتريات";
        $item['footer_card']['net_purchases'] = "المشتريات - خصم المشتريات - مردود المشتريات";

        $item['footer_card']['start_capital'] = "رأس المال في بداية المدة";
        $item['footer_card']['end_capital'] = "نهاية رأس المال = بداية رأس المال + صافي المشتريات - تكلفة البضاعة المباعة";
        /* end info message*/

        $helpers = new helpers();
        $settings = Setting::where('deleted_at', '=', null)->first();
        $symbol = $helpers->Get_Currency_Code();

        $pdf = \PDF::loadView('pdf.income_list_pdf', [
            'symbol' => $symbol,
            'setting' => $settings,
            'item' => $item,
            'from' => $from,
            'to' => $to,
        ]);
        return view('pdf.income_list_pdf', [
            'symbol' => $symbol,
            'setting' => $settings,
            'item' => $item,
            'from' => $from,
            'to' => $to,
        ]);
        //        return $pdf->stream('income_list.pdf');
        return $pdf->download('income_list.pdf');


    }


    //-------------------- Fomrmat units -------------\\
    public function formatSizeUnits($bytes)
    {
        if ($bytes >= 1073741824) {
            $bytes = number_format($bytes / 1073741824, 2) . ' GB';
        } elseif ($bytes >= 1048576) {
            $bytes = number_format($bytes / 1048576, 2) . ' MB';
        } elseif ($bytes >= 1024) {
            $bytes = number_format($bytes / 1024, 2) . ' KB';
        } elseif ($bytes > 1) {
            $bytes = $bytes . ' bytes';
        } elseif ($bytes == 1) {
            $bytes = $bytes . ' byte';
        } else {
            $bytes = '0 bytes';
        }

        return $bytes;
    }

    //-------------------- Backup Databse -------------\\

    public function GetBackup(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'backup', User::class);

        $data = [];
        $id = 0;
        foreach (glob(storage_path() . '/app/private/database-backups/*') as $filename) {
            if (filesize($filename) <= 0) {
                @unlink($filename);
                continue;
            }

            $item['id'] = $id += 1;
            $item['date'] = basename($filename);
            $size = $this->formatSizeUnits(filesize($filename));
            $item['size'] = $size;

            $data[] = $item;
        }
        $totalRows = sizeof($data);

        return response()->json([
            'backups' => $data,
            'totalRows' => $totalRows,
        ]);

    }

    //-------------------- Generate Databse -------------\\

    public function GenerateBackup(Request $request)
    {

        $this->authorizeForUser($request->user('api'), 'backup', User::class);

        $exitCode = Artisan::call('database:backup');

        if ($exitCode !== 0) {
            return response()->json([
                'message' => trim(Artisan::output()) ?: 'Database backup failed. Please check storage/logs/laravel.log.',
            ], 500);
        }

        return response()->json('Generate complete success');
    }

    //-------------------- Download Databse -------------\\

    public function DownloadBackup(Request $request, $name)
    {

        $this->authorizeForUser($request->user('api'), 'backup', User::class);

        $path = storage_path() . '/app/private/database-backups/' . basename($name);
        if (file_exists($path)) {
            return response()->download($path);
        }
        return response()->noContent();
    }

    //-------------------- Delete Databse -------------\\

    public function DeleteBackup(Request $request, $name)
    {

        $this->authorizeForUser($request->user('api'), 'backup', User::class);

        foreach (glob(storage_path() . '/app/private/database-backups/*') as $filename) {
            $path = storage_path() . '/app/private/database-backups/' . basename($name);
            if (file_exists($path)) {
                @unlink($path);
            }
        }
    }


    //-----------------calculateProfitLossBetweenDates ---------------------------\\

    public function calculateProfitLossBetweenDates($from_date, $to_date, $num_days = 6)
    {
        DB::enableQueryLog(); // Enable query log

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');
        //        dd($request->from, $request->to);
        try {
            //            $from = Carbon::createFromDate($from_date);
//            $to = Carbon::createFromDate($to_date);
            $from = $from_date;
            $to = $to_date;

            $data = [];

            $item['sales'] = Sale::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
                ->select(
                    DB::raw('SUM(GrandTotal) AS sum'),
                    DB::raw("count(*) as nmbr")
                )->first();


            $item['expenses'] = Expense::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
                ->select(
                    DB::raw('SUM(amount) AS sum')
                )->first();

            $item['takes'] = Take::where('deleted_at', '=', null)->whereBetween('date', array($from, $to))
                ->select(
                    DB::raw('SUM(amount) AS sum')
                )->first();


            $item['return_sales'] = SaleReturn::where('deleted_at', '=', null)
                ->whereBetween('date', array($from, $to))
                ->where(function ($query) use ($view_records) {
                    if (!$view_records) {
                        return $query->where('user_id', '=', Auth::user()->id);
                    }
                })
                ->get(DB::raw('SUM(GrandTotal)  As sum'))
                ->first()->sum;


            //calcul profit
            $product_sale_data = Sale::join('sale_details', 'sales.id', '=', 'sale_details.sale_id')
                ->select(DB::raw('sale_details.product_id , sum(sale_details.quantity) as sold_qty , sum(sale_details.total) as sold_amount, sum(sale_details.extra_discount) as extra_discount, sum(sale_details.extra_discount_dynamic) as extra_discount_dynamic,sum(sale_details.discount) as discount'))
                ->where('sales.deleted_at', '=', null)
                ->where(function ($query) use ($view_records) {
                    if (!$view_records) {
                        return $query->where('sales.user_id', '=', Auth::user()->id);
                    }
                })
                ->whereBetween('sales.date', array($from, $to))
                ->groupBy('sale_details.product_id')
                ->get();

            $product_revenue = 0;
            $product_cost = 0;
            $product_cost = 0;
            $profit = 0;
            $sales_discount = 0;


            foreach ($product_sale_data as $key => $product_sale) {

                $product_purchase_data = PurchaseDetail::where('product_id', $product_sale->product_id)->get();

                $purchased_qty = 0;
                $purchased_amount = 0;
                $sold_qty = $product_sale->sold_qty;
                $product_revenue += $product_sale->sold_amount;

                foreach ($product_purchase_data as $key => $product_purchase) {
                    $purchased_qty += $product_purchase->quantity;
                    $purchased_amount += $product_purchase->total;
                    if ($purchased_qty >= $sold_qty) {
                        $qty_diff = $purchased_qty - $sold_qty;
                        $unit_cost = $product_purchase->total / $product_purchase->quantity;
                        $purchased_amount -= ($qty_diff * $unit_cost);
                        break;

                    }
                }

                $product_cost += $purchased_amount;

                //for calc discount sales
                $sales_discount += $product_sale->extra_discount + $product_sale->extra_discount_dynamic + $product_sale->discount;
            }
            //            if ($num_days == 0)
//                dd($item);
            $item['revenue'] = $item['sales']['sum'] - $item['return_sales'] - $item['expenses']['sum'] - $item['takes']['sum'];
            $item['profit'] = $item['revenue'] + $item['takes']['sum'] - $product_cost;
            //        // - $item['expenses']['sum'];
//        $item['payment_received'] = $item['paiement_sales']['sum'] + $item['PaymentPurchaseReturns']['sum'];
//        $item['payment_sent'] = $item['paiement_purchases']['sum'] + $item['PaymentSaleReturns']['sum'] + $item['expenses']['sum'];
//        $item['paiement_net'] = $item['payment_received'] - $item['payment_sent'];
//
//        $item['sales_discount'] = $sales_discount_order['sum'] + $sales_discount;//for order and items details
//        $item['purchases_discount'] = 0;
            // Log::debug('DatabaseQyeru:', DB::getQueryLog());
        } catch (\Exception $exception) {
            // Log::debug('DatabaseQyeruEx:', DB::getQueryLog());
            Log::info(json_encode($exception));
            Log::info(json_encode($from_date . " || " . $to_date));
        }
        return ['revenue' => round($item['revenue'], 2), 'profit' => round($item['profit'], 2)];
    }


}
