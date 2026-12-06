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
        OnlineSaleEditGuard::validate(new Sale(['type_sale' => $type, 'shipping' => 15]), new Request($payload));
    }

    private function line(): array
    {
        return ['product_id' => 1, 'quantity' => 2, 'no_unit' => 1, 'sale_unit_id' => 1];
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
}
