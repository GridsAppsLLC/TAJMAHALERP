<?php

namespace Tests\Feature;

use App\Http\Controllers\JordanShipmentController;
use App\Models\JordanShipment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * تيست شحنة الأردن 🇯🇴 — التعديلات المطلوبة:
 * 1  نسبة المتسوق الافتراضية 10%، قابلة للتعديل، ويمكن جعلها 0%.
 * 2  أسعار شحن الفئة الأولى/الثانية قابلة للتعديل يدوياً (غير مثبتة برمجياً).
 * 3  عدد غير محدود من الحوالات، لكل حوالة سعر صرف، ومتوسط مرجّح للشحنة.
 * 4  الفلترة حسب رقم الشحنة / التاريخ / إجمالي المشتريات / اسم الشركة أو المشغل.
 */
class JordanShipmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('jordan_shipment_transfers');
        Schema::dropIfExists('jordan_shipment_suppliers');
        Schema::dropIfExists('jordan_shipments');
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

        Schema::create('jordan_shipments', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->date('date');
            $table->string('shipping_worker_name')->nullable();
            $table->integer('employee_wage_entry_id')->nullable();
            $table->string('status', 32)->default('draft');
            $table->decimal('exchange_rate', 15, 3)->default(0);
            $table->decimal('first_class_shipping_rate', 15, 2)->default(0);
            $table->decimal('second_class_shipping_rate', 15, 2)->default(0);
            $table->decimal('transfer_fees_jod', 15, 2)->default(0);
            $table->decimal('shopper_rate', 15, 3)->default(0);
            $table->text('notes')->nullable();
            $table->integer('created_by');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('jordan_shipment_suppliers', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('jordan_shipment_id');
            $table->string('name');
            $table->decimal('purchases_jod', 15, 2)->default(0);
            $table->integer('first_class_pieces')->default(0);
            $table->integer('second_class_pieces')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('jordan_shipment_transfers', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('jordan_shipment_id');
            $table->decimal('amount_jod', 15, 2)->default(0);
            $table->decimal('paid_nis', 15, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /** البند 1: نسبة المتسوق الافتراضية 10٪، قابلة للتعديل، ويمكن جعلها 0٪. */
    public function test_shopper_rate_defaults_to_ten_percent_and_is_editable(): void
    {
        $admin = $this->admin();

        // بدون إرسال النسبة → افتراضي 0.10
        $default = JordanShipment::find($this->store($admin, [
            'date' => '2026-09-01',
            'suppliers' => [['name' => 'مشغل أ', 'purchases_jod' => 100]],
        ])['id']);
        $this->assertSame(0.10, (float) $default->shopper_rate);

        // نسبة مخصّصة
        $custom = JordanShipment::find($this->store($admin, [
            'date' => '2026-09-01',
            'shopper_rate' => 0.25,
            'suppliers' => [['name' => 'مشغل ب', 'purchases_jod' => 100]],
        ])['id']);
        $this->assertSame(0.25, (float) $custom->shopper_rate);

        // نسبة صفر (لا يوجد متسوق)
        $zero = JordanShipment::find($this->store($admin, [
            'date' => '2026-09-01',
            'shopper_rate' => 0,
            'suppliers' => [['name' => 'مشغل ج', 'purchases_jod' => 100]],
        ])['id']);
        $this->assertSame(0.0, (float) $zero->shopper_rate);
    }

    /** البند 2: أسعار الشحن قابلة للتعديل يدوياً وتُستخدم كما هي في الحساب. */
    public function test_shipping_rates_are_manual_per_shipment(): void
    {
        $admin = $this->admin();

        $summary = $this->show($admin, $this->store($admin, [
            'date' => '2026-09-01',
            'shopper_rate' => 0,
            'first_class_shipping_rate' => 2.5,
            'second_class_shipping_rate' => 1.0,
            'transfer_fees_jod' => 0,
            'suppliers' => [
                ['name' => 'مشغل', 'purchases_jod' => 1000, 'first_class_pieces' => 10, 'second_class_pieces' => 20],
            ],
        ])['id']);

        // شحن الفئة الأولى = 10 × 2.5 = 25 ، الثانية = 20 × 1.0 = 20
        $this->assertSame(25.0, (float) $summary['firstClassShippingJod']);
        $this->assertSame(20.0, (float) $summary['secondClassShippingJod']);
        $this->assertSame(45.0, (float) $summary['totalShippingJod']);
    }

    /** البند 3: عدة حوالات بأسعار صرف مختلفة → متوسط مرجّح. */
    public function test_multiple_transfers_produce_weighted_average_exchange_rate(): void
    {
        $admin = $this->admin();

        $id = $this->store($admin, [
            'date' => '2026-09-01',
            'suppliers' => [['name' => 'مشغل', 'purchases_jod' => 1500]],
            'transfers' => [
                ['amount_jod' => 1000, 'paid_nis' => 5000], // سعر 5.0
                ['amount_jod' => 500, 'paid_nis' => 2000],  // سعر 4.0
            ],
        ])['id'];

        $shipment = $this->controller()->show($this->request($admin), $id)->getData(true)['shipment'];

        // سعر صرف كل حوالة
        $this->assertSame(5.0, (float) $shipment['transfers'][0]['exchange_rate']);
        $this->assertSame(4.0, (float) $shipment['transfers'][1]['exchange_rate']);

        // المتوسط المرجّح = (5000+2000) ÷ (1000+500) = 4.667
        $this->assertSame(4.667, (float) $shipment['summary']['weightedExchangeRate']);
        $this->assertSame(4.667, round((float) $shipment['exchange_rate'], 3));
        $this->assertSame(7000.0, (float) $shipment['summary']['transferTotalNis']);
        $this->assertSame(1500.0, (float) $shipment['summary']['transferTotalJod']);
    }

    /** البند 3: عدد غير محدود من الحوالات. */
    public function test_supports_unlimited_transfers(): void
    {
        $admin = $this->admin();

        $transfers = [];
        for ($i = 0; $i < 6; $i++) {
            $transfers[] = ['amount_jod' => 100, 'paid_nis' => 400];
        }

        $id = $this->store($admin, [
            'date' => '2026-09-01',
            'suppliers' => [['name' => 'مشغل', 'purchases_jod' => 600]],
            'transfers' => $transfers,
        ])['id'];

        $shipment = $this->controller()->show($this->request($admin), $id)->getData(true)['shipment'];
        $this->assertCount(6, $shipment['transfers']);
    }

    /** البند 4: الفلترة حسب رقم الشحنة / التاريخ / إجمالي المشتريات / اسم المشغل. */
    public function test_filtering_by_ref_date_total_and_supplier(): void
    {
        $admin = $this->admin();

        $a = $this->store($admin, [
            'date' => '2026-09-01',
            'suppliers' => [['name' => 'مشغل عمّان', 'purchases_jod' => 1000]],
        ])['id'];
        $b = $this->store($admin, [
            'date' => '2026-09-20',
            'suppliers' => [
                ['name' => 'مشغل إربد', 'purchases_jod' => 3000],
                ['name' => 'مشغل عمّان', 'purchases_jod' => 500],
            ],
        ])['id'];
        $c = $this->store($admin, [
            'date' => '2026-09-20',
            'suppliers' => [['name' => 'مشغل الزرقاء', 'purchases_jod' => 9000]],
        ])['id'];

        $refA = JordanShipment::find($a)->Ref;

        $this->assertSame([$a], $this->indexIds($admin, ['ref' => $refA]));

        $byDate = $this->indexIds($admin, ['date' => '2026-09-20']);
        sort($byDate);
        $this->assertSame([$b, $c], $byDate);

        // إجمالي المشتريات: a=1000, b=3500, c=9000
        $this->assertSame([$b], $this->indexIds($admin, ['total_purchases_min' => 2000, 'total_purchases_max' => 5000]));

        // اسم المشغل — كل الشحنات التي فيها مشتريات من هذا المشغل
        $bySupplier = $this->indexIds($admin, ['supplier' => 'عمّان']);
        sort($bySupplier);
        $this->assertSame([$a, $b], $bySupplier);
    }

    // ------------------------------- Helpers -------------------------------

    private function show(User $admin, $id): array
    {
        return $this->controller()->show($this->request($admin), $id)->getData(true)['shipment']['summary'];
    }

    private function indexIds(User $admin, array $filters): array
    {
        $shipments = $this->controller()->index($this->request($admin, $filters))->getData(true)['shipments'];

        return collect($shipments)->pluck('id')->all();
    }

    private function store(User $admin, array $data): array
    {
        return $this->controller()->store($this->request($admin, $data))->getData(true);
    }

    private function controller(): JordanShipmentController
    {
        return app(JordanShipmentController::class);
    }

    private function request(User $user, array $data = []): Request
    {
        Auth::login($user);

        $request = Request::create('/api/jordan-shipments', 'POST', $data);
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
