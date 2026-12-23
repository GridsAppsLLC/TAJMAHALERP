<?php

namespace App\Services;

use App\Models\EmployeePurchaseAccount;
use App\Models\EmployeePurchaseDetail;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Available base units per warehouse and variant. Never writes stock. */
final class CatalogAvailability
{
    public static function rows()
    {
        $physical = DB::table('product_warehouse')->whereNull('deleted_at')
            ->select('warehouse_id','product_id','product_variant_id','qte');
        if (!config('taj_catalog.enabled')) {
            return $physical;
        }
        // Match ReservationsService including unit conversion and employee holds.
        $sources = [
            ['reservations','reservation_details','reservation_id',Reservation::STATUS_ACTIVE],
            ['employee_purchase_accounts','employee_purchase_details','employee_purchase_account_id',EmployeePurchaseAccount::STATUS_OPEN],
        ];
        foreach ($sources as [$parent,$lines,$foreign,$status]) {
            if (!Schema::hasTable($parent) || !Schema::hasTable($lines)) {
                continue;
            }
            $held = DB::table($lines.' as line')
                ->join($parent.' as hdr','hdr.id','=','line.'.$foreign)
                ->leftJoin('units as u','u.id','=','line.sale_unit_id')
                ->where('hdr.status',$status)->whereNull('hdr.deleted_at')
                ->select('hdr.warehouse_id','line.product_id','line.product_variant_id')
                ->selectRaw("-(CASE WHEN u.id IS NULL THEN line.quantity
                    WHEN u.operator = '/' THEN line.quantity / NULLIF(u.operator_value,0)
                    ELSE line.quantity * u.operator_value END) as qte");
            if ($parent === 'employee_purchase_accounts') {
                $held->where('line.status', EmployeePurchaseDetail::STATUS_HELD)->whereNull('line.deleted_at');
            }
            $physical->unionAll($held);
        }
        return DB::query()->fromSub($physical,'balance')
            ->select('warehouse_id','product_id','product_variant_id')
            ->selectRaw('CASE WHEN SUM(qte)>0 THEN SUM(qte) ELSE 0 END AS qte')
            ->groupBy('warehouse_id','product_id','product_variant_id');
    }

    public static function forProduct()
    {
        return DB::query()->fromSub(self::rows(),'available')
            ->selectRaw('COALESCE(SUM(available.qte),0)')
            ->whereColumn('available.product_id','products.id');
    }
}
