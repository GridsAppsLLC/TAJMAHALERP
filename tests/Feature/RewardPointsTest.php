<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\RewardPointTransaction;
use App\Models\RewardSetting;
use App\Models\Sale;
use App\Models\SaleReturn;
use App\Services\RewardsService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class RewardPointsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('reward_point_transactions');
        Schema::dropIfExists('reward_settings');
        Schema::dropIfExists('sale_return_details');
        Schema::dropIfExists('sale_returns');
        Schema::dropIfExists('sale_details');
        Schema::dropIfExists('sales');
        Schema::dropIfExists('products');
        Schema::dropIfExists('clients');

        Schema::create('clients', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->integer('code')->nullable();
            $table->string('phone')->nullable();
            $table->integer('reward_points')->default(0);
            $table->integer('reward_points_earned')->default(0);
            $table->integer('reward_points_redeemed')->default(0);
            $table->string('reward_status', 20)->default('active');
            $table->timestamp('registered_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->nullable();
            $table->integer('client_id');
            $table->integer('user_id')->nullable();
            $table->string('statut')->default('completed');
            $table->double('GrandTotal')->default(0);
            $table->double('discount')->default(0);
            $table->double('shipping')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sale_returns', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->nullable();
            $table->integer('client_id');
            $table->integer('user_id')->nullable();
            $table->string('statut')->default('received');
            $table->double('GrandTotal')->default(0);
            $table->double('discount')->default(0);
            $table->double('shipping')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->boolean('reward_points_enabled')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('sale_details', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sale_id');
            $table->integer('product_id');
            $table->double('total')->default(0);
            $table->timestamps();
        });

        Schema::create('sale_return_details', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('sale_return_id');
            $table->integer('product_id');
            $table->double('total')->default(0);
            $table->timestamps();
        });

        Schema::create('reward_settings', function (Blueprint $table) {
            $table->increments('id');
            $table->boolean('is_enabled')->default(true);
            $table->float('points_per_currency', 10, 2)->default(1);
            $table->integer('points_per_discount_currency')->default(100);
            $table->integer('minimum_redeem_points')->default(500);
            $table->boolean('earn_after_discount')->default(true);
            $table->boolean('include_shipping')->default(false);
            $table->integer('points_expiry_days')->nullable()->default(365);
            $table->boolean('allow_redeem_during_promotions')->default(true);
            $table->timestamps();
        });

        Schema::create('reward_point_transactions', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('client_id');
            $table->integer('sale_id')->nullable();
            $table->integer('sale_return_id')->nullable();
            $table->integer('user_id')->nullable();
            $table->string('type', 30);
            $table->integer('points');
            $table->integer('balance_after')->default(0);
            $table->float('currency_value', 10, 2)->default(0);
            $table->text('description')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    private function service(): RewardsService
    {
        return app(RewardsService::class);
    }

    private function client(array $overrides = []): Client
    {
        return Client::create(array_merge([
            'name' => 'Reward Client',
            'code' => 1,
            'phone' => '0590000000',
        ], $overrides));
    }

    private function sale(Client $client, array $overrides = []): Sale
    {
        return Sale::create(array_merge([
            'Ref' => 'SL_0001',
            'client_id' => $client->id,
            'user_id' => 1,
            'statut' => 'completed',
            'GrandTotal' => 100,
            'discount' => 0,
            'shipping' => 0,
        ], $overrides));
    }

    private function product(array $overrides = []): int
    {
        return DB::table('products')->insertGetId(array_merge([
            'name' => 'Reward Product',
            'reward_points_enabled' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], $overrides));
    }

    private function saleDetail(Sale $sale, int $productId, float $total): void
    {
        DB::table('sale_details')->insert([
            'sale_id' => $sale->id,
            'product_id' => $productId,
            'total' => $total,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    // ---- settings ----

    public function test_settings_creates_defaults_once(): void
    {
        $settings = $this->service()->settings();

        $this->assertTrue($settings->is_enabled);
        $this->assertSame(1.0, (float) $settings->points_per_currency);
        $this->assertSame(100, $settings->points_per_discount_currency);
        $this->assertSame(500, $settings->minimum_redeem_points);
        $this->assertSame(1, RewardSetting::count());

        // second call reuses the same row
        $this->service()->settings();
        $this->assertSame(1, RewardSetting::count());
    }

    public function test_currency_value_floors_to_discount_rate(): void
    {
        $this->service()->settings(); // defaults: 100 points => 1 currency

        $this->assertSame(0.0, (float) $this->service()->currencyValue(99));
        $this->assertSame(1.0, (float) $this->service()->currencyValue(100));
        $this->assertSame(2.0, (float) $this->service()->currencyValue(250));
    }

    public function test_currency_value_zero_when_rate_missing(): void
    {
        $this->service()->settings()->update(['points_per_discount_currency' => 0]);

        $this->assertSame(0, $this->service()->currencyValue(1000));
    }

    // ---- earning ----

    public function test_earn_from_completed_sale(): void
    {
        $client = $this->client();
        $sale = $this->sale($client, ['GrandTotal' => 150]);

        $txn = $this->service()->earnFromSale($sale, 7);

        $this->assertNotNull($txn);
        $this->assertSame(150, $txn->points);
        $this->assertSame(RewardPointTransaction::TYPE_EARN, $txn->type);
        $this->assertSame(150, $txn->balance_after);
        $this->assertSame(7, $txn->user_id);
        $this->assertNotNull($txn->expires_at);

        $client->refresh();
        $this->assertSame(150, $client->reward_points);
        $this->assertSame(150, $client->reward_points_earned);
    }

    public function test_earn_ignores_non_completed_sale(): void
    {
        $client = $this->client();
        $sale = $this->sale($client, ['statut' => 'pending']);

        $this->assertNull($this->service()->earnFromSale($sale));
        $this->assertSame(0, $client->fresh()->reward_points);
    }

    public function test_earn_disabled_returns_null(): void
    {
        $this->service()->settings()->update(['is_enabled' => false]);
        $client = $this->client();

        $this->assertNull($this->service()->earnFromSale($this->sale($client)));
        $this->assertSame(0, $client->fresh()->reward_points);
    }

    public function test_earn_excludes_shipping_by_default(): void
    {
        $client = $this->client();
        // GrandTotal includes shipping; default include_shipping=false subtracts it
        $sale = $this->sale($client, ['GrandTotal' => 120, 'shipping' => 20]);

        $txn = $this->service()->earnFromSale($sale);

        $this->assertSame(100, $txn->points);
    }

    public function test_earn_adds_back_discount_when_not_earn_after_discount(): void
    {
        $this->service()->settings()->update(['earn_after_discount' => false]);
        $client = $this->client();
        $sale = $this->sale($client, ['GrandTotal' => 80, 'discount' => 20]);

        $txn = $this->service()->earnFromSale($sale);

        $this->assertSame(100, $txn->points);
    }

    public function test_earn_skips_blocked_client(): void
    {
        $client = $this->client(['reward_status' => 'blocked']);
        $sale = $this->sale($client);

        $this->assertNull($this->service()->earnFromSale($sale));
        $this->assertSame(0, $client->fresh()->reward_points);
    }

    public function test_earn_no_points_when_amount_zero(): void
    {
        $client = $this->client();
        $sale = $this->sale($client, ['GrandTotal' => 0]);

        $this->assertNull($this->service()->earnFromSale($sale));
    }

    public function test_earn_no_expiry_when_expiry_days_null(): void
    {
        $this->service()->settings()->update(['points_expiry_days' => null]);
        $client = $this->client();

        $txn = $this->service()->earnFromSale($this->sale($client));

        $this->assertNull($txn->expires_at);
    }

    public function test_earn_only_counts_products_enabled_for_reward_points(): void
    {
        $client = $this->client();
        $sale = $this->sale($client, ['GrandTotal' => 200]);

        $this->saleDetail($sale, $this->product(['reward_points_enabled' => true]), 80);
        $this->saleDetail($sale, $this->product(['reward_points_enabled' => false]), 120);

        $txn = $this->service()->earnFromSale($sale);

        $this->assertSame(80, $txn->points);
        $this->assertSame(80, $client->fresh()->reward_points);
    }

    // ---- redeeming ----

    public function test_redeem_success(): void
    {
        $client = $this->client(['reward_points' => 800]);
        $sale = $this->sale($client, ['Ref' => 'SL_RED']);

        $txn = $this->service()->redeemForSale($sale, 600, 5);

        $this->assertSame(-600, $txn->points);
        $this->assertSame(RewardPointTransaction::TYPE_REDEEM, $txn->type);
        $this->assertSame(200, $txn->balance_after);
        $this->assertSame(6.0, (float) $txn->currency_value);

        $client->refresh();
        $this->assertSame(200, $client->reward_points);
        $this->assertSame(600, $client->reward_points_redeemed);
    }

    public function test_redeemed_value_for_sale(): void
    {
        $client = $this->client(['reward_points' => 800]);
        $sale = $this->sale($client);

        $this->assertSame(0.0, $this->service()->redeemedValueForSale($sale));

        $this->service()->redeemForSale($sale, 600);

        $this->assertSame(6.0, $this->service()->redeemedValueForSale($sale));
    }

    // ---- deleting a sale ----

    public function test_deleting_a_sale_refunds_redeemed_and_removes_earned_points(): void
    {
        $client = $this->client(['reward_points' => 800]);
        $sale = $this->sale($client, ['GrandTotal' => 150]);
        $this->service()->redeemForSale($sale, 600);
        $this->service()->earnFromSale($sale);
        $this->assertSame(350, $client->fresh()->reward_points);

        $this->service()->reverseForSale($sale, 3);

        $client->refresh();
        $this->assertSame(800, $client->reward_points);
        $this->assertSame(0, $client->reward_points_redeemed);
        $this->assertSame(0, $client->reward_points_earned);
        $this->assertSame(0, (int) RewardPointTransaction::where('sale_id', $sale->id)->sum('points'));
        $this->assertSame(0.0, $this->service()->redeemedValueForSale($sale));
    }

    public function test_reversing_a_sale_twice_changes_nothing_more(): void
    {
        $client = $this->client(['reward_points' => 800]);
        $sale = $this->sale($client, ['GrandTotal' => 150]);
        $this->service()->redeemForSale($sale, 600);
        $this->service()->earnFromSale($sale);

        $this->service()->reverseForSale($sale);
        $count = RewardPointTransaction::count();
        $this->service()->reverseForSale($sale);

        $this->assertSame($count, RewardPointTransaction::count());
        $this->assertSame(800, $client->fresh()->reward_points);
    }

    public function test_deleting_a_sale_takes_back_earned_points_only_up_to_the_balance(): void
    {
        $client = $this->client();
        $sale = $this->sale($client, ['GrandTotal' => 150]);
        $this->service()->earnFromSale($sale);
        $client->update(['reward_points' => 40]); // the rest was spent elsewhere

        $this->service()->reverseForSale($sale);

        $client->refresh();
        $this->assertSame(0, $client->reward_points);
        $this->assertSame(110, $client->reward_points_earned);
    }

    public function test_redeem_zero_points_returns_null(): void
    {
        $client = $this->client(['reward_points' => 800]);

        $this->assertNull($this->service()->redeemForSale($this->sale($client), 0));
    }

    public function test_redeem_below_minimum_throws(): void
    {
        $client = $this->client(['reward_points' => 800]);

        $this->expectException(ValidationException::class);
        $this->service()->redeemForSale($this->sale($client), 100);
    }

    public function test_redeem_disabled_throws(): void
    {
        $this->service()->settings()->update(['is_enabled' => false]);
        $client = $this->client(['reward_points' => 800]);

        $this->expectException(ValidationException::class);
        $this->service()->redeemForSale($this->sale($client), 600);
    }

    public function test_redeem_blocked_client_throws(): void
    {
        $client = $this->client(['reward_points' => 800, 'reward_status' => 'blocked']);

        $this->expectException(ValidationException::class);
        $this->service()->redeemForSale($this->sale($client), 600);
    }

    public function test_redeem_insufficient_points_throws(): void
    {
        $client = $this->client(['reward_points' => 550]);

        $this->expectException(ValidationException::class);
        $this->service()->redeemForSale($this->sale($client), 600);
    }

    // ---- sale returns ----

    public function test_return_deducts_points(): void
    {
        $client = $this->client(['reward_points' => 500]);
        $ret = SaleReturn::create([
            'Ref' => 'SR_0001',
            'client_id' => $client->id,
            'statut' => 'received',
            'GrandTotal' => 120,
            'shipping' => 20,
        ]);

        $txn = $this->service()->deductForSaleReturn($ret, 3);

        $this->assertSame(-100, $txn->points);
        $this->assertSame(RewardPointTransaction::TYPE_RETURN_DEDUCT, $txn->type);
        $this->assertSame(400, $client->fresh()->reward_points);
    }

    public function test_return_deduct_capped_at_balance(): void
    {
        $client = $this->client(['reward_points' => 30]);
        $ret = SaleReturn::create([
            'Ref' => 'SR_0002',
            'client_id' => $client->id,
            'statut' => 'received',
            'GrandTotal' => 100,
        ]);

        $txn = $this->service()->deductForSaleReturn($ret);

        $this->assertSame(-30, $txn->points);
        $this->assertSame(0, $client->fresh()->reward_points);
    }

    public function test_return_ignored_when_not_received(): void
    {
        $client = $this->client(['reward_points' => 500]);
        $ret = SaleReturn::create([
            'Ref' => 'SR_0003',
            'client_id' => $client->id,
            'statut' => 'pending',
            'GrandTotal' => 100,
        ]);

        $this->assertNull($this->service()->deductForSaleReturn($ret));
        $this->assertSame(500, $client->fresh()->reward_points);
    }

    public function test_return_takes_points_off_the_earned_total_too(): void
    {
        $client = $this->client(['reward_points' => 500, 'reward_points_earned' => 500]);
        $ret = $this->saleReturn($client, 200);

        $this->service()->deductForSaleReturn($ret);

        $client->refresh();
        $this->assertSame(300, $client->reward_points);
        $this->assertSame(300, $client->reward_points_earned);
    }

    public function test_return_sync_is_idempotent(): void
    {
        $client = $this->client(['reward_points' => 500, 'reward_points_earned' => 500]);
        $ret = $this->saleReturn($client, 200);

        $this->service()->deductForSaleReturn($ret);
        $this->assertNull($this->service()->deductForSaleReturn($ret));

        $this->assertSame(300, $client->fresh()->reward_points);
        $this->assertSame(1, RewardPointTransaction::count());
    }

    public function test_editing_a_return_adjusts_the_points(): void
    {
        $client = $this->client(['reward_points' => 500, 'reward_points_earned' => 500]);
        $ret = $this->saleReturn($client, 200);
        $this->service()->deductForSaleReturn($ret);

        // Smaller return: the difference comes back.
        $ret->update(['GrandTotal' => 50]);
        $txn = $this->service()->deductForSaleReturn($ret->fresh());
        $this->assertSame(150, $txn->points);
        $this->assertSame(450, $client->fresh()->reward_points);

        // Bigger return: more is taken.
        $ret->update(['GrandTotal' => 120]);
        $this->service()->deductForSaleReturn($ret->fresh());
        $this->assertSame(380, $client->fresh()->reward_points);

        // No longer received: everything comes back.
        $ret->update(['statut' => 'pending']);
        $this->service()->deductForSaleReturn($ret->fresh());
        $client->refresh();
        $this->assertSame(500, $client->reward_points);
        $this->assertSame(500, $client->reward_points_earned);
    }

    public function test_deleting_a_return_gives_the_points_back(): void
    {
        $client = $this->client(['reward_points' => 500, 'reward_points_earned' => 500]);
        $ret = $this->saleReturn($client, 200);
        $this->service()->deductForSaleReturn($ret);

        $txn = $this->service()->deductForSaleReturn($ret, null, true);

        $this->assertSame(200, $txn->points);
        $this->assertSame(500, $client->fresh()->reward_points);
        $this->assertSame(0, (int) RewardPointTransaction::where('sale_return_id', $ret->id)->sum('points'));
    }

    public function test_moving_a_return_to_another_customer_refunds_the_first(): void
    {
        $first = $this->client(['reward_points' => 500, 'reward_points_earned' => 500]);
        $second = $this->client(['code' => 2, 'reward_points' => 400, 'reward_points_earned' => 400]);
        $ret = $this->saleReturn($first, 100);
        $this->service()->deductForSaleReturn($ret);

        $ret->update(['client_id' => $second->id]);
        $this->service()->deductForSaleReturn($ret->fresh());

        $this->assertSame(500, $first->fresh()->reward_points);
        $this->assertSame(300, $second->fresh()->reward_points);
    }

    public function test_capped_deduction_restores_only_what_was_taken(): void
    {
        $client = $this->client(['reward_points' => 30, 'reward_points_earned' => 30]);
        $ret = $this->saleReturn($client, 100);
        $this->service()->deductForSaleReturn($ret);
        $this->assertSame(0, $client->fresh()->reward_points);

        $this->service()->deductForSaleReturn($ret, null, true);

        $this->assertSame(30, $client->fresh()->reward_points);
    }

    public function test_report_counts_issued_points_net_of_returns(): void
    {
        $client = $this->client();
        $this->service()->earnFromSale($this->sale($client, ['GrandTotal' => 300]));
        $this->service()->deductForSaleReturn($this->saleReturn($client, 100));

        $issued = RewardPointTransaction::where('points', '>', 0)
            ->where('type', '!=', RewardPointTransaction::TYPE_RETURN_DEDUCT)->sum('points')
            - abs(RewardPointTransaction::where('type', RewardPointTransaction::TYPE_RETURN_DEDUCT)->sum('points'));

        $this->assertEquals(200, $issued);
        $this->assertSame(200, $client->fresh()->reward_points);
    }

    private function saleReturn(Client $client, $grandTotal): SaleReturn
    {
        static $n = 100;

        return SaleReturn::create([
            'Ref' => 'SR_' . $n++,
            'client_id' => $client->id,
            'statut' => 'received',
            'GrandTotal' => $grandTotal,
        ]);
    }

    // ---- manual adjustments ----

    public function test_manual_add(): void
    {
        $client = $this->client(['reward_points' => 100]);

        $txn = $this->service()->manualAdjust($client, 50, RewardPointTransaction::TYPE_MANUAL_ADD, 'gift', 9);

        $this->assertSame(50, $txn->points);
        $this->assertSame(150, $txn->balance_after);

        $client->refresh();
        $this->assertSame(150, $client->reward_points);
        $this->assertSame(50, $client->reward_points_earned);
    }

    public function test_manual_deduct(): void
    {
        $client = $this->client(['reward_points' => 100]);

        $txn = $this->service()->manualAdjust($client, 40, RewardPointTransaction::TYPE_MANUAL_DEDUCT, 'correction');

        $this->assertSame(-40, $txn->points);
        $client->refresh();
        $this->assertSame(60, $client->reward_points);
        $this->assertSame(40, $client->reward_points_redeemed);
    }

    public function test_manual_zero_throws(): void
    {
        $client = $this->client(['reward_points' => 100]);

        $this->expectException(ValidationException::class);
        $this->service()->manualAdjust($client, 0, RewardPointTransaction::TYPE_MANUAL_ADD);
    }

    public function test_manual_deduct_insufficient_throws(): void
    {
        $client = $this->client(['reward_points' => 10]);

        $this->expectException(ValidationException::class);
        $this->service()->manualAdjust($client, 50, RewardPointTransaction::TYPE_MANUAL_DEDUCT);
    }
}
