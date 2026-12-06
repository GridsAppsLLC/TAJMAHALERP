<?php

use App\Http\Controllers\CashAdditionController;
use App\Models\CashAddition;
use App\Models\ReservationDeposit;
use App\Models\Sale;
use App\Models\User;
use App\Services\ReservationDepositCashService;
use App\Services\ReservationDepositHistory;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (getenv('GITHUB_ACTIONS') !== 'true' || !$app->environment('testing') ||
    config('database.default') !== 'mysql' ||
    DB::connection()->getDatabaseName() !== 'employee_pr_check' ||
    DB::selectOne('SELECT DATABASE() AS db')->db !== 'employee_pr_check') {
    throw new RuntimeException('Refusing to run outside disposable CI MySQL.');
}

// Each worker boots an independent application and MySQL connection.
if (($argv[1] ?? '') === 'worker') {
    $sale = Sale::findOrFail((int) $argv[2]);
    DB::transaction(function () use ($sale) {
        // Deliberately establish a repeatable-read snapshot before the competing write.
        DB::table('cash_additions')->count();
        echo "READY\n";
        flush();
        if (trim((string) fgets(STDIN)) !== 'GO') {
            throw new RuntimeException('Missing worker release signal');
        }
        $paid = app(ReservationDepositCashService::class)->payFromDeposits($sale, 1);
        echo 'PAID=' . number_format($paid, 2, '.', '') . PHP_EOL;
    }, 1);
    exit(0);
}

$check = function ($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo 'PASS: ' . $message . PHP_EOL;
};
foreach (['reservations', 'reservation_deposits', 'reservation_deposit_logs', 'reservation_deposit_events',
    'cash_additions', 'cash_addition_edits', 'sales', 'payment_sales', 'users'] as $table) {
    $check(!Schema::hasTable($table), 'Disposable schema does not contain ' . $table);
}
$migrations = [
    '2026_08_29_000001_create_reservations_table.php' => 'CreateReservationsTable',
    '2026_08_29_000003_create_cash_additions_table.php' => 'CreateCashAdditionsTable',
    '2026_08_29_000012_create_reservation_deposits_table.php' => 'CreateReservationDepositsTable',
    '2026_08_29_000013_create_reservation_deposit_logs_table.php' => 'CreateReservationDepositLogsTable',
    '2026_09_08_000002_add_type_to_cash_additions_table.php' => 'AddTypeToCashAdditionsTable',
    '2026_11_11_000002_link_reservation_deposits_to_cash_additions.php' => 'LinkReservationDepositsToCashAdditions',
    '2026_12_06_000001_create_cash_addition_edits_table.php' => 'CreateCashAdditionEditsTable',
    '2026_12_06_000002_create_reservation_deposit_events_table.php' => 'CreateReservationDepositEventsTable',
];
foreach ($migrations as $file => $class) {
    require_once database_path('migrations/' . $file);
    (new $class())->up();
}
Schema::create('users', function (Blueprint $table) {
    $table->increments('id');
    $table->string('username');
});
DB::table('users')->insert(['id' => 1, 'username' => 'admin']);
Schema::create('sales', function (Blueprint $table) {
    $table->engine = 'InnoDB';
    $table->increments('id');
    $table->string('Ref')->unique();
    $table->integer('client_id');
    $table->decimal('GrandTotal', 14, 2);
    $table->decimal('paid_amount', 14, 2)->default(0);
    $table->timestamps();
});
Schema::create('payment_sales', function (Blueprint $table) {
    $table->engine = 'InnoDB';
    $table->increments('id');
    $table->integer('sale_id');
    $table->string('Ref');
    $table->timestamp('date');
    $table->string('Reglement');
    $table->decimal('montant', 14, 2);
    $table->decimal('change', 14, 2);
    $table->text('notes')->nullable();
    $table->integer('user_id');
    $table->timestamps();
    $table->softDeletes();
});

$deposit = DB::transaction(function () {
    $deposit = ReservationDeposit::create([
        'Ref' => 'DEP_0001', 'client_id' => 1, 'received_by' => 1,
        'amount' => 100, 'Reglement' => 'Cash', 'status' => ReservationDeposit::STATUS_ACTIVE, 'paid_at' => now(),
    ]);
    app(ReservationDepositCashService::class)->sync($deposit, 1);
    app(ReservationDepositHistory::class)->received($deposit, 1);
    return $deposit;
});
$saleA = Sale::create(['Ref' => 'SL_A', 'client_id' => 1, 'GrandTotal' => 60, 'paid_amount' => 0]);
$saleB = Sale::create(['Ref' => 'SL_B', 'client_id' => 1, 'GrandTotal' => 60, 'paid_amount' => 0]);

$workers = [];
try {
    foreach ([$saleA, $saleB] as $sale) {
        $pipes = [];
        $process = proc_open([PHP_BINARY, __FILE__, 'worker', (string) $sale->id], [
            0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w'],
        ], $pipes);
        if (!is_resource($process)) {
            throw new RuntimeException('Could not start MySQL worker');
        }
        stream_set_timeout($pipes[1], 30);
        $workers[] = [$process, $pipes];
        $check(trim((string) fgets($pipes[1])) === 'READY', 'Independent worker established snapshot');
    }
    // Both sessions read the same starting state before competing to spend it.
    foreach ($workers as [$process, $pipes]) {
        fwrite($pipes[0], "GO\n");
        fclose($pipes[0]);
    }
    $paid = [];
    foreach ($workers as &$worker) {
        [$process, $pipes] = $worker;
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $status = proc_close($process);
        $worker = null;
        $check($status === 0 && preg_match('/PAID=([0-9.]+)/', $output, $match), 'Worker committed: ' . trim($errors));
        $paid[] = (float) $match[1];
    }
    unset($worker);
} finally {
    foreach ($workers as $worker) {
        if ($worker) {
            [$process, $pipes] = $worker;
            foreach ($pipes as $pipe) {
                if (is_resource($pipe)) fclose($pipe);
            }
            if (is_resource($process)) {
                proc_terminate($process);
                proc_close($process);
            }
        }
    }
}
sort($paid);
$check($paid === [40.0, 60.0], 'Two competing sales consume exactly 100, never 120');
$check((float) DB::table('payment_sales')->sum('montant') === 100.0, 'Recorded invoice payments match deposit principal');
$check((float) app(ReservationDepositCashService::class)->clientDeposits(1)->sum('amount') === 0.0, 'No spendable deposit remains');
$balance = CashAddition::whereNotNull('reservation_deposit_id')->where('status', 'active')
    ->selectRaw("COALESCE(SUM(CASE WHEN type = 'deduction' THEN -amount ELSE amount END),0) AS balance")->value('balance');
$check((float) $balance === 0.0, 'Cash ledger reconciles after both sales');
$history = app(ReservationDepositHistory::class)->history($deposit->fresh());
$check($history['original_amount'] === '100.00' && $history['history_balance'] === '0.00', 'Original receipt and final history balance reconcile');
$check($history['history_events']->pluck('balance_after')->all() === ['100.00', '40.00', '0.00'], 'Append-only history follows both sales');
$check($history['history_events']->where('action', 'used')->pluck('sale_ref')->unique()->count() === 2, 'History links two distinct invoices');

$row = CashAddition::create([
    'Ref' => 'CashAdd_1111', 'date' => now(), 'user_id' => 1, 'created_by' => 1,
    'type' => 'addition', 'amount' => 25.50, 'reason' => 'Original', 'status' => 'active',
]);
$admin = new User(['username' => 'admin']);
$admin->id = 1;
$controller = app(CashAdditionController::class);
$method = new ReflectionMethod(CashAdditionController::class, 'editVersion');
$method->setAccessible(true);
$version = $method->invoke($controller, $row);
$request = Request::create('/api/cash-additions/' . $row->id, 'PUT', [
    'amount' => '31.75', 'reason' => 'Corrected', 'edit_reason' => 'Count adjustment', 'edit_version' => $version,
]);
$request->setUserResolver(function () use ($admin) { return $admin; });
$controller->update($request, $row->id);
$edit = DB::table('cash_addition_edits')->where('cash_addition_id', $row->id)->first();
$check((float) $row->fresh()->amount === 31.75 && (int) $edit->edited_by === 1, 'MySQL cash correction writes amount and audit atomically');
$check(json_decode($edit->before_values, true)['amount'] === '25.50' &&
    json_decode($edit->after_values, true)['amount'] === '31.75', 'Audit retains before and after values');
$rejected = false;
try {
    $controller->update($request, $row->id);
} catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
    $rejected = $e->getStatusCode() === 409;
}
$check($rejected && DB::table('cash_addition_edits')->count() === 1, 'Stale correction is rejected without duplicate audit');

// Rollback only on this disposable schema; source financial rows must survive.
$depositCount = ReservationDeposit::count();
$cashCount = CashAddition::count();
(new CreateReservationDepositEventsTable())->down();
(new CreateCashAdditionEditsTable())->down();
$check(!Schema::hasTable('reservation_deposit_events') && !Schema::hasColumn('reservation_deposits', 'root_deposit_id') &&
    !Schema::hasTable('cash_addition_edits'), 'New schema migrations roll back');
$check(ReservationDeposit::count() === $depositCount && CashAddition::count() === $cashCount, 'Rollback leaves financial source rows intact');
echo "MySQL financial concurrency and migration smoke checks passed.\n";
