<?php

namespace Tests\Feature;

use App\Http\Controllers\TurkeyShipmentController;
use App\Models\TurkeyShipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * تيست شحنات تركيا 🇹🇷 — نظام البحث والفلترة:
 * الفلترة حسب: رقم الشحنة / تاريخ الشحنة / إجمالي قيمة المشتريات / اسم الشركة.
 * البحث باسم شركة يُظهر جميع الشحنات التي تحتوي مشتريات من هذه الشركة.
 * فتح أي شحنة من النتائج يرجّع كامل تفاصيلها.
 */
class TurkeyShipmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('turkey_shipment_transfers');
        Schema::dropIfExists('turkey_shipment_companies');
        Schema::dropIfExists('turkey_shipments');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->boolean('statut')->default(1);
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('turkey_shipments', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->date('date');
            $table->string('shipping_worker_name')->nullable();
            $table->integer('employee_wage_entry_id')->nullable();
            $table->integer('packages')->default(0);
            $table->decimal('exchange_rate', 15, 3)->default(0);
            $table->decimal('bank_fees_usd', 15, 2)->default(0);
            $table->decimal('local_transport_ils', 15, 2)->default(0);
            $table->decimal('external_transport_ils', 15, 2)->default(0);
            $table->decimal('previous_shipping_balance_usd', 15, 2)->default(0);
            $table->decimal('remaining_shipping_transfer_usd', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->integer('created_by');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('turkey_shipment_companies', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('turkey_shipment_id');
            $table->string('name');
            $table->decimal('purchases_usd', 15, 2)->default(0);
            $table->integer('high_price_pieces')->default(0);
            $table->integer('low_price_pieces')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('turkey_shipment_transfers', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('turkey_shipment_id');
            $table->date('date')->nullable();
            $table->decimal('amount_usd', 15, 2)->default(0);
            $table->decimal('exchange_rate', 15, 3)->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function test_filtering_by_ref_date_total_purchases_and_company(): void
    {
        $admin = $this->admin();

        $a = $this->store($admin, [
            'date' => '2026-09-01',
            'companies' => [['name' => 'شركة الأناضول', 'purchases_usd' => 1000]],
        ])['id'];
        $b = $this->store($admin, [
            'date' => '2026-09-20',
            'companies' => [
                ['name' => 'شركة إسطنبول', 'purchases_usd' => 3000],
                ['name' => 'شركة الأناضول', 'purchases_usd' => 500],
            ],
        ])['id'];
        $c = $this->store($admin, [
            'date' => '2026-09-20',
            'companies' => [['name' => 'شركة بورصة', 'purchases_usd' => 9000]],
        ])['id'];

        $refA = TurkeyShipment::find($a)->Ref;

        // رقم الشحنة
        $this->assertSame([$a], $this->indexIds($admin, ['ref' => $refA]));

        // تاريخ الشحنة
        $byDate = $this->indexIds($admin, ['date' => '2026-09-20']);
        sort($byDate);
        $this->assertSame([$b, $c], $byDate);

        // إجمالي قيمة المشتريات (a=1000, b=3500, c=9000)
        $byTotal = $this->indexIds($admin, ['total_purchases_min' => 2000, 'total_purchases_max' => 5000]);
        $this->assertSame([$b], $byTotal);

        // اسم الشركة — كل الشحنات التي تحتوي مشتريات من هذه الشركة
        $byCompany = $this->indexIds($admin, ['company' => 'الأناضول']);
        sort($byCompany);
        $this->assertSame([$a, $b], $byCompany);
    }

    public function test_show_returns_full_shipment_details(): void
    {
        $admin = $this->admin();

        $id = $this->store($admin, [
            'date' => '2026-09-05',
            'companies' => [
                ['name' => 'شركة إزمير', 'purchases_usd' => 2500, 'high_price_pieces' => 10, 'low_price_pieces' => 20],
            ],
        ])['id'];

        $shipment = $this->controller()->show($this->request($admin), $id)->getData(true)['shipment'];

        $this->assertMatchesRegularExpression('/^TSH_\d{4,}$/', $shipment['ref']);
        $this->assertSame('2026-09-05', $shipment['date']);
        $this->assertCount(1, $shipment['companies']);
        $this->assertSame('شركة إزمير', $shipment['companies'][0]['name']);
        $this->assertSame(2500.0, (float) $shipment['summary']['totalPurchasesUsd']);
        $this->assertSame(30, (int) $shipment['summary']['totalPieces']);
    }

    public function test_transfers_set_the_rate_to_their_weighted_average(): void
    {
        $admin = $this->admin();

        // 1000$ × 3.6 + 3000$ × 3.8 = 15000₪ over 4000$ → 3.75, not the plain average 3.7.
        $id = $this->store($admin, [
            'date' => '2026-09-10',
            'exchange_rate' => 9,
            'local_transport_ils' => 375,
            'companies' => [['name' => 'شركة أنطاليا', 'purchases_usd' => 4000]],
            'transfers' => [
                ['date' => '2026-09-01', 'amount_usd' => 1000, 'exchange_rate' => 3.6],
                ['date' => '2026-09-08', 'amount_usd' => 3000, 'exchange_rate' => 3.8],
            ],
        ])['id'];

        $shipment = $this->controller()->show($this->request($admin), $id)->getData(true)['shipment'];

        $this->assertSame(3.75, (float) $shipment['exchange_rate']);
        $this->assertCount(2, $shipment['transfers']);
        $this->assertSame(100.0, (float) $shipment['summary']['transportUsd']);

        // Editing the transfers recalculates the rate; without transfers the typed rate is kept.
        $this->controller()->update($this->request($admin, [
            'date' => '2026-09-10',
            'exchange_rate' => 3.5,
            'companies' => [['name' => 'شركة أنطاليا', 'purchases_usd' => 4000]],
        ]), $id);
        $shipment = $this->controller()->show($this->request($admin), $id)->getData(true)['shipment'];
        $this->assertSame(3.5, (float) $shipment['exchange_rate']);
        $this->assertCount(0, $shipment['transfers']);
    }

    // ------------------------------- Helpers -------------------------------

    private function indexIds(User $admin, array $filters): array
    {
        $shipments = $this->controller()->index($this->request($admin, $filters))->getData(true)['shipments'];

        return collect($shipments)->pluck('id')->all();
    }

    private function store(User $admin, array $data): array
    {
        return $this->controller()->store($this->request($admin, $data))->getData(true);
    }

    private function controller(): TurkeyShipmentController
    {
        return app(TurkeyShipmentController::class);
    }

    private function request(User $user, array $data = []): Request
    {
        Auth::login($user);

        $request = Request::create('/api/turkey-shipments', 'POST', $data);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $request;
    }

    private function admin(): User
    {
        return User::create([
            'username' => 'admin',
            'email' => 'admin@example.test',
            'password' => bcrypt('password'),
            'statut' => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
    }
}
