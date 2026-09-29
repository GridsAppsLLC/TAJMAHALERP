<?php

namespace Tests\Feature;

use App\Http\Controllers\CashierDiscrepancyController;
use App\Models\CashierDiscrepancyCycle;
use App\Models\CashierDiscrepancyEntry;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CashierDiscrepancyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('cashier_discrepancy_entries');
        Schema::dropIfExists('cashier_discrepancy_cycles');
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

        Schema::create('cashier_discrepancy_cycles', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->string('status')->default(CashierDiscrepancyCycle::STATUS_OPEN);
            $table->timestamp('started_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->integer('closed_by')->nullable();
            $table->double('total_overage')->default(0);
            $table->double('total_shortage')->default(0);
            $table->double('net_total')->default(0);
            $table->text('closing_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('cashier_discrepancy_entries', function (Blueprint $table) {
            $table->increments('id');
            $table->string('Ref')->unique();
            $table->integer('cycle_id');
            $table->integer('cashier_id')->nullable();
            $table->string('cashier_name');
            $table->date('date');
            $table->string('shift')->nullable();
            $table->string('type');
            $table->double('amount');
            $table->double('signed_amount');
            $table->double('balance_after')->default(0);
            $table->string('cash_closing_ref')->nullable();
            $table->text('notes')->nullable();
            $table->integer('created_by');
            $table->integer('reversal_of_id')->nullable();
            $table->text('reversal_reason')->nullable();
            $table->timestamps();
        });
    }

    public function test_cashier_discrepancy_cycle_tracks_entries_reversals_and_close(): void
    {
        $admin = $this->createUser('admin');
        $cashier = $this->createUser('cashier');

        $this->controller()->store($this->request($admin, [
            'cashier_id' => $cashier->id,
            'date' => '2026-08-31',
            'type' => CashierDiscrepancyEntry::TYPE_SHORTAGE,
            'amount' => 50,
            'shift' => 'صباحي',
            'cash_closing_ref' => 'close-1',
        ]));

        $this->controller()->store($this->request($admin, [
            'cashier_name' => 'Manual cashier',
            'date' => '2026-08-31',
            'type' => CashierDiscrepancyEntry::TYPE_OVERAGE,
            'amount' => 20,
        ]));

        $cycle = CashierDiscrepancyCycle::where('status', CashierDiscrepancyCycle::STATUS_OPEN)->first();

        $this->assertSame(-30.0, (float) $cycle->fresh()->net_total);
        $this->assertSame(-50.0, (float) $cycle->fresh()->total_shortage);
        $this->assertSame(20.0, (float) $cycle->fresh()->total_overage);
        $this->assertDatabaseHas('cashier_discrepancy_entries', [
            'cashier_name' => 'cashier',
            'signed_amount' => -50,
            'balance_after' => -50,
        ]);

        $firstEntry = CashierDiscrepancyEntry::where('type', CashierDiscrepancyEntry::TYPE_SHORTAGE)->first();
        $this->controller()->reverse($this->request($admin, [
            'reversal_reason' => 'mistake',
        ]), $firstEntry->id);

        $this->assertSame(20.0, (float) $cycle->fresh()->net_total);
        $this->assertDatabaseHas('cashier_discrepancy_entries', [
            'type' => CashierDiscrepancyEntry::TYPE_REVERSAL,
            'signed_amount' => 50,
            'reversal_of_id' => $firstEntry->id,
        ]);

        $this->controller()->closeCycle($this->request($admin, [
            'closing_notes' => 'end of day',
            'password' => 'Sami5621',
        ]));

        $this->assertDatabaseHas('cashier_discrepancy_cycles', [
            'id' => $cycle->id,
            'status' => CashierDiscrepancyCycle::STATUS_CLOSED,
            'net_total' => 20,
            'closing_notes' => 'end of day',
        ]);
        $this->assertSame(1, CashierDiscrepancyCycle::where('status', CashierDiscrepancyCycle::STATUS_OPEN)->count());
    }

    public function test_close_cycle_requires_reset_password(): void
    {
        $admin = $this->createUser('admin');

        $this->expectException(ValidationException::class);

        $this->controller()->closeCycle($this->request($admin, [
            'closing_notes' => 'end of day',
            'password' => 'wrong',
        ]));
    }

    private function controller(): CashierDiscrepancyController
    {
        return app(CashierDiscrepancyController::class);
    }

    private function request(User $user, array $data = []): Request
    {
        Auth::login($user);

        $request = Request::create('/api/cashier-discrepancies', 'POST', $data);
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
