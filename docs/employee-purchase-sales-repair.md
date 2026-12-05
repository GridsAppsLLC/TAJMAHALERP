# Employee purchase sales mapping

Deploy the migration and application together after a verified database backup, in a maintenance window. Do not roll back the mapping migration after repairs without preserving mapping information.

1. Run `php artisan migrate --force` and `php artisan employee-purchases:repair-sales --dry-run`.
2. Review the report with the operator. An approved account pointing to a deleted sale is skipped; never restore its deleted_at directly. Verify stock and whether the purchase was cancelled.
3. With explicit approval, for an eligible reference run `php artisan employee-purchases:repair-sales --apply --ref=EP_0005`. Run dry-run again. Do not apply independently on multiple synchronized databases.
4. The repair only remaps sales.client_id and records an audit; it never changes sale details, stock, salary deductions or payment rows. Existing customer records and their unrelated sales are preserved.
5. Salary deductions are a separate accounting decision: approval can default the amount to the full invoice. Do not assume salary settlement happened or generate a cash payment.
6. Employee-generated sales cannot be edited or deleted directly through the sales update/delete actions; use the employee purchase workflow. Missing or deleted linked sales and sales with recorded payments require manual review before reopening.

Test: `vendor/bin/phpunit --filter EmployeePurchaseClientMappingTest` and the existing purchase/sales regression suite on a disposable test database. Also exercise approval, POS/PDF and bulk deletion in staging.

Safety review: dedicated employee accounts use an internal placeholder phone and cannot be renamed or deleted in the customer management endpoints. Reopening retains the historical sale header and refuses financial activity or incomplete sale lines. The employee test classes refuse persistent database connections. Do not run tests from the live release directory; use a disposable checkout and no production credentials.
