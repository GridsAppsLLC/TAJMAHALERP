<?php

namespace App\Http\Controllers;

use App\Services\ReservationDepositCashService;
use App\Services\ReservationDepositHistory;

use App\Models\ReservationDeposit;
use App\Models\Reservation;
use App\Models\ReservationDepositLog;
use App\Models\Client;
use App\Models\Role;
use App\Models\Sale;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ReservationDepositController extends BaseController
{
    public function index(Request $request)
    {
        $this->authorizeFeatureOr($request, 'reservation_deposits_admin', 'view', Sale::class);

        $perPage = $request->limit ?: 25;
        $pageStart = \Request::get('page', 1);
        $offSet = ($pageStart * $perPage) - $perPage;
        $order = $request->SortField ?: 'id';
        $dir = $request->SortType == 'none' ? 'desc' : ($request->SortType ?: 'desc');

        $role = Auth::user()->roles()->first();
        $view_records = Role::findOrFail($role->id)->inRole('record_view');

        $query = ReservationDeposit::with('reservation', 'client', 'receiver', 'refunder', 'approver')
            ->whereNull('deleted_at')
            ->when(!$view_records, function ($query) {
                return $query->where(function ($query) {
                    $query->where('received_by', Auth::id())->orWhere('refunded_by', Auth::id());
                });
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                return $query->where('status', $request->status);
            })
            ->when($request->filled('date'), function ($query) use ($request) {
                return $query->whereDate('paid_at', $request->date);
            })
            ->when($request->date_from && $request->date_to, function ($query) use ($request) {
                return $query->whereBetween('paid_at', [$request->date_from, $request->date_to]);
            })
            ->when($request->filled('search'), function ($query) use ($request) {
                $search = trim($request->search);
                return $query->where(function ($query) use ($search) {
                    $query->where('Ref', 'LIKE', "%{$search}%")
                        ->orWhere('amount', $search)
                        ->orWhereHas('reservation', function ($q) use ($search) {
                            $q->where('Ref', 'LIKE', "%{$search}%");
                        })
                        ->orWhereHas('client', function ($q) use ($search) {
                            $q->where('name', 'LIKE', "%{$search}%")
                                ->orWhere('phone', 'LIKE', "%{$search}%")
                                ->orWhere('phone2', 'LIKE', "%{$search}%");
                        });
                });
            });

        $sortable = [
            'id' => 'id',
            'Ref' => 'Ref',
            'amount' => 'amount',
            'paid_at' => 'paid_at',
            'status' => 'status',
        ];

        $totalRows = $query->count();
        $rows = $query->orderBy($sortable[$order] ?? 'id', $dir)
            ->offset($offSet)
            ->limit($perPage)
            ->get();

        return response()->json([
            'deposits' => $rows->map(function ($deposit) {
                return $this->formatDeposit($deposit);
            }),
            'totalRows' => $totalRows,
        ]);
    }

    public function show(Request $request, $id)
    {
        $this->authorizeFeatureOr($request, 'reservation_deposits_admin', 'view', Sale::class);
        $deposit = ReservationDeposit::with(
            'reservation', 'client', 'receiver', 'refunder', 'approver', 'logs.user'
        )->findOrFail($id);

        $item = array_merge($this->formatDeposit($deposit), app(ReservationDepositHistory::class)->history($deposit));
        $item['logs'] = $deposit->logs->map(function ($log) {
            return [
                'action' => $log->action,
                'user_name' => optional($log->user)->username,
                'notes' => $log->notes,
                'created_at' => optional($log->created_at)->format('Y-m-d H:i'),
            ];
        });

        return response()->json(['deposit' => $item]);
    }

    public function clients(Request $request)
    {
        $this->authorizeFeatureOr($request, 'reservation_deposits_admin', 'view', Sale::class);

        $search = trim((string) $request->get('search', ''));

        $clients = Client::whereNull('deleted_at')
            ->when($search !== '', function ($query) use ($search) {
                $query->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhere('phone2', 'LIKE', "%{$search}%")
                    ->orWhere('code', 'LIKE', "%{$search}%");
            })
            ->orderBy('name')
            ->limit(50)
            ->get(['id', 'name', 'code', 'phone', 'phone2']);

        return response()->json(['clients' => $clients]);
    }

    public function store(Request $request)
    {
        $this->authorizeFeatureOr($request, 'reservation_deposits_admin', 'create', Sale::class);

        $request->validate([
            'client_name' => 'required|string|max:192',
            'client_phone' => 'required|string|max:192',
            'client_id' => 'nullable|integer',
            'amount' => 'required|numeric|min:0.01',
            'Reglement' => 'nullable|string|max:192',
            'notes' => 'nullable|string',
        ]);

        $deposit = DB::transaction(function () use ($request) {
            $clientName = trim((string) $request->client_name);
            $clientPhone = trim((string) $request->client_phone);

            $client = null;

            if ($request->filled('client_id')) {
                $client = Client::whereNull('deleted_at')->find($request->client_id);
            }

            if (!$client) {
                $client = Client::whereNull('deleted_at')
                    ->where(function ($query) use ($clientPhone) {
                        $query->where('phone', $clientPhone)
                            ->orWhere('phone2', $clientPhone);
                    })
                    ->first();
            }

            if (!$client) {
                $lastClient = Client::latest('id')->first();
                $client = Client::create([
                    'name' => $clientName,
                    'code' => $lastClient ? ((int) $lastClient->code + 1) : 1,
                    'phone' => $clientPhone,
                    'registered_at' => Carbon::now(),
                    'reward_status' => 'active',
                    'created_by' => Auth::id(),
                ]);
            }

            $deposit = ReservationDeposit::create([
                'Ref' => $this->getNumberOrder(),
                'reservation_id' => null,
                'client_id' => $client->id,
                'received_by' => Auth::id(),
                'amount' => $request->amount,
                'reservation_total' => 0,
                'remaining_amount' => 0,
                'Reglement' => $request->Reglement ?: 'Cash',
                'status' => ReservationDeposit::STATUS_ACTIVE,
                'paid_at' => Carbon::now(),
                'notes' => $request->notes,
            ]);

            app(ReservationDepositCashService::class)->sync($deposit, Auth::id());
            $this->log($deposit, 'created', 'Standalone reservation deposit');
            app(ReservationDepositHistory::class)->received($deposit, Auth::id());

            return $deposit->load('reservation', 'client', 'receiver', 'refunder', 'approver');
        }, 10);

        return response()->json([
            'success' => true,
            'deposit' => $this->formatDeposit($deposit),
        ]);
    }

    public function refund(Request $request, $id)
    {
        $this->authorizeAdmin($request);
        $request->validate(['refund_reason' => 'required|string']);

        $deposit = DB::transaction(function () use ($request, $id) {
            // Use the same lock order as delivery/update so a refund cannot race delivery.
            $reservationId = ReservationDeposit::findOrFail($id)->reservation_id;
            if ($reservationId) {
                Reservation::whereKey($reservationId)->lockForUpdate()->firstOrFail();
            }
            $deposit = ReservationDeposit::with('reservation')->lockForUpdate()->findOrFail($id);
            if ($deposit->status !== ReservationDeposit::STATUS_ACTIVE) {
                throw ValidationException::withMessages(['deposit' => 'لا يمكن إرجاع عربون غير فعال.']);
            }

            app(ReservationDepositCashService::class)->sync($deposit, Auth::id());
            app(ReservationDepositHistory::class)->change($deposit, 'refunded', (float) $deposit->amount, 0, Auth::id());
            $deposit->update([
                'status' => ReservationDeposit::STATUS_REFUNDED,
                'refunded_at' => Carbon::now(),
                'refunded_by' => Auth::id(),
                'approved_by' => Auth::id(),
                'refund_reason' => $request->refund_reason,
            ]);

            if ($deposit->reservation) {
                $deposit->reservation->update([
                    'deposit_amount' => 0,
                    'remaining_amount' => $deposit->reservation->GrandTotal,
                ]);
            }

            app(ReservationDepositCashService::class)->sync($deposit, Auth::id());
            $this->log($deposit, 'refunded', $request->refund_reason);
            return $deposit;
        }, 10);

        return response()->json(['success' => true, 'id' => $deposit->id]);
    }

    public function getNumberOrder()
    {
        $last = ReservationDeposit::latest('id')->first();
        return 'DEP_' . str_pad($last ? $last->id + 1 : 1, 4, '0', STR_PAD_LEFT);
    }

    private function formatDeposit(ReservationDeposit $deposit)
    {
        $clientName = optional($deposit->client)->name;
        $parts = preg_split('/\s+/', trim((string) $clientName), 2);

        return [
            'id' => $deposit->id,
            'Ref' => $deposit->Ref,
            'reservation_id' => $deposit->reservation_id,
            'reservation_ref' => optional($deposit->reservation)->Ref,
            'client_name' => $clientName,
            'client_first_name' => $parts[0] ?? $clientName,
            'client_family_name' => $parts[1] ?? '',
            'client_phone' => optional($deposit->client)->phone,
            'amount' => number_format($deposit->amount, 2, '.', ''),
            'reservation_total' => number_format($deposit->reservation_total, 2, '.', ''),
            'remaining_amount' => number_format($deposit->remaining_amount, 2, '.', ''),
            'Reglement' => $deposit->Reglement,
            'status' => $deposit->status,
            'paid_date' => $deposit->paid_at ? $deposit->paid_at->format('Y-m-d') : null,
            'paid_time' => $deposit->paid_at ? $deposit->paid_at->format('H:i') : null,
            'paid_at' => optional($deposit->paid_at)->format('Y-m-d H:i'),
            'received_by_name' => optional($deposit->receiver)->username,
            'refunded_by_name' => optional($deposit->refunder)->username,
            'approved_by_name' => optional($deposit->approver)->username,
            'refunded_at' => optional($deposit->refunded_at)->format('Y-m-d H:i'),
            'refund_reason' => $deposit->refund_reason,
            'notes' => $deposit->notes,
        ];
    }

    private function log(ReservationDeposit $deposit, $action, $notes = null)
    {
        ReservationDepositLog::create([
            'reservation_deposit_id' => $deposit->id,
            'user_id' => Auth::id(),
            'action' => $action,
            'notes' => $notes,
        ]);
    }

    private function authorizeAdmin(Request $request)
    {
        $this->authorizeFeature($request, 'reservation_deposits_admin');
    }
}
