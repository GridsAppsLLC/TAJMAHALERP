<?php

namespace App\Services;

use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OnlineSaleEditGuard
{
    // Reject unsupported charges before creating a sale or mutating stock/payments.
    public static function shippingForNewSale(string $type, $shipping)
    {
        if ($type !== Sale::$Sale_TYPE_ONLINE) {
            return $shipping;
        }

        if ($shipping !== null && (!is_numeric($shipping) || !is_finite((float) $shipping) || (float) $shipping != 0.0)) {
            throw ValidationException::withMessages([
                'shipping' => 'الشحن غير متاح لفواتير الأونلاين الجديدة.',
            ]);
        }

        return 0;
    }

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

        foreach (['GrandTotal', 'discount'] as $field) {
            $amount = $request->input($field);
            if (!is_numeric($amount) || !is_finite((float) $amount) || (float) $amount < 0) {
                throw ValidationException::withMessages([$field => 'قيمة مالية غير صالحة.']);
            }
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
                if (!isset($line['subtotal']) || !is_numeric($line['subtotal'])
                    || !is_finite((float) $line['subtotal']) || (float) $line['subtotal'] < 0) {
                    throw ValidationException::withMessages(['details' => 'إجمالي الصنف غير صالح.']);
                }
                $hasEditableLine = true;
            }
        }
        if (!$hasEditableLine) {
            throw ValidationException::withMessages(['details' => 'لا توجد أصناف بوحدات بيع صالحة للتعديل.']);
        }
    }

    // Called inside the transaction: an incomplete persisted invoice rolls back
    // both the sale changes and the preceding stock adjustments.
    public static function assertLineCount(int $submitted, int $persisted): void
    {
        if ($submitted < 1 || $submitted !== $persisted) {
            throw ValidationException::withMessages([
                'details' => 'تعذر حفظ جميع أصناف الفاتورة. لم يتم حفظ التعديل.',
            ]);
        }
    }
}
