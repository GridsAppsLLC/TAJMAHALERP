<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OnlineSaleEditGuard
{
    public static function validate(Sale $sale, Request $request): void
    {
        if ($sale->type_sale !== Sale::$Sale_TYPE_ONLINE) {
            return;
        }

        $shipping = $request->input('shipping');
        if (!is_numeric($shipping) || round((float) $shipping, 2) !== round((float) $sale->shipping, 2)) {
            throw ValidationException::withMessages([
                'shipping' => 'لا يمكن تعديل قيمة الشحن لفاتورة الأونلاين.',
            ]);
        }

        $details = $request->input('details');
        if (!is_array($details) || count($details) === 0) {
            throw ValidationException::withMessages([
                'details' => 'يجب أن تحتوي الفاتورة على صنف واحد على الأقل.',
            ]);
        }
        $hasEditableLine = false;
        foreach ($details as $line) {
            if (!is_array($line) || !isset($line['product_id'], $line['quantity'])
                || !is_numeric($line['quantity']) || (float) $line['quantity'] <= 0) {
                throw ValidationException::withMessages(['details' => 'بيانات الأصناف غير صالحة.']);
            }
            // The existing update loop skips lines with no sale unit.
            if (isset($line['no_unit'], $line['sale_unit_id']) && (int) $line['no_unit'] !== 0 && $line['sale_unit_id']) {
                $hasEditableLine = true;
            }
        }
        if (!$hasEditableLine) {
            throw ValidationException::withMessages(['details' => 'لا توجد أصناف بوحدات بيع صالحة للتعديل.']);
        }
    }
}
