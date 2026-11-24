<?php

namespace Tests\Feature;

use App\Http\Controllers\EmployeeWageController;
use App\Models\EmployeeWageAccount;
use App\Models\EmployeeWageCycle;
use App\Models\EmployeeWageEntry;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EmployeeWageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('employee_wage_entries');
        Schema::dropIfExists('employee_wage_cycles');
        Schema::dropIfExists('employee_wage_accounts');
        Schema::dropIfExists('role_user');
        Schema::dropIfExists('roles');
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

        Schema::create('roles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name')->nullable();
            $table->string('label')->nullable();
            $table->timestamps();
        });

        Schema::create('role_user', function (Blueprint $table) {
            $table->integer('user_id');
            $table->integer('role_id');
        });

        Schema::create('employee_wage_accounts', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->integer('employee_id')->nullable();
            $table->string('employee_name');
            $table->string('account_type')->default('percentage');
            $table->double('default_rate')->nullable();
            $table->double('default_wage')->nullable();
            $table->string('status')->default(EmployeeWageAccount::STATUS_ACTIVE);
            $table->text('notes')->nullable();
            $table->integer('created_by');
            $table->timestamps();
        });

        Schema::create('employee_wage_cycles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->integer('employee_wage_account_id');
            $table->string('status')->default(EmployeeWageCycle::STATUS_OPEN);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->integer('closed_by')->nullable();
            $table->double('total_commissions')->default(0);
            $table->double('total_bonuses')->default(0);
            $table->double('total_additions')->default(0);
            $table->double('settled_amount')->default(0);
            $table->double('net_total')->default(0);
            $table->text('currency_totals')->nullable();
            $table->text('closing_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_wage_entries', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->integer('employee_wage_account_id');
            $table->integer('employee_wage_cycle_id');
            $table->date('date');
            $table->string('type');
            $table->string('calculation_method')->default(EmployeeWageEntry::METHOD_FIXED);
            $table->double('base_amount')->default(0);
            $table->double('rate')->nullable();
            $table->double('amount');
            $table->double('signed_amount');
            $table->string('currency', 3)->default(EmployeeWageEntry::CURRENCY_ILS);
            $table->double('balance_after')->default(0);
            $table->text('notes')->nullable();
            $table->integer('created_by');
            $table->integer('reversal_of_id')->nullable();
            $table->text('reversal_reason')->nullable();
            $table->timestamps();
        });
    }

    public function test_employee_wage_account_tracks_entries_reversal_close_and_archive(): void
    {
        $admin = $this->createUser('admin');
        $employee = $this->createUser('worker');

        $response = $this->controller()->store($this->request($admin, [
            'employee_id' => $employee->id,
            'account_type' => 'mixed',
            'default_rate' => 10,
            'default_wage' => 250,
            'notes' => 'wage setup',
        ]));

        $accountId = $response->getData(true)['id'];

        $account = EmployeeWageAccount::find($accountId);
        $this->assertSame('worker', $account->employee_name);
        $this->assertSame('mixed', $account->account_type);
        $this->assertSame(10.0, (float) $account->default_rate);
        $this->assertSame(250.0, (float) $account->default_wage);
        $this->assertSame(1, EmployeeWageCycle::where('employee_wage_account_id', $accountId)->where('status', EmployeeWageCycle::STATUS_OPEN)->count());

        $this->controller()->addEntry($this->request($admin, [
            'date' => '2026-08-31',
            'type' => EmployeeWageEntry::TYPE_COMMISSION,
            'calculation_method' => EmployeeWageEntry::METHOD_PERCENTAGE,
            'base_amount' => 1000,
            'rate' => 10,
            'notes' => 'sale commission',
        ]), $accountId);

        $this->controller()->addEntry($this->request($admin, [
            'date' => '2026-08-31',
            'type' => EmployeeWageEntry::TYPE_BONUS,
            'calculation_method' => EmployeeWageEntry::METHOD_FIXED,
            'amount' => 25,
            'notes' => 'bonus',
        ]), $accountId);

        $cycle = EmployeeWageCycle::where('employee_wage_account_id', $accountId)->where('status', EmployeeWageCycle::STATUS_OPEN)->first();

        $this->assertSame(125.0, (float) $cycle->fresh()->net_total);
        $this->assertSame(100.0, (float) $cycle->fresh()->total_commissions);
        $this->assertSame(25.0, (float) $cycle->fresh()->total_bonuses);
        $commission = EmployeeWageEntry::where('type', EmployeeWageEntry::TYPE_COMMISSION)->first();
        $bonus = EmployeeWageEntry::where('type', EmployeeWageEntry::TYPE_BONUS)->first();
        $this->assertSame(100.0, (float) $commission->amount);
        $this->assertSame(100.0, (float) $commission->balance_after);
        $this->assertSame(25.0, (float) $bonus->amount);
        $this->assertSame(125.0, (float) $bonus->balance_after);

        $this->controller()->reverse($this->request($admin, [
            'reversal_reason' => 'mistake',
        ]), $commission->id);

        $this->assertSame(25.0, (float) $cycle->fresh()->net_total);
        $reversal = EmployeeWageEntry::where('type', EmployeeWageEntry::TYPE_REVERSAL)->first();
        $this->assertSame(-100.0, (float) $reversal->signed_amount);
        $this->assertSame($commission->id, $reversal->reversal_of_id);
        $this->assertSame('mistake', $reversal->reversal_reason);

        $show = $this->controller()->show($this->request($admin), $accountId)->getData(true);

        $this->assertSame(25.0, (float) $show['totals']['net_total']);
        $this->assertCount(3, $show['entries']);

        $this->controller()->closeCycle($this->request($admin, [
            'settled_amount' => 25,
            'closing_notes' => 'paid in full',
        ]), $accountId);

        $closedCycle = $cycle->fresh();
        $this->assertSame(EmployeeWageCycle::STATUS_CLOSED, $closedCycle->status);
        $this->assertSame(25.0, (float) $closedCycle->net_total);
        $this->assertSame(25.0, (float) $closedCycle->settled_amount);
        $this->assertSame('paid in full', $closedCycle->closing_notes);
        $this->assertSame(1, EmployeeWageCycle::where('employee_wage_account_id', $accountId)->where('status', EmployeeWageCycle::STATUS_OPEN)->count());

        $archive = $this->controller()->show($this->request($admin), $accountId)->getData(true)['archive'];

        $this->assertCount(1, $archive);
        $this->assertSame('25.00', $archive[0]['settled_amount']);
    }

    public function test_percentage_entry_requires_positive_calculated_amount(): void
    {
        $admin = $this->createUser('admin');
        $account = EmployeeWageAccount::create([
            'Ref' => 'EWA_0001',
            'employee_name' => 'Manual worker',
            'account_type' => 'percentage',
            'created_by' => $admin->id,
        ]);
        EmployeeWageCycle::create([
            'Ref' => 'EWC_0001',
            'employee_wage_account_id' => $account->id,
            'status' => EmployeeWageCycle::STATUS_OPEN,
            'started_at' => Carbon::now(),
        ]);

        $this->expectException(ValidationException::class);

        $this->controller()->addEntry($this->request($admin, [
            'date' => '2026-08-31',
            'type' => EmployeeWageEntry::TYPE_COMMISSION,
            'calculation_method' => EmployeeWageEntry::METHOD_PERCENTAGE,
            'base_amount' => 0,
            'rate' => 10,
        ]), $account->id);
    }

    private function controller(): EmployeeWageController
    {
        return app(EmployeeWageController::class);
    }

    private function request(User $user, array $data = []): Request
    {
        Auth::login($user);

        $request = Request::create('/api/employee-wages', 'POST', $data);
        $request->setUserResolver(function () use ($user) {
            return $user;
        });

        return $request;
    }

    private function createUser(string $username): User
    {
        return User::create([
            'firstname' => ucfirst($username),
            'lastname' => 'User',
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => bcrypt('password'),
            'phone' => '000',
            'role_id' => 1,
            'statut' => 1,
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);
    }
}
