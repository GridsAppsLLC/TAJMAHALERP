<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
 */

/*auth middleware api passport token*/
Route::middleware('auth:api')->get('/user', function (Request $request) {
    return $request->user();
});

//--------------------------- Reset Password  ---------------------------

Route::group([
    'prefix' => 'password',
], function () {
    Route::post('create', 'PasswordResetController@create');
    Route::post('reset', 'PasswordResetController@reset');
});

Route::middleware(['auth:api', 'Is_Active'])->group(function () {

    //-------------------------- Clear Cache ---------------------------

    Route::get("Clear_Cache", "SettingsController@Clear_Cache");

    //-------------------------- Reports ---------------------------

    Route::get("report/client", "ReportController@Client_Report");
    Route::get("report/client/{id}", "ReportController@Client_Report_detail");
    Route::get("report/client_Sales", "ReportController@Sales_Client");
    Route::get("report/client_payments", "ReportController@Payments_Client");
    Route::get("report/client_quotations", "ReportController@Quotations_Client");
    Route::get("report/client_returns", "ReportController@Returns_Client");
    Route::get("report/client_Top_Clients", "ReportController@TopCustomers");
    Route::get("report/TopProducts_year", "ReportController@Top_Products_Year");
    Route::get("report/TopProducts_Month", "ReportController@TopProducts_Month");
    Route::get("report/provider", "ReportController@Providers_Report");
    Route::get("report/provider/{id}", "ReportController@Provider_Report_detail");
    Route::get("report/provider_purchases", "ReportController@Purchases_Provider");
    Route::get("report/provider_payments", "ReportController@Payments_Provider");
    Route::get("report/provider_returns", "ReportController@Returns_Provider");
    Route::get("report/ToProviders", "ReportController@ToProviders");
    Route::get("report/Sales", "ReportController@Report_Sales");
    Route::get("report/Cashiers", "ReportController@Report_Cashiers");
    Route::get("report/OnlineCashiers", "ReportController@Report_Online_Cashiers");
    Route::get("report/Purchases", "ReportController@Report_Purchases");
    Route::get("report/Items", "ReportController@Report_Items");
    Route::get("report/Get_last_Sales", "ReportController@Get_last_Sales");
    Route::get("report/stock_alert", "ReportController@Products_Alert");
    Route::get("report/Payment_chart", "ReportController@Payment_chart");
    Route::get("report/Warehouse_Report", "ReportController@Warehouse_Report");
    Route::get("report/Sales_Warehouse", "ReportController@Sales_Warehouse");
    Route::get("report/Quotations_Warehouse", "ReportController@Quotations_Warehouse");
    Route::get("report/Returns_Sale_Warehouse", "ReportController@Returns_Sale_Warehouse");
    Route::get("report/Returns_Purchase_Warehouse", "ReportController@Returns_Purchase_Warehouse");
    Route::get("report/Expenses_Warehouse", "ReportController@Expenses_Warehouse");
    Route::get("report/Warhouse_Count_Stock", "ReportController@Warhouse_Count_Stock");
    Route::get("report/Products_Count_Stock", "ReportController@Products_Count_Stock");
    Route::get("report/Warhouse_Value_Stock", "ReportController@Warhouse_Value_Stock");
    Route::get("report/report_today", "ReportController@report_today");
    Route::get("report/count_quantity_alert", "ReportController@count_quantity_alert");
    Route::get("report/ProfitAndLoss", "ReportController@ProfitAndLoss");
    Route::get("report/IncomeListReport", "ReportController@IncomeListReport");
    Route::get("report/IncomeListPDFReport", "ReportController@IncomeListPDFReport");
    Route::get("chart/SalesPurchasesChart", "ReportController@SalesPurchasesChart");
    Route::get("chart/report_with_echart", "ReportController@report_with_echart");
    Route::get("report/report_dashboard", "ReportController@report_dashboard");
    Route::get("report/dashboard_income_cards", "ReportController@DashboardIncomeCards");
    Route::get("report/customer_exchanges", "CustomerExchangeController@report");
    Route::get("report/employee-purchases", "EmployeePurchaseController@report");


    //------------------------------- CLIENTS --------------------------\\
    //------------------------------------------------------------------\\

    Route::get('clients/rewards/search', 'ClientController@rewardsSearch');
    Route::get('clients/rewards/settings', 'ClientController@rewardsSettings');
    Route::get('clients/rewards/report', 'ClientController@rewardsReport');
    Route::put('clients/rewards/settings', 'ClientController@updateRewardsSettings');
    Route::get('clients/{id}/rewards', 'ClientController@rewardsProfile');
    Route::post('clients/{id}/rewards/manual-adjust', 'ClientController@rewardsManualAdjust');
    Route::get('clients/{id}/exchanges', 'CustomerExchangeController@profile');
    Route::get('clients/{id}/exchanges/alert', 'CustomerExchangeController@alert');
    Route::resource('clients', 'ClientController');
    Route::get('clients/export/Excel', 'ClientController@exportExcel');
    Route::post('clients/import/csv', 'ClientController@import_clients');
    Route::get('Get_Clients_Without_Paginate', 'ClientController@Get_Clients_Without_Paginate');
    Route::post('clients/delete/by_selection', 'ClientController@delete_by_selection');


    //------------------------------- Providers --------------------------\\
    //--------------------------------------------------------------------\\

    Route::resource('providers', 'ProvidersController');
    Route::get('providers/export/Excel', 'ProvidersController@exportExcel');
    Route::post('providers/import/csv', 'ProvidersController@import_providers');
    Route::post('providers/delete/by_selection', 'ProvidersController@delete_by_selection');


    //---------------------- POS (point of sales) ----------------------\\
    //------------------------------------------------------------------\\

    Route::post('pos/CreatePOS', 'PosController@CreatePOS');
    Route::post('pos/calculTotal', 'PosController@CalculGrandTotal');
    Route::get('pos/client-deposit/{id}', 'PosController@ClientDeposit');
    Route::get('getArticlesByCategory/{id}', 'PosController@getArticlesByCategory');
    Route::get('GetProductsByParametre', 'PosController@GetProductsByParametre');
    Route::get('pos/GetELementPos', 'PosController@GetELementPos');
    Route::get('pos/barcode-status', 'PosController@BarcodeStatus');
    Route::get('pos/GetExtraDiscountDynamic', 'PosController@GetExtraDiscountDynamic');

    //------------------------------- RESERVATIONS --------------------------\\
    //-----------------------------------------------------------------------\\

    Route::get('reservations/elements', 'ReservationController@getElements');
    Route::post('reservations/{id}/cancel', 'ReservationController@cancel');
    Route::post('reservations/{id}/deliver', 'ReservationController@deliver');
    Route::resource('reservations', 'ReservationController')->only(['index', 'store', 'show', 'update']);
    Route::get('reservation-deposits/clients/search', 'ReservationDepositController@clients');
    Route::post('reservation-deposits/{id}/refund', 'ReservationDepositController@refund');
    Route::resource('reservation-deposits', 'ReservationDepositController')->only(['index', 'store', 'show']);

    //-------------------------- Employee Purchases --------------------------\\
    Route::resource('employee-purchase-employees', 'PurchaseEmployeeController')->only(['index', 'store', 'update', 'destroy']);
    Route::get('employee-purchases/elements', 'EmployeePurchaseController@elements');
    Route::post('employee-purchases/{id}/details', 'EmployeePurchaseController@addDetail');
    Route::put('employee-purchases/{accountId}/details/{detailId}', 'EmployeePurchaseController@updateDetail');
    Route::post('employee-purchases/{accountId}/details/{detailId}/return', 'EmployeePurchaseController@returnDetail');
    Route::post('employee-purchases/{id}/reopen', 'EmployeePurchaseController@reopen');
    Route::post('employee-purchases/{id}/approve', 'EmployeePurchaseController@approve');
    Route::post('employee-purchases/{id}/salary-deduction', 'EmployeePurchaseController@salaryDeduction');
    Route::resource('employee-purchases', 'EmployeePurchaseController')->only(['index', 'store', 'show']);

    //------------------------------- PRODUCTS --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('Products', 'ProductsController');
    Route::get('Products/export/Excel', 'ProductsController@export_Excel');
    Route::get('Items/export/Excel', 'ProductsController@export_Excel');
    Route::post('Products/import/csv', 'ProductsController@import_products');
    Route::get('Products/Warehouse/{id}', 'ProductsController@Products_by_Warehouse');
    Route::get('Products/Detail/{id}', 'ProductsController@Get_Products_Details');
    Route::get('Products/Stock/Alerts', 'ProductsController@Products_Alert');
    Route::get('Products/Get_element/barcode', 'ProductsController@Get_element_barcode');
    Route::get('Products/barcode/purchase', 'ProductsController@Get_barcode_purchase');
    Route::post('Products/delete/by_selection', 'ProductsController@delete_by_selection');

    //------------------------------- Category --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('categories', 'CategorieController');
    Route::get('Get_SubCategories_SubBase', 'CategorieController@Get_SubCategories_SubBase');
    Route::get('Get_SubSubCategories_SubBase', 'CategorieController@Get_SubSubCategories_SubBase');

    Route::post('categories/delete/by_selection', 'CategorieController@delete_by_selection');

    //------------------------------- SubCategory --------------------------\\
    //------------------------------------------------------------------\\
    Route::resource('sub_categories', 'SubCategorieController');
    Route::post('sub_categories/delete/by_selection', 'SubCategorieController@delete_by_selection');

    //------------------------------- SubSubCategory --------------------------\\
    //------------------------------------------------------------------\\
    Route::resource('sub_sub_categories', 'SubSubCategorieController');
    Route::post('sub_sub_categories/delete/by_selection', 'SubSubCategorieController@delete_by_selection');


    //------------------------------- Units --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('units', 'UnitsController');
    Route::get('Get_Units_SubBase', 'UnitsController@Get_Units_SubBase');
    Route::get('Get_sales_units', 'UnitsController@Get_sales_units');

    //------------------------------- Brands--------------------------\\
    //------------------------------------------------------------------\\
    Route::resource('brands', 'BrandsController');
    Route::post('brands/delete/by_selection', 'BrandsController@delete_by_selection');

    //------------------------------- Currencies --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('currencies', 'CurrencyController');
    Route::get('Get_Currencies/All', 'CurrencyController@Get_Currencies');
    Route::post('currencies/delete/by_selection', 'CurrencyController@delete_by_selection');


    //------------------------------- WAREHOUSES --------------------------\\

    Route::resource('warehouses', 'WarehouseController');
    Route::get('Get_Warehouses/All', 'WarehouseController@Get_Warehouses');
    Route::post('warehouses/delete/by_selection', 'WarehouseController@delete_by_selection');

    //------------------------------- PURCHASES --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('purchases', 'PurchasesController');
    Route::get('purchases/Payments/{id}', 'PurchasesController@Get_Payments');
    Route::post('purchases/send/email', 'PurchasesController@Send_Email');
    Route::post('purchases/send/sms', 'PurchasesController@Send_SMS');
    Route::get('purchases/export/Excel', 'PurchasesController@exportExcel');
    Route::post('purchases/delete/by_selection', 'PurchasesController@delete_by_selection');


    //------------------------------- Payments  Purchases --------------------------\\
    //------------------------------------------------------------------------------\\

    Route::resource('payment/purchase', 'PaymentPurchasesController');
    Route::get('payment/purchase/Number/Order', 'PaymentPurchasesController@getNumberOrder');
    Route::get('payment/purchase/export/Excel', 'PaymentPurchasesController@exportExcel');
    Route::post('payment/purchase/send/email', 'PaymentPurchasesController@SendEmail');
    Route::post('payment/purchase/send/sms', 'PaymentPurchasesController@Send_SMS');

    //-------------------------------  Sales --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('sales', 'SalesController');
    Route::get('sales/Change_to_Sale/{id}', 'SalesController@Elemens_Change_To_Sale');
    Route::get('sales/payments/{id}', 'SalesController@Payments_Sale');
    Route::post('sales/send/email', 'SalesController@Send_Email');
    Route::post('sales/send/sms', 'SalesController@Send_SMS');
    Route::get('sales/export/Excel', 'SalesController@exportExcel');
    Route::post('sales/delete/by_selection', 'SalesController@delete_by_selection');


    //------------------------------- Payments  Sales --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('payment/sale', 'PaymentSalesController');
    Route::get('payment/sale/Number/Order', 'PaymentSalesController@getNumberOrder');
    Route::get('payment/sale/export/Excel', 'PaymentSalesController@exportExcel');
    Route::post('payment/sale/send/email', 'PaymentSalesController@SendEmail');
    Route::post('payment/sale/send/sms', 'PaymentSalesController@Send_SMS');

    //------------------------------- Takes --------------------------\\
    //------------------------------------------------------------------\\
    Route::resource('takes', 'TakesController');
    Route::get('takes/export/Excel', 'TakesController@exportExcel');
    Route::post('takes/delete/by_selection', 'TakesController@delete_by_selection');
    Route::resource('take-categories', 'TakeCategoryController')->only(['index', 'store', 'update', 'destroy']);
    Route::post('take-categories/delete/by_selection', 'TakeCategoryController@delete_by_selection');

    //------------------------------- Cash Additions --------------------------\\
    //-----------------------------------------------------------------------\\
    Route::resource('cash-movement-reasons', 'CashMovementReasonController')->only(['index', 'store', 'update', 'destroy']);
    Route::get('cash-additions/lookup-sale', 'CashAdditionController@lookupSale');
    Route::get('cash-additions/{id}/edit-history', 'CashAdditionController@editHistory');
    Route::post('cash-additions/{id}/cancel', 'CashAdditionController@cancel');
    Route::resource('cash-additions', 'CashAdditionController')->only(['index', 'store', 'update']);

    //------------------------------- Cashier Discrepancies --------------------------\\
    Route::get('cashier-discrepancies/archive', 'CashierDiscrepancyController@archive');
    Route::get('cashier-discrepancies/report', 'CashierDiscrepancyController@report');
    Route::post('cashier-discrepancies/close-cycle', 'CashierDiscrepancyController@closeCycle');
    Route::post('cashier-discrepancies/{id}/reverse', 'CashierDiscrepancyController@reverse');
    Route::resource('cashier-discrepancies', 'CashierDiscrepancyController')->only(['index', 'store']);

    //------------------------------- Employee Wages --------------------------\\
    Route::post('employee-wages/{id}/entries', 'EmployeeWageController@addEntry');
    Route::post('employee-wages/{id}/close-cycle', 'EmployeeWageController@closeCycle');
    Route::post('employee-wages/entries/{id}/reverse', 'EmployeeWageController@reverse');
    Route::resource('employee-wages', 'EmployeeWageController')->only(['index', 'store', 'show']);

    //------------------------------- Turkey Shipments --------------------------\\
    Route::resource('turkey-shipments', 'TurkeyShipmentController')->only(['index', 'store', 'show', 'update', 'destroy']);

    //------------------------------- China Containers --------------------------\\
    Route::resource('china-item-categories', 'ChinaItemCategoryController')->only(['index', 'store', 'update', 'destroy']);
    Route::resource('china-containers', 'ChinaContainerController')->only(['index', 'store', 'show', 'update', 'destroy']);

    //------------------------------- Jordan Shipments --------------------------\\
    Route::resource('jordan-shipments', 'JordanShipmentController')->only(['index', 'store', 'show', 'update', 'destroy']);

    //------------------------------- Mobile Control (app reels) --------------------------\
    Route::get('mobile-reels/products', 'MobileReelController@products');
    Route::resource('mobile-reels', 'MobileReelController')->only(['index', 'store', 'update', 'destroy']);

    //------------------------------- Expenses --------------------------\\
    //------------------------------------------------------------------\\
    Route::resource('expenses', 'ExpensesController');
    Route::get('expenses/export/Excel', 'ExpensesController@exportExcel');
    Route::post('expenses/delete/by_selection', 'ExpensesController@delete_by_selection');


    //------------------------------- Expenses Category--------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('expensescategory', 'CategoryExpenseController');
    Route::post('expensescategory/delete/by_selection', 'CategoryExpenseController@delete_by_selection');


    //------------------------------- Quotations --------------------------\\
    //------------------------------------------------------------------\\
    Route::resource('quotations', 'QuotationsController');
    Route::post('quotations/sendQuote/email', 'QuotationsController@SendEmail');
    Route::post('quotations/export/pdf', 'QuotationsController@exportPdf');
    Route::post('quotations/send/sms', 'QuotationsController@Send_SMS');
    Route::get('quotations/export/Excel', 'QuotationsController@exportExcel');
    Route::post('quotations/delete/by_selection', 'QuotationsController@delete_by_selection');

    //------------------------------- Sales Return --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('returns/sale', 'SalesReturnController');
    Route::post('returns/sale/send/email', 'SalesReturnController@Send_Email');
    Route::post('returns/sale/send/sms', 'SalesReturnController@Send_SMS');
    Route::get('returns/sale/export/Excel', 'SalesReturnController@exportExcel');
    Route::get('returns/sale/payment/{id}', 'SalesReturnController@Payment_Returns');
    Route::post('returns/sale/delete/by_selection', 'SalesReturnController@delete_by_selection');

    //------------------------------- Purchases Return --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('returns/purchase', 'PurchasesReturnController');
    Route::post('returns/purchase/send/email', 'PurchasesReturnController@Send_Email');
    Route::post('returns/purchase/send/sms', 'PurchasesReturnController@Send_SMS');
    Route::get('returns/purchase/export/Excel', 'PurchasesReturnController@exportExcel');
    Route::get('returns/purchase/payment/{id}', 'PurchasesReturnController@Payment_Returns');
    Route::post('returns/purchase/delete/by_selection', 'PurchasesReturnController@delete_by_selection');

    //------------------------------- Payment Sale Returns --------------------------\\
    //--------------------------------------------------------------------------------\\

    Route::resource('payment/returns_sale', 'PaymentSaleReturnsController');
    Route::get('payment/returns_sale/Number/order', 'PaymentSaleReturnsController@getNumberOrder');
    Route::get('payment/returns_sale/export/Excel', 'PaymentSaleReturnsController@exportExcel');
    Route::post('payment/returns_sale/send/email', 'PaymentSaleReturnsController@SendEmail');
    Route::post('payment/returns_sale/send/sms', 'PaymentSaleReturnsController@Send_SMS');

    //------------------------------- Payments Purchase Returns --------------------------\\
    //---------------------------------------------------------------------------------------\\

    Route::resource('payment/returns_purchase', 'PaymentPurchaseReturnsController');
    Route::get('payment/returns_purchase/Number/Order', 'PaymentPurchaseReturnsController@getNumberOrder');
    Route::get('payment/returns_purchase/export/Excel', 'PaymentPurchaseReturnsController@exportExcel');
    Route::post('payment/returns_purchase/send/email', 'PaymentPurchaseReturnsController@SendEmail');
    Route::post('payment/returns_purchase/send/sms', 'PaymentPurchaseReturnsController@Send_SMS');

    //------------------------------- Adjustments --------------------------\\
    //------------------------------------------------------------------\\

    Route::resource('adjustments', 'AdjustmentController');
    Route::get('adjustments/detail/{id}', 'AdjustmentController@Adjustment_detail');
    Route::get('adjustments/export/Excel', 'AdjustmentController@exportExcel');
    Route::post('adjustments/delete/by_selection', 'AdjustmentController@delete_by_selection');

    //------------------------------- Transfers --------------------------\\
    //--------------------------------------------------------------------\\
    Route::resource('transfers', 'TransferController');
    Route::get('transfers/export/Excel', 'TransferController@exportExcel');
    Route::post('transfers/delete/by_selection', 'TransferController@delete_by_selection');

    //------------------------------- Users --------------------------\\
    //------------------------------------------------------------------\\

    Route::get('GetUserAuth', 'UserController@GetUserAuth');
    Route::get("/GetPermissions", "UserController@GetPermissions");
    Route::get('users/online-employees', 'UserController@onlineEmployees');
    Route::post('users/online-employees', 'UserController@storeOnlineEmployee');
    Route::delete('users/online-employees/{id}', 'UserController@destroyOnlineEmployee');
    Route::resource('users', 'UserController');
    Route::put('users/Activated/{id}', 'UserController@IsActivated');
    Route::get('users/export/Excel', 'UserController@exportExcel');
    Route::get('users/Get_Info/Profile', 'UserController@GetInfoProfile');
    Route::put('updateProfile/{id}', 'UserController@updateProfile');

    //------------------------------- Permission Groups user -----------\\
    //------------------------------------------------------------------\\

    Route::resource('roles', 'PermissionsController');
    Route::resource('roles/check/Create_page', 'PermissionsController@Check_Create_Page');
    Route::get('getRoleswithoutpaginate', 'PermissionsController@getRoleswithoutpaginate');
    Route::post('roles/delete/by_selection', 'PermissionsController@delete_by_selection');


    //------------------------------- Settings ------------------------\\
    //------------------------------------------------------------------\\
    Route::resource('settings', 'SettingsController');
    Route::put('SMTP/{id}', 'SettingsController@updateSMTP');
    Route::post('SMTP', 'SettingsController@CreateSMTP');
    Route::get('getSettings', 'SettingsController@getSettings');
    Route::get('getSMTP', 'SettingsController@getSMTP');
    Route::get('get_sms_config', 'SettingsController@get_sms_config');


    Route::post('payment_gateway', 'SettingsController@Update_payment_gateway');
    Route::post('sms_config', 'SettingsController@sms_config');
    Route::get('Get_payment_gateway', 'SettingsController@Get_payment_gateway');

    //------------------------------- Backup --------------------------\\
    //------------------------------------------------------------------\\

    Route::get("GetBackup", "ReportController@GetBackup");
    Route::get("GenerateBackup", "ReportController@GenerateBackup");
    Route::get("DownloadBackup/{name}", "ReportController@DownloadBackup");
    Route::delete("DeleteBackup/{name}", "ReportController@DeleteBackup");

});

//-------------------------------  Print & PDF ------------------------\\
//------------------------------------------------------------------\\

Route::get('Sale_PDF/{id}', 'SalesController@Sale_PDF');
Route::get('Quote_PDF/{id}', 'QuotationsController@Quotation_pdf');
Route::get('Purchase_PDF/{id}', 'PurchasesController@Purchase_pdf');
Route::get('Return_sale_PDF/{id}', 'SalesReturnController@Return_pdf');
Route::get('Return_Purchase_PDF/{id}', 'PurchasesReturnController@Return_pdf');
Route::get('Payment_Purchase_PDF/{id}', 'PaymentPurchasesController@Payment_purchase_pdf');
Route::get('payment_Return_sale_PDF/{id}', 'PaymentSaleReturnsController@payment_return');
Route::get('payment_Return_Purchase_PDF/{id}', 'PaymentPurchaseReturnsController@payment_return');
Route::get('payment_Sale_PDF/{id}', 'PaymentSalesController@payment_sale');
Route::get('Sales/Print_Invoice/{id}', 'SalesController@Print_Invoice_POS');
Route::get('EmployeePurchases/Print_Invoice/{id}', 'EmployeePurchaseController@printInvoice');
Route::get('Purchase/Print_Invoice/{id}', 'PurchasesController@Print_Invoice_POS');
Route::get('Purchase_return/Print_Invoice/{id}', 'PurchasesReturnController@Print_Invoice_POS');

Route::get('ReturnSales/Print_Invoice/{id}', 'SalesReturnController@ReturnSales_Print_Invoice_POS');
