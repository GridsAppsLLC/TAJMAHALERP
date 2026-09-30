<?php

namespace Tests\Feature;

use App\Http\Controllers\ChinaContainerController;
use App\Http\Controllers\ChinaItemCategoryController;
use App\Models\ChinaContainer;
use App\Models\ChinaContainerEntry;
use App\Models\ChinaItemCategory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * تيست شحنة الصين 🇨🇳 — يغطّي التعديلات المطلوبة:
 * 1  رقم الكونتينر = الباركود الداخلي، يبدأ بـ CN، متسلسل، Unique، غير قابل للتغيير.
 * 4  حذف سعر صرف الين (rmb_rate يبقى 0 دائماً).
 * 5  معامل المصروف التقديري = 0.7.
 * 6  إدارة تصنيفات الأصناف (Drop-down List) + إضافة/تعديل/حذف.
 * 7  إدخال الصنف: التصنيف + الكمية + سعر القطعة RMB، مع حساب الإجمالي تلقائياً.
 * 8  نتيجة التصنيفات: اسم الصنف / إجمالي القطع / إجمالي RMB / معدل سعر القطعة RMB.
 * 10 معدل سعر القطعة بالشيكل بعد المصروف = معدل RMB × 0.7.
 * 11 التكلفة النهائية بالشيكل بعد المصروف = عدد القطع × معدل القطعة بالشيكل بعد المصروف.
 * 12 الفلترة حسب رقم الكونتينر / التاريخ / اسم الصنف.
 */
class ChinaShipmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('china_container_entries');
        Schema::dropIfExists('china_containers');
        Schema::dropIfExists('china_item_categories');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table) {
            $table->increments('id');
            $table->string('firstname')->nullable();
            $table->string('lastname')->nullable();
            $table->string('username')->nullable();
            $table->string('email')->nullable();
            $table->string('password')->nullable();
            $table->string('phone')->nullable();
            $table->integer('role_id')->nullable();
            $table->boolean('statut')->default(1);
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('china_containers', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->string('number')->nullable()->unique();
            $table->string('name')->nullable();
            $table->date('date');
            $table->string('shipping_worker_name')->nullable();
            $table->string('barcode')->nullable();
            $table->decimal('rmb_rate', 15, 3)->default(0);
            $table->decimal('expense_factor', 15, 3)->default(0);
            $table->boolean('approved')->default(false);
            $table->text('notes')->nullable();
            $table->integer('created_by');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('china_container_entries', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('china_container_id');
            $table->string('category');
            $table->integer('quantity')->default(0);
            $table->decimal('unit_price_rmb', 15, 2)->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('china_item_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->unique();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /** البند 1 + 4 + 5: رقم CN متسلسل Unique، الباركود = الرقم، rmb_rate=0، المعامل 0.7. */
    public function test_container_number_is_auto_generated_sequential_unique_and_immutable(): void
    {
        $admin = $this->admin();

        $firstId = $this->store($admin, ['name' => 'كونتينر أول', 'date' => '2026-09-01'])['id'];
        $secondId = $this->store($admin, ['name' => 'كونتينر ثاني', 'date' => '2026-09-02'])['id'];

        $first = ChinaContainer::find($firstId);
        $second = ChinaContainer::find($secondId);

        // يبدأ بـ CN ومتسلسل
        $this->assertMatchesRegularExpression('/^CN\d{4,}$/', $first->number);
        $this->assertMatchesRegularExpression('/^CN\d{4,}$/', $second->number);
        $this->assertNotSame($first->number, $second->number, 'رقم الكونتينر يجب أن يكون فريداً');

        // الرقم = الباركود الداخلي
        $this->assertSame($first->number, $first->barcode);
        $this->assertSame($first->number, $first->Ref);

        // البند 4: لا يوجد سعر صرف — يبقى 0
        $this->assertSame(0.0, (float) $first->rmb_rate);

        // البند 5: معامل المصروف الافتراضي 0.7
        $this->assertSame(0.7, (float) $first->expense_factor);

        // البند 1: الرقم المتسلسل غير قابل للتغيير حتى لو حاول المستخدم إرساله
        $original = $first->number;
        $this->controller()->update(
            $this->request($admin, ['name' => 'اسم جديد', 'date' => '2026-09-05', 'number' => 'CN9999']),
            $first->id
        );
        $this->assertSame($original, $first->fresh()->number, 'رقم الكونتينر لا يمكن تغييره');
        $this->assertSame($original, $first->fresh()->barcode);
    }

    /** البنود 7 + 8 + 10 + 11: الحسابات لكل صنف بعد المصروف. */
    public function test_category_breakdown_and_totals_after_expense(): void
    {
        $admin = $this->admin();

        $id = $this->store($admin, [
            'name' => 'كونتينر الحسابات',
            'date' => '2026-09-10',
            'entries' => [
                // نفس الصنف بسعرين مختلفين → يتجمّع: 20 قطعة، 500 RMB، معدل 25
                ['category' => 'شال', 'quantity' => 10, 'unit_price_rmb' => 30],
                ['category' => 'شال', 'quantity' => 10, 'unit_price_rmb' => 20],
                // صنف آخر: 5 قطع، 500 RMB، معدل 100
                ['category' => 'جاكيت', 'quantity' => 5, 'unit_price_rmb' => 100],
            ],
        ])['id'];

        $summary = $this->controller()->show($this->request($admin), $id)->getData(true)['container']['summary'];

        // الإجماليات العامة
        $this->assertSame(2, (int) $summary['categoryCount']);
        $this->assertSame(25, (int) $summary['totalPieces']);
        $this->assertSame(1000.0, (float) $summary['totalRmb']);
        $this->assertSame(0.7, (float) $summary['expenseFactor']);
        // البند 11 (إجمالي): 1000 × 0.7 = 700
        $this->assertSame(700.0, (float) $summary['finalTotalIls']);

        // البند 8: تفصيل التصنيفات
        $this->assertArrayHasKey('categories', $summary);
        $byName = collect($summary['categories'])->keyBy('name');

        $shawl = $byName['شال'];
        $this->assertSame(20, (int) $shawl['totalPieces']);
        $this->assertSame(500.0, (float) $shawl['totalRmb']);
        $this->assertSame(25.0, (float) $shawl['avgUnitRmb']);            // 500 ÷ 20
        $this->assertSame(17.5, (float) $shawl['unitPriceIlsAfterExpense']); // 25 × 0.7
        $this->assertSame(350.0, (float) $shawl['finalCostIlsAfterExpense']); // 20 × 17.5

        $jacket = $byName['جاكيت'];
        $this->assertSame(5, (int) $jacket['totalPieces']);
        $this->assertSame(500.0, (float) $jacket['totalRmb']);
        $this->assertSame(100.0, (float) $jacket['avgUnitRmb']);
        $this->assertSame(70.0, (float) $jacket['unitPriceIlsAfterExpense']);  // 100 × 0.7
        $this->assertSame(350.0, (float) $jacket['finalCostIlsAfterExpense']); // 5 × 70

        // مجموع التكلفة النهائية للأصناف = الإجمالي العام
        $this->assertSame(700.0, collect($summary['categories'])->sum(function ($c) {
            return (float) $c['finalCostIlsAfterExpense'];
        }));
    }

    /** البند 12: الفلترة حسب رقم الكونتينر / التاريخ / اسم الصنف. */
    public function test_filtering_by_number_date_and_category(): void
    {
        $admin = $this->admin();

        $a = $this->store($admin, [
            'name' => 'A', 'date' => '2026-09-01',
            'entries' => [['category' => 'شال', 'quantity' => 5, 'unit_price_rmb' => 10]],
        ])['id'];
        $b = $this->store($admin, [
            'name' => 'B', 'date' => '2026-09-15',
            'entries' => [['category' => 'جاكيت', 'quantity' => 5, 'unit_price_rmb' => 10]],
        ])['id'];
        $c = $this->store($admin, [
            'name' => 'C', 'date' => '2026-09-15',
            'entries' => [['category' => 'شال', 'quantity' => 3, 'unit_price_rmb' => 10]],
        ])['id'];

        $numberA = ChinaContainer::find($a)->number;

        // فلترة حسب رقم الكونتينر
        $byNumber = $this->indexIds($admin, ['number' => $numberA]);
        $this->assertSame([$a], $byNumber);

        // نفس الحقل يبحث باسم الكونتينر أيضاً، ويبقى مقيّداً بباقي الفلاتر
        $this->assertSame([$b], $this->indexIds($admin, ['number' => 'B']));
        $this->assertSame([], $this->indexIds($admin, ['number' => $numberA, 'date' => '2026-09-15']));

        // فلترة حسب التاريخ
        $byDate = $this->indexIds($admin, ['date' => '2026-09-15']);
        sort($byDate);
        $this->assertSame([$b, $c], $byDate);

        // فلترة حسب اسم الصنف — يظهر كل كونتينر يحتوي هذا الصنف
        $byCategory = $this->indexIds($admin, ['category' => 'شال']);
        sort($byCategory);
        $this->assertSame([$a, $c], $byCategory);
    }

    /** البند 6: تصنيفات الأصناف الافتراضية + إضافة/تعديل/حذف. */
    public function test_item_categories_defaults_and_crud(): void
    {
        $admin = $this->admin();

        // القائمة الافتراضية تُجهَّز مسبقاً
        $categories = $this->categoryController()->index($this->request($admin))->getData(true)['categories'];
        $names = collect($categories)->pluck('name')->all();
        foreach (['شال', 'جاكيت', 'بلوزة صوف', 'بنطلون'] as $expected) {
            $this->assertContains($expected, $names);
        }

        // إضافة صنف جديد
        $created = $this->categoryController()->store($this->request($admin, ['name' => 'قبعة']))->getData(true);
        $this->assertTrue($created['success']);
        $newId = $created['category']['id'];
        $this->assertDatabaseHasCategory('قبعة');

        // ربط حركة بالتصنيف ثم تعديل الاسم → تُحدَّث الحركات
        ChinaContainerEntry::create([
            'china_container_id' => 1, 'category' => 'قبعة', 'quantity' => 1, 'unit_price_rmb' => 5,
        ]);
        $this->categoryController()->update($this->request($admin, ['name' => 'قبعة شتوية']), $newId);
        $this->assertSame('قبعة شتوية', ChinaItemCategory::find($newId)->name);
        $this->assertSame(1, ChinaContainerEntry::where('category', 'قبعة شتوية')->count());
        $this->assertSame(0, ChinaContainerEntry::where('category', 'قبعة')->count());

        // حذف الصنف
        $this->categoryController()->destroy($this->request($admin), $newId);
        $this->assertNull(ChinaItemCategory::find($newId));
    }

    // ------------------------------- Helpers -------------------------------

    private function assertDatabaseHasCategory(string $name): void
    {
        $this->assertSame(1, ChinaItemCategory::where('name', $name)->count());
    }

    private function indexIds(User $admin, array $filters): array
    {
        $containers = $this->controller()->index($this->request($admin, $filters))->getData(true)['containers'];

        return collect($containers)->pluck('id')->all();
    }

    private function store(User $admin, array $data): array
    {
        return $this->controller()->store($this->request($admin, $data))->getData(true);
    }

    private function controller(): ChinaContainerController
    {
        return app(ChinaContainerController::class);
    }

    private function categoryController(): ChinaItemCategoryController
    {
        return app(ChinaItemCategoryController::class);
    }

    private function request(User $user, array $data = []): Request
    {
        Auth::login($user);

        $request = Request::create('/api/china-containers', 'POST', $data);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $request;
    }

    private function admin(): User
    {
        return User::create([
            'firstname' => 'Admin',
            'lastname' => 'User',
            'username' => 'admin',
            'email' => 'admin@example.test',
            'password' => bcrypt('password'),
            'phone' => '000',
            'role_id' => 1,
            'statut' => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
    }
}
