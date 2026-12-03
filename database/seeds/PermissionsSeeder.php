<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionsSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            foreach (self::definitions() as $id => $name) {
                // Preserve the identity (and soft-delete state) of existing permissions.
                if (DB::table('permissions')->where('name', $name)->exists()) {
                    continue;
                }

                $row = ['name' => $name];
                if (!DB::table('permissions')->where('id', $id)->exists()) {
                    $row['id'] = $id;
                }

                // Earlier migrations can occupy a historical numeric ID.
                DB::table('permissions')->insert($row);
            }
        });
    }

    public static function definitions(): array
    {
        return [
            1 => 'users_view',
            2 => 'users_edit',
            3 => 'record_view',
            4 => 'users_delete',
            5 => 'users_add',
            6 => 'permissions_edit',
            7 => 'permissions_view',
            8 => 'permissions_delete',
            9 => 'permissions_add',
            10 => 'products_delete',
            11 => 'products_view',
            12 => 'barcode_view',
            13 => 'products_edit',
            14 => 'products_add',
            15 => 'expense_add',
            16 => 'expense_delete',
            17 => 'expense_edit',
            18 => 'expense_view',
            19 => 'transfer_delete',
            20 => 'transfer_add',
            21 => 'transfer_view',
            22 => 'transfer_edit',
            23 => 'adjustment_delete',
            24 => 'adjustment_add',
            25 => 'adjustment_edit',
            26 => 'adjustment_view',
            27 => 'Sales_edit',
            28 => 'Sales_view',
            29 => 'Sales_delete',
            30 => 'Sales_add',
            31 => 'Purchases_edit',
            32 => 'Purchases_view',
            33 => 'Purchases_delete',
            34 => 'Purchases_add',
            35 => 'Quotations_edit',
            36 => 'Quotations_delete',
            37 => 'Quotations_add',
            38 => 'Quotations_view',
            39 => 'payment_sales_delete',
            40 => 'payment_sales_add',
            41 => 'payment_sales_edit',
            42 => 'payment_sales_view',
            43 => 'Purchase_Returns_delete',
            44 => 'Purchase_Returns_add',
            45 => 'Purchase_Returns_view',
            46 => 'Purchase_Returns_edit',
            47 => 'Sale_Returns_delete',
            48 => 'Sale_Returns_add',
            49 => 'Sale_Returns_edit',
            50 => 'Sale_Returns_view',
            51 => 'payment_purchases_edit',
            52 => 'payment_purchases_view',
            53 => 'payment_purchases_delete',
            54 => 'payment_purchases_add',
            55 => 'payment_returns_edit',
            56 => 'payment_returns_view',
            57 => 'payment_returns_delete',
            58 => 'payment_returns_add',
            59 => 'Customers_edit',
            60 => 'Customers_view',
            61 => 'Customers_delete',
            62 => 'Customers_add',
            63 => 'unit',
            64 => 'currency',
            65 => 'category',
            66 => 'backup',
            67 => 'warehouse',
            68 => 'brand',
            69 => 'setting_system',
            70 => 'Warehouse_report',
            72 => 'Reports_quantity_alerts',
            73 => 'Reports_profit',
            74 => 'Reports_suppliers',
            75 => 'Reports_customers',
            76 => 'Reports_purchase',
            77 => 'Reports_sales',
            78 => 'Reports_payments_purchase_Return',
            79 => 'Reports_payments_Sale_Returns',
            80 => 'Reports_payments_Purchases',
            81 => 'Reports_payments_Sales',
            82 => 'Suppliers_delete',
            83 => 'Suppliers_add',
            84 => 'Suppliers_edit',
            85 => 'Suppliers_view',
            86 => 'Pos_view',
            87 => 'product_import',
            88 => 'customers_import',
            89 => 'Suppliers_import',
            90 => 'Item_report',
            91 => 'employee_purchases_view',
            92 => 'employee_purchases_add',
            93 => 'employee_purchases_edit',
            94 => 'employee_purchases_delete',
            95 => 'employee_purchases_approve',
            96 => 'employee_purchases_report',
            97 => 'employee_wages_admin',
            98 => 'turkey_shipments_admin',
            99 => 'china_containers_admin',
            100 => 'jordan_shipments_admin',
            101 => 'cashier_discrepancies_admin',
            102 => 'cash_additions_admin',
            103 => 'reservation_deposits_admin',
            104 => 'reservations_admin',
            105 => 'mobile_control_admin',
        ];
    }
}
