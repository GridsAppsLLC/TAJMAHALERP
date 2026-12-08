<?php

namespace App\Services;

use App\Models\Reservation;
use App\Models\ReservationDetail;
use App\Models\EmployeePurchaseAccount;
use App\Models\EmployeePurchaseDetail;
use App\Models\product_warehouse;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class ReservationsService
{
    // Explicit expiry is retained for older clients; the edit form sends duration only
    // when it changes. A duration is the total period from the original booking date.
    public function updatedExpiry(Carbon $start, ?Carbon $currentExpiry, $durationDays = null, $explicitExpiry = null)
    {
        if ($explicitExpiry) {
            return Carbon::parse($explicitExpiry);
        }
        if ($durationDays !== null) {
            return $start->copy()->addDays((int) $durationDays);
        }
        return $currentExpiry;
    }

    public function reservedBaseQuantity($warehouseId, $productId, $variantId = null, $excludeReservationId = null, $excludeEmployeePurchaseAccountId = null, $excludeEmployeePurchaseDetailId = null)
    {
        $query = ReservationDetail::query()
            ->join('reservations', 'reservations.id', '=', 'reservation_details.reservation_id')
            ->where('reservations.warehouse_id', $warehouseId)
            ->where('reservations.status', Reservation::STATUS_ACTIVE)
            ->where('reservation_details.product_id', $productId)
            ->whereNull('reservations.deleted_at');

        if ($variantId) {
            $query->where('reservation_details.product_variant_id', $variantId);
        } else {
            $query->whereNull('reservation_details.product_variant_id');
        }

        if ($excludeReservationId) {
            $query->where('reservations.id', '!=', $excludeReservationId);
        }

        $reservationQuantity = (float) $query->get()->sum(function ($detail) {
            return $this->toBaseQuantity($detail->quantity, $detail->sale_unit_id);
        });

        $employeeQuery = EmployeePurchaseDetail::query()
            ->join('employee_purchase_accounts', 'employee_purchase_accounts.id', '=', 'employee_purchase_details.employee_purchase_account_id')
            ->where('employee_purchase_accounts.warehouse_id', $warehouseId)
            ->where('employee_purchase_accounts.status', EmployeePurchaseAccount::STATUS_OPEN)
            ->where('employee_purchase_details.status', EmployeePurchaseDetail::STATUS_HELD)
            ->where('employee_purchase_details.product_id', $productId)
            ->whereNull('employee_purchase_accounts.deleted_at')
            ->whereNull('employee_purchase_details.deleted_at');

        if ($variantId) {
            $employeeQuery->where('employee_purchase_details.product_variant_id', $variantId);
        } else {
            $employeeQuery->whereNull('employee_purchase_details.product_variant_id');
        }

        if ($excludeEmployeePurchaseAccountId) {
            $employeeQuery->where('employee_purchase_accounts.id', '!=', $excludeEmployeePurchaseAccountId);
        }

        if ($excludeEmployeePurchaseDetailId) {
            $employeeQuery->where('employee_purchase_details.id', '!=', $excludeEmployeePurchaseDetailId);
        }

        $employeeQuantity = (float) $employeeQuery->get()->sum(function ($detail) {
            return $this->toBaseQuantity($detail->quantity, $detail->sale_unit_id);
        });

        return $reservationQuantity + $employeeQuantity;
    }

    // Batch the same reservation and employee-hold rules used by the sale guard.
    // POS search can contain thousands of SKUs, so avoid one query per stock row.
    public function reservedBaseQuantitiesForWarehouse($warehouseId, $productId = null): array
    {
        $bookings = ReservationDetail::query()
            ->join('reservations', 'reservations.id', '=', 'reservation_details.reservation_id')
            ->where('reservations.warehouse_id', $warehouseId)
            ->where('reservations.status', Reservation::STATUS_ACTIVE)
            ->whereNull('reservations.deleted_at')
            ->when($productId !== null, function ($query) use ($productId) {
                $query->where('reservation_details.product_id', $productId);
            })
            ->get(['reservation_details.product_id', 'reservation_details.product_variant_id',
                'reservation_details.sale_unit_id', 'reservation_details.quantity']);

        $employee = EmployeePurchaseDetail::query()
            ->join('employee_purchase_accounts', 'employee_purchase_accounts.id', '=', 'employee_purchase_details.employee_purchase_account_id')
            ->where('employee_purchase_accounts.warehouse_id', $warehouseId)
            ->where('employee_purchase_accounts.status', EmployeePurchaseAccount::STATUS_OPEN)
            ->where('employee_purchase_details.status', EmployeePurchaseDetail::STATUS_HELD)
            ->whereNull('employee_purchase_accounts.deleted_at')
            ->whereNull('employee_purchase_details.deleted_at')
            ->when($productId !== null, function ($query) use ($productId) {
                $query->where('employee_purchase_details.product_id', $productId);
            })
            ->get(['employee_purchase_details.product_id', 'employee_purchase_details.product_variant_id',
                'employee_purchase_details.sale_unit_id', 'employee_purchase_details.quantity']);

        $rows = $bookings->concat($employee);
        $units = Unit::whereIn('id', $rows->pluck('sale_unit_id')->filter()->unique()->values())->get()->keyBy('id');
        $reserved = [];
        foreach ($rows as $row) {
            $quantity = (float) $row->quantity;
            $unit = $units->get($row->sale_unit_id);
            if ($unit) {
                $quantity = $unit->operator == '/' ? $quantity / (float) $unit->operator_value : $quantity * (float) $unit->operator_value;
            }
            $key = $row->product_id . ':' . ($row->product_variant_id ?: '');
            $reserved[$key] = ($reserved[$key] ?? 0) + $quantity;
        }
        return $reserved;
    }

    public function availableBaseQuantity($warehouseId, $productId, $variantId = null, $excludeReservationId = null, $excludeEmployeePurchaseAccountId = null, $excludeEmployeePurchaseDetailId = null)
    {
        $stock = product_warehouse::where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->where('deleted_at', '=', null)
            ->when($variantId, function ($query) use ($variantId) {
                return $query->where('product_variant_id', $variantId);
            }, function ($query) {
                return $query->whereNull('product_variant_id');
            })
            ->first();

        $physical = $stock ? (float) $stock->qte : 0;
        return max(0, $physical - $this->reservedBaseQuantity($warehouseId, $productId, $variantId, $excludeReservationId, $excludeEmployeePurchaseAccountId, $excludeEmployeePurchaseDetailId));
    }

    public function assertAvailable($warehouseId, array $detail, $excludeReservationId = null, $excludeEmployeePurchaseAccountId = null, $excludeEmployeePurchaseDetailId = null)
    {
        $requested = $this->toBaseQuantity($detail['quantity'], $detail['sale_unit_id'] ?? null);
        $available = $this->availableBaseQuantity(
            $warehouseId,
            $detail['product_id'],
            $detail['product_variant_id'] ?? null,
            $excludeReservationId,
            $excludeEmployeePurchaseAccountId,
            $excludeEmployeePurchaseDetailId
        );

        if ($requested > $available) {
            throw ValidationException::withMessages([
                'quantity' => 'الكمية المطلوبة أكبر من الكمية المتاحة بعد خصم الحجوزات.',
            ]);
        }
    }

    /**
     * Lock the stock rows of all sale lines and make sure the summed quantity per
     * product/variant does not exceed what is available after reservations.
     * Must be called inside a DB transaction.
     */
    public function assertAvailableForLines($warehouseId, array $details)
    {
        $requestedByKey = [];
        $linesByKey = [];
        foreach ($details as $detail) {
            $variantId = $detail['product_variant_id'] ?? null;
            $key = $detail['product_id'] . ':' . ($variantId ?: '');
            $requested = $this->toBaseQuantity($detail['quantity'], $detail['sale_unit_id'] ?? null);

            if (!is_numeric($detail['quantity']) || $requested <= 0) {
                throw ValidationException::withMessages([
                    'quantity' => 'الكمية يجب أن تكون أكبر من صفر للمنتج : ' . ($detail['name'] ?? '') . ' ( ' . ($detail['code'] ?? '') . ' )',
                ]);
            }

            $requestedByKey[$key] = ($requestedByKey[$key] ?? 0) + $requested;
            $linesByKey[$key] = $detail;
        }

        foreach ($requestedByKey as $key => $requested) {
            $detail = $linesByKey[$key];
            $variantId = $detail['product_variant_id'] ?? null;

            $stock = product_warehouse::lockForUpdate()
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $detail['product_id'])
                ->where('deleted_at', '=', null)
                ->when($variantId, function ($query) use ($variantId) {
                    return $query->where('product_variant_id', $variantId);
                }, function ($query) {
                    return $query->whereNull('product_variant_id');
                })
                ->first();

            $physical = $stock ? (float) $stock->qte : 0;
            $available = max(0, $physical - $this->reservedBaseQuantity($warehouseId, $detail['product_id'], $variantId));

            // small epsilon for unit conversions (e.g. 1/3 box)
            if ($requested - $available > 0.000001) {
                throw ValidationException::withMessages([
                    'quantity' => 'الكمية تتجاوز الكمية المتوفرة في المخزون للمنتج : ' . ($detail['name'] ?? '') . ' ( ' . ($detail['code'] ?? '') . ' ) - المتاح : ' . round($available, 2),
                ]);
            }
        }
    }

    public function expireOldReservations(): int
    {
        return Reservation::where('status', Reservation::STATUS_ACTIVE)
            ->whereNull('sale_id')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', Carbon::now())
            ->update(['status' => Reservation::STATUS_EXPIRED]);
    }

    private function toBaseQuantity($quantity, $unitId = null)
    {
        $quantity = (float) $quantity;
        if (!$unitId) {
            return $quantity;
        }

        $unit = Unit::find($unitId);
        if (!$unit) {
            return $quantity;
        }

        return $unit->operator == '/'
            ? $quantity / (float) $unit->operator_value
            : $quantity * (float) $unit->operator_value;
    }
}
