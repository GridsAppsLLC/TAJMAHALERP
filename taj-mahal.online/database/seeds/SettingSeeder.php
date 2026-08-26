<?php

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
       // Insert some stuff
        DB::table('settings')->insert(
            array(
                'id' => 1,
                'email' => 'admin@example.com',
                'currency_id' => 1,
                'client_id' => 1,
                'warehouse_id' => Null,
                'CompanyName' => 'GridsApps',
                'CompanyPhone' => '00971 4 453 2605',
                'CompanyAdress' => 'Dubai – AlHabtour – Floor 21',
                'footer' => 'GridsApps  - Ultimate Inventory With POS',
                'developed_by' => 'GridsApps',
                'logo' => 'logo-default.png',
            )

        );
    }
}
