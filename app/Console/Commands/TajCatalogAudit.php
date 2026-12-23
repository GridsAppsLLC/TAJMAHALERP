<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Read-only audit. Never imports, changes, or removes products, options, or images.
 * Media availability refers only to the machine serving public/images/products.
 */
class TajCatalogAudit extends Command
{
    protected $signature = 'taj:catalog-audit {--details : JSON lines for products needing review}';
    protected $description = 'Audit visible catalog attributes and local product image files without changing data';

    // These are review hints from explicit names, not verified fabric composition,
    // translations of product records, or instructions to create new options.
    private const NAME_HINTS = [
        'fabric' => [
            'Cotton' => ['قطن'], 'Linen' => ['كتان'], 'Wool' => ['صوف'],
            'Denim' => ['جينز'], 'Leather' => ['جلد'], 'Satin' => ['ساتان','ستان'],
            'Velvet' => ['مخمل'], 'Polyester' => ['بوليستر'], 'Chiffon' => ['شيفون'],
            'Silk' => ['حرير'], 'Fur' => ['فرو'], 'Suede' => ['شمواه','شومواه'],
            'Lace' => ['دنتيل'], 'Modal' => ['مودال'], 'Georgette' => ['جورجيت'],
            'Organza' => ['اورجنزا','أورجنزا'], 'Lycra' => ['لايكرا'],
            'Corduroy' => ['كوردروي'], 'Cashmere' => ['كشميري'],
        ],
        'season' => [
            'Summer' => ['صيفي'], 'Winter' => ['شتوي'],
            'Spring' => ['ربيعي'], 'Autumn' => ['خريفي'],
        ],
        'pattern' => [
            'Solid' => ['سادة','ساده'], 'Striped' => ['مخطط'], 'Checked' => ['كاروهات'],
        ],
        'occasion' => ['Evening' => ['سهرة','سهره'], 'Sports' => ['سبورت','رياضي']],
    ];

    public function handle()
    {
        $disk = Storage::disk('local');
        $settings = $disk->exists('taj-store-settings.json')
            ? json_decode($disk->get('taj-store-settings.json'), true) : [];
        // Fail closed if the storefront settings are invalid; do not overstate visibility.
        if (!is_array($settings)) {
            $this->error('Store settings are invalid; no audit was run.');
            return 1;
        }
        $hidden = array_values(array_unique(array_filter(array_map('intval', explode(',', (string) ($settings['hidden_ids'] ?? ''))))));
        $metadataReady = Schema::hasTable('taj_product_options') && Schema::hasTable('taj_catalog_options');
        $options = $metadataReady ? DB::table('taj_catalog_options')->where('field','<>','collection')
            ->get(['id','field','en'])->groupBy('field') : collect();

        $summary = [
            'read_only' => true,
            'scope' => 'active/non-deleted/non-hidden products; image files on this node only',
            'metadata_tables_available' => $metadataReady,
            'visible_products' => 0,
            'with_attributes' => $metadataReady ? 0 : null,
            'without_attributes' => $metadataReady ? 0 : null,
            'without_attributes_with_name_hints' => $metadataReady ? 0 : null,
            'without_attributes_without_name_hints' => $metadataReady ? 0 : null,
            'without_registered_image' => 0,
            'registered_no_usable_local_image' => 0,
            'partially_usable_images' => 0,
            'all_registered_images_usable' => 0,
            'missing_file_references' => 0,
            'unusable_file_references' => 0,
        ];

        DB::table('products')->whereNull('deleted_at')->whereNotIn('id',$hidden)
            ->where(function ($q) {
                $q->where('is_active',1)->orWhereNull('is_active');
            })->select(['id','name','code','image'])->chunkById(250, function ($products) use (&$summary, $metadataReady, $options) {
                $assignments = $metadataReady ? DB::table('taj_product_options as p')
                    ->join('taj_catalog_options as o','o.id','=','p.option_id')
                    ->where('o.field','<>','collection')->whereIn('p.product_id',$products->pluck('id')->all())
                    ->distinct()->pluck('p.product_id')->map(function ($id) { return (int) $id; })->flip() : collect();
                foreach ($products as $product) {
                    $summary['visible_products']++;
                    $metadataMissing = $metadataReady ? !$assignments->has((int) $product->id) : null;
                    $hints = [];
                    if ($metadataReady) {
                        $summary[$metadataMissing ? 'without_attributes' : 'with_attributes']++;
                        if ($metadataMissing) {
                            $hints = $this->nameHints($product->name, $options);
                            $summary[$hints ? 'without_attributes_with_name_hints' : 'without_attributes_without_name_hints']++;
                        }
                    }
                    $names = array_values(array_unique(array_filter(array_map('trim',explode(',', (string) $product->image)), function ($name) {
                        return $name !== '' && strcasecmp($name,'no-image.png') !== 0;
                    })));
                    $files = [];
                    foreach ($names as $name) {
                        $state = $this->imageState($name);
                        $files[] = ['filename'=>$name,'state'=>$state];
                        if ($state === 'missing') $summary['missing_file_references']++;
                        if ($state === 'unusable') $summary['unusable_file_references']++;
                    }
                    $usable = count(array_filter($files,function ($file) { return $file['state'] === 'usable_header'; }));
                    $status = !$names ? 'without_registered_image'
                        : ($usable === 0 ? 'registered_no_usable_local_image'
                        : ($usable < count($names) ? 'partially_usable_images' : 'all_registered_images_usable'));
                    $summary[$status]++;
                    if ($this->option('details') && ($metadataMissing === true || $status !== 'all_registered_images_usable')) {
                        $this->output->writeln(json_encode(['type'=>'product','id'=>$product->id,'code'=>$product->code,'name'=>$product->name,
                            'missing_attributes'=>$metadataMissing,'name_hints_not_verified'=>$hints,'image_status'=>$status,'files'=>$files],
                            JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), OutputInterface::OUTPUT_RAW);
                    }
                }
            });
        $this->output->writeln(json_encode(['type'=>'summary'] + $summary, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE), OutputInterface::OUTPUT_RAW);
        return 0;
    }

    private function nameHints($name, $options)
    {
        $hints = [];
        foreach (self::NAME_HINTS as $field => $values) {
            foreach ($values as $value => $words) {
                foreach ($words as $word) {
                    if (!preg_match('/(?<![\p{L}\p{N}])'.preg_quote($word,'/').'(?![\p{L}\p{N}])/u', (string) $name)) continue;
                    $option = $options->get($field,collect())->firstWhere('en',$value);
                    $hints[] = ['field'=>$field,'term'=>$word,'label'=>$value,'existing_option_id'=>$option ? (int) $option->id : null];
                    break;
                }
            }
        }
        return $hints;
    }

    private function imageState($name)
    {
        // Never traverse arbitrary paths or follow symlinks outside the images directory.
        if (preg_match('~[/\\\\\x00-\x1f]~', $name) || $name === '.' || $name === '..') return 'unusable';
        $root = realpath(public_path('images/products'));
        if (!$root) return 'missing';
        $path = $root.DIRECTORY_SEPARATOR.$name;
        if (!is_file($path)) return 'missing';
        $resolved = realpath($path);
        if (!$resolved || dirname($resolved) !== $root || !is_readable($resolved)) return 'unusable';
        $info = @getimagesize($resolved);
        return $info && $info[0] > 0 && $info[1] > 0 && in_array($info['mime'],['image/jpeg','image/png','image/webp','image/gif'],true)
            ? 'usable_header' : 'unusable';
    }
}
