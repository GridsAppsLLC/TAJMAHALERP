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

    public function expireOldReservations()
    {
        Reservation::where('status', Reservation::STATUS_ACTIVE)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', Carbon::now())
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
