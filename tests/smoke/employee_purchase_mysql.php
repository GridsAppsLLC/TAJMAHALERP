<?php

use App\Models\Client;
use App\Models\EmployeePurchaseAccount;
use App\Models\PurchaseEmployee;
use App\Services\EmployeePurchaseClientService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__ . '/../../vendor/autoload.php';
$app = require __DIR__ . '/../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

// This script is exclusively for the disposable MySQL service in GitHub Actions.
if (getenv('GITHUB_ACTIONS') !== 'true' ||
    !$app->environment('testing') ||
    config('database.default') !== 'mysql' ||
    DB::connection()->getDatabaseName() !== 'employee_pr_check' ||
    DB::selectOne('SELECT DATABASE() AS db')->db !== 'employee_pr_check') {
    throw new RuntimeException('Refusing to run outside the disposable CI database.');
}
foreach (['clients', 'purchase_employees', 'employee_purchase_accounts'] as $table) {
    if (Schema::hasTable($table)) {
        throw new RuntimeException('Expected empty CI schema, found ' . $table);
    }
}
$migrations = [
    '2021_03_08_020247_create_clients_table.php' => 'CreateClientsTable',
    '2026_08_28_000001_add_rewards_fields_to_clients_table.php' => 'AddRewardsFieldsToClientsTable',
    '2026_08_29_000004_create_employee_purchase_accounts_table.php' => 'CreateEmployeePurchaseAccountsTable',
    '2026_09_30_000003_create_purchase_employees_table.php' => 'CreatePurchaseEmployeesTable',
    '2026_12_05_000001_add_client_id_to_purchase_employees.php' => 'AddClientIdToPurchaseEmployees',
];
foreach ($migrations as $file => $class) {
    require_once database_path('migrations/' . $file);
}
foreach (array_slice($migrations, 0, -1) as $class) {
    (new $class())->up();
}
$check = function ($condition, $message) {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: " . $message . PHP_EOL;
};
$reject = function (callable $operation, $message) use ($check) {
    try {
        $operation();
    } catch (QueryException $e) {
        $check((string) $e->getCode() === '23000', $message);
        return;
    }
    throw new RuntimeException('Expected constraint rejection: ' . $message);
};

$old = Client::create(['code' => 3, 'name' => 'Legacy customer', 'city' => '-', 'phone' => '-']);
$old->deleted_at = now();
$old->save();
$employee = PurchaseEmployee::create(['name' => 'Employee', 'code' => '3', 'phone' => '123']);
$other = PurchaseEmployee::create(['name' => 'Other employee', 'code' => '4', 'phone' => '456']);
$migration = new AddClientIdToPurchaseEmployees();
$migration->up();
$check(Schema::hasColumn('purchase_employees', 'client_id'), 'Migration adds client_id');
$check($employee->fresh()->client_id === null, 'Existing employee is preserved with null mapping');
$service = app(EmployeePurchaseClientService::class);
$account = new EmployeePurchaseAccount(['employee_id' => $employee->id]);
$mapped = $service->resolve($account);
$check($mapped->id !== $old->id && $mapped->name === 'Employee', 'Mapping never adopts colliding deleted customer');
$check($mapped->id === $service->resolve($account)->id, 'Stable mapping across repeated resolutions');
$check($old->fresh()->name === 'Legacy customer' && $old->fresh()->deleted_at !== null, 'Existing customer is unchanged');
$reject(function () use ($other, $mapped) {
    DB::table('purchase_employees')->where('id', $other->id)->update(['client_id' => $mapped->id]);
}, 'Unique constraint prevents shared mapping');
$reject(function () use ($other) {
    DB::table('purchase_employees')->where('id', $other->id)->update(['client_id' => 2147483647]);
}, 'Foreign key rejects nonexistent customer');
$reject(function () use ($mapped) {
    DB::table('clients')->where('id', $mapped->id)->delete();
}, 'Foreign key prevents hard deletion of mapped customer');
$migration->down();
$check(!Schema::hasColumn('purchase_employees', 'client_id'), 'Migration rollback removes mapping column');
$check(PurchaseEmployee::count() === 2 && Client::count() === 2, 'Rollback preserves source rows');
echo "MySQL migration and mapping smoke checks passed." . PHP_EOL;
