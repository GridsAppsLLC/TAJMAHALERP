<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class EnsurePaperSizeColumnOnSettingsTable extends Migration
{
    public function up()
    {
        // Legacy installations may already have this column outside migration history.
        if (!Schema::hasColumn('settings', 'paper_size')) {
            Schema::table('settings', function (Blueprint $table) {
                $table->string('paper_size', 191)->nullable()->default('style_roll');
            });
        }
    }

    public function down()
    {
        // Intentionally retain the column: it may have existed before this
        // migration, and dropping it would destroy existing print settings.
    }
}
