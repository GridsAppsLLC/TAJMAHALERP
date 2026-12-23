<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AddTajMainStoreCategories extends Migration
{
    public function up()
    {
        if (!Schema::hasColumns('categories', ['id', 'code', 'name', 'parent_id', 'created_at', 'updated_at', 'deleted_at'])) {
            throw new \RuntimeException('The existing ERP categories schema must be available before adding Taj catalog categories.');
        }

        // Names and codes are portable; never copy local category IDs or product links.
        $categories = [
            'TJC01' => 'البلايز',
            'TJC02' => 'القمصان',
            'TJC03' => 'البنطلونات',
            'TJC04' => 'الفساتين',
            'TJC05' => 'التنانير',
            'TJC06' => 'الأطقم',
            'TJC07' => 'الجاكيتات',
            'TJC08' => 'المعاطف',
            'TJC09' => 'البليزرات والبدلات',
            'TJC10' => 'الصوف والتريكو',
            'TJC11' => 'الهوديز والسويت شيرت',
            'TJC12' => 'الفيست والصدريات',
            'TJC13' => 'الملابس الرياضية',
            'TJC14' => 'الجمبسوت والسالوبيت',
            'TJC15' => 'ملابس المحجبات',
            'TJC16' => 'ملابس البيت والنوم',
            'TJC17' => 'اللانجري والملابس الداخلية',
            'TJC18' => 'المشدات',
            'TJC19' => 'ملابس الحمل والرضاعة',
            'TJC20' => 'ملابس السباحة',
            'TJC21' => 'الجرابات والكولونات',
            'TJC22' => 'الشالات والحجابات',
            'TJC23' => 'الإكسسوارات',
            'TJC24' => 'الحقائب',
            'TJC25' => 'الأحذية',
        ];

        DB::transaction(function () use ($categories) {
            foreach ($categories as $code => $name) {
                // Include soft-deleted records; do not restore, rename, or duplicate them.
                $byName = DB::table('categories')->whereRaw('TRIM(name) = ?', [$name])->get();
                if ($byName->isNotEmpty()) {
                    if (!$byName->contains(function ($category) {
                        return $category->deleted_at === null && (string) $category->parent_id === '0';
                    })) {
                        Log::warning('Taj category migration: existing name is not an active root category; staff review required.', ['code' => $code]);
                    }
                    continue;
                }

                // An occupied code may belong to an unrelated category or a previous rename.
                // Leave it untouched and require staff review rather than inventing a new ID/code.
                if (DB::table('categories')->where('code', $code)->exists()) {
                    Log::warning('Taj category migration: existing category code needs staff review.', ['code' => $code]);
                    continue;
                }

                $now = now();
                DB::table('categories')->insert([
                    'code' => $code,
                    'name' => $name,
                    'parent_id' => '0',
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ]);
            }
        });
    }

    public function down()
    {
        // Intentionally non-destructive: staff may have assigned real products after release.
        // Roll back code/feature flags without deleting categories or their references.
    }
}
