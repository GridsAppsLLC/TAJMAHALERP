<?php

namespace App\Services;

use App\Models\Client;
use App\Models\EmployeePurchaseAccount;
use App\Models\PurchaseEmployee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeePurchaseClientService
{
    public function resolve(EmployeePurchaseAccount $account, bool $historical = false): Client
    {
        return DB::transaction(function () use ($account, $historical) {
            // Stable employee identity, including deleted employees for explicitly repaired history.
            $employee = PurchaseEmployee::withTrashed()->lockForUpdate()->find($account->employee_id);
            if (!$employee || (!$historical && ($employee->trashed() || !$employee->is_active))) {
                throw ValidationException::withMessages(['employee' => 'الموظف غير موجود أو غير فعّال.']);
            }

            if ($employee->client_id !== null) {
                $client = Client::whereNull('deleted_at')->lockForUpdate()->find($employee->client_id);
                if (!$client) {
                    // Do not silently replace an explicitly mapped historical customer.
                    throw ValidationException::withMessages(['employee' => 'حساب الزبون المرتبط بالموظف غير متاح.']);
                }
                if ($client->name !== $employee->name) {
                    $client->name = $employee->name;
                    $client->save();
                }
                return $client;
            }

            // Never adopt an existing customer by employee code, name or phone.
            // Client codes are legacy display numbers; the FK is the identity.
            $last = Client::orderByDesc('code')->lockForUpdate()->first();
            $code = $last ? max(0, (int) $last->code) + 1 : 1;
            $client = Client::create([
                'code' => $code,
                'name' => $employee->name,
                'city' => '-',
                // An internal ledger account is not a public customer contact.
                'phone' => '-',
                'adresse' => 'مشتريات موظفة',
                'reward_status' => 'blocked',
            ]);
            $employee->client_id = $client->id;
            $employee->save();

            return $client;
        }, 10);
    }
}
