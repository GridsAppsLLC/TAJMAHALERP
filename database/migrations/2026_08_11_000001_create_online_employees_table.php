<?php

use App\Models\OnlineEmployee;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateOnlineEmployeesTable extends Migration
{
    public function up()
    {
        Schema::create('online_employees', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('display_name', 192)->unique();
            $table->boolean('statut')->default(1);
            $table->timestamps();
            $table->softDeletes();
        });

        foreach (OnlineEmployee::defaultNames() as $name) {
            OnlineEmployee::create(['display_name' => $name]);
        }
    }

    public function down()
    {
        Schema::dropIfExists('online_employees');
    }
}
