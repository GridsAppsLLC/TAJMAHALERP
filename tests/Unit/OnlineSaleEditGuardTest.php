<?php

namespace Tests\Unit;

use App\Models\Sale;
use App\Services\OnlineSaleEditGuard;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class OnlineSaleEditGuardTest extends TestCase
{
    private function checkEdit(string $type, array $payload): void
    {
        OnlineSaleEditGuard::validate(new Sale(['type_sale' => $type, 'shipping' => 15]), new Request(array_merge(['GrandTotal' => 25, 'discount' => 0], $payload)));
    }

    private function line(): array
    {
        return ['product_id' => 1, 'quantity' => 2, 'no_unit' => 1, 'sale_unit_id' => 1, 'subtotal' => 20];
    }

    public function test_new_online_shipping_is_zero_for_missing_or_zero_amount(): void
    {
        foreach ([null, 0, '0.00', 0.0] as $value) {
            $this->assertSame(0, OnlineSaleEditGuard::shippingForNewSale('online', $value));
        }
        $this->assertSame(15, OnlineSaleEditGuard::shippingForNewSale('offline', 15));
    }

    public function test_new_online_nonzero_shipping_is_rejected(): void
    {
        foreach ([15, -1, 0.001, 'invalid', []] as $value) {
            try {
                OnlineSaleEditGuard::shippingForNewSale('online', $value);
                $this->fail('Invalid online shipping was accepted');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('shipping', $e->errors());
            }
        }
    }

    public function test_existing_shipping_and_discount_edit_allowed(): void
    {
        $this->checkEdit('online', ['shipping' => 15, 'discount' => 10, 'details' => [$this->line()]]);
        $this->assertTrue(true);
    }

    public function test_shipping_change_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->checkEdit('online', ['shipping' => 0, 'details' => [$this->line()]]);
    }

    public function test_empty_invoice_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->checkEdit('online', ['shipping' => 15, 'details' => []]);
    }

    public function test_all_skipped_lines_rejected(): void
    {
        $line = $this->line();
        $line['no_unit'] = 0;
        $this->expectException(ValidationException::class);
        $this->checkEdit('online', ['shipping' => 15, 'details' => [$line]]);
    }

    public function test_offline_rules_remain_unchanged(): void
    {
        $this->checkEdit('offline', ['shipping' => 0, 'details' => []]);
        $this->assertTrue(true);
    }

    public function test_invalid_online_total_rejected(): void
    {
        $this->expectException(ValidationException::class);
        $this->checkEdit('online', ['shipping' => 15, 'GrandTotal' => -1, 'details' => [$this->line()]]);
    }

    public function test_invalid_line_subtotal_rejected(): void
    {
        $line = $this->line();
        $line['subtotal'] = 'invalid';
        $this->expectException(ValidationException::class);
        $this->checkEdit('online', ['shipping' => 15, 'details' => [$line]]);
    }

    public function test_complete_persisted_line_count_accepted(): void
    {
        OnlineSaleEditGuard::assertLineCount(2, 2);
        $this->assertTrue(true);
    }

    public function test_incomplete_persisted_invoice_rejected(): void
    {
        $this->expectException(ValidationException::class);
        OnlineSaleEditGuard::assertLineCount(2, 1);
    }
}
