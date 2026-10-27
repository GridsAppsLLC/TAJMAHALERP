<?php

use App\Models\Product;
use App\Models\product_warehouse;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\Warehouse;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

function getAllColors()
{
    // [hex, Arabic name, English name]; hex is the stored value, so keep it unique and never change existing ones
    $colors = [
        // Basic and common clothing colors
        ['#000000', 'أسود', 'Black'],
        ['#FFFFFF', 'أبيض', 'White'],
        ['#FF0000', 'أحمر', 'Red'],
        ['#0000FF', 'أزرق', 'Blue'],
        ['#008000', 'أخضر', 'Green'],
        ['#FFFF00', 'أصفر', 'Yellow'],
        ['#FFA500', 'برتقالي', 'Orange'],
        ['#800080', 'بنفسجي', 'Purple'],
        ['#FFC0CB', 'زهري', 'Pink'],
        ['#A52A2A', 'بني', 'Brown'],
        ['#808080', 'رمادي', 'Gray'],
        ['#F5F5DC', 'بيج', 'Beige'],
        ['#000080', 'كحلي', 'Navy'],
        ['#800000', 'خمري', 'Maroon'],
        ['#800020', 'عنابي', 'Burgundy'],
        ['#722F37', 'نبيتي', 'Wine'],
        ['#FFD700', 'ذهبي', 'Gold'],
        ['#C0C0C0', 'فضي', 'Silver'],
        ['#808000', 'زيتي', 'Olive'],
        ['#4B5320', 'أخضر عسكري', 'Army Green'],
        ['#F0E68C', 'كاكي', 'Khaki'],
        ['#C19A6B', 'جملي', 'Camel'],
        ['#9C7A4D', 'كموني', 'Cumin'],
        ['#6F4E37', 'قهوائي', 'Coffee'],
        ['#D2691E', 'شوكولاتي', 'Chocolate'],
        ['#FFFDD0', 'كريمي', 'Cream'],
        ['#FAF3E0', 'سكري', 'Off White'],
        ['#FFFFF0', 'عاجي', 'Ivory'],
        ['#E8BEAC', 'لحمي (نود)', 'Nude'],
        ['#C2B280', 'رملي', 'Sand'],
        ['#E0B0FF', 'موف', 'Mauve'],
        ['#C8A2C8', 'ليلكي', 'Lilac'],
        ['#E6E6FA', 'لافندر', 'Lavender'],
        ['#FF00FF', 'فوشي', 'Fuchsia'],
        ['#008080', 'بترولي', 'Teal'],
        ['#40E0D0', 'تركواز', 'Turquoise'],
        ['#00FFFF', 'سماوي (أكوا)', 'Aqua'],
        ['#87CEEB', 'سماوي', 'SkyBlue'],
        ['#89CFF0', 'لبني', 'Baby Blue'],
        ['#F4C2C2', 'وردي بيبي', 'Baby Pink'],
        ['#FF7F50', 'مرجاني', 'Coral'],
        ['#FA8072', 'سلموني', 'Salmon'],
        ['#FFE5B4', 'خوخي', 'Peach'],
        ['#FBCEB1', 'مشمشي', 'Apricot'],
        ['#FFDB58', 'خردلي', 'Mustard'],
        ['#36454F', 'فحمي', 'Charcoal'],
        ['#483C32', 'رمادي بني (توب)', 'Taupe'],
        ['#B87333', 'نحاسي', 'Copper'],
        ['#CD7F32', 'برونزي', 'Bronze'],
        ['#B76E79', 'ذهبي وردي', 'Rose Gold'],
        ['#E5E4E2', 'بلاتيني', 'Platinum'],
        ['#F7E7CE', 'شمبانيا', 'Champagne'],
        ['#B7410E', 'صدئي', 'Rust'],
        ['#E2725B', 'تيراكوتا', 'Terracotta'],
        ['#CC5500', 'برتقالي محروق', 'Burnt Orange'],
        ['#DC143C', 'قرمزي', 'Crimson'],
        ['#E0115F', 'روبي', 'Ruby'],
        ['#50C878', 'زمردي', 'Emerald'],
        ['#00A86B', 'يشمي', 'Jade'],
        ['#93C572', 'فستقي', 'Pistachio'],
        ['#98FF98', 'نعناعي', 'Mint'],
        ['#0F52BA', 'ياقوتي', 'Sapphire'],
        ['#0047AB', 'أزرق كوبالت', 'Cobalt Blue'],
        ['#4B0082', 'نيلي', 'Indigo'],
        ['#663399', 'بنفسجي ملكي', 'RebeccaPurple'],
        ['#9966CC', 'أرجواني', 'Amethyst'],

        // Shades
        ['#F0F8FF', 'أزرق ثلجي', 'AliceBlue'],
        ['#FAEBD7', 'أبيض عتيق', 'AntiqueWhite'],
        ['#7FFFD4', 'زبرجدي', 'Aquamarine'],
        ['#F0FFFF', 'أزوري', 'Azure'],
        ['#FFE4C4', 'بسكويتي', 'Bisque'],
        ['#FFEBCD', 'لوزي فاتح', 'BlanchedAlmond'],
        ['#8A2BE2', 'أزرق بنفسجي', 'BlueViolet'],
        ['#DEB887', 'خشبي', 'BurlyWood'],
        ['#5F9EA0', 'أزرق رمادي', 'CadetBlue'],
        ['#7FFF00', 'أخضر شارتروز', 'Chartreuse'],
        ['#6495ED', 'أزرق كورن فلاور', 'CornflowerBlue'],
        ['#FFF8DC', 'حريري فاتح', 'Cornsilk'],
        ['#00008B', 'أزرق غامق', 'DarkBlue'],
        ['#008B8B', 'سماوي غامق', 'DarkCyan'],
        ['#B8860B', 'ذهبي عسلي غامق', 'DarkGoldenrod'],
        ['#A9A9A9', 'رمادي متوسط', 'DarkGray'],
        ['#006400', 'أخضر غامق', 'DarkGreen'],
        ['#BDB76B', 'كاكي غامق', 'DarkKhaki'],
        ['#8B008B', 'أرجواني غامق', 'DarkMagenta'],
        ['#556B2F', 'زيتي غامق', 'DarkOliveGreen'],
        ['#FF8C00', 'برتقالي غامق', 'DarkOrange'],
        ['#9932CC', 'أوركيدي غامق', 'DarkOrchid'],
        ['#8B0000', 'أحمر غامق', 'DarkRed'],
        ['#E9967A', 'سلموني غامق', 'DarkSalmon'],
        ['#8FBC8F', 'أخضر بحري غامق', 'DarkSeaGreen'],
        ['#483D8B', 'أزرق أردوازي غامق', 'DarkSlateBlue'],
        ['#2F4F4F', 'رمادي أردوازي غامق', 'DarkSlateGray'],
        ['#00CED1', 'تركواز غامق', 'DarkTurquoise'],
        ['#9400D3', 'بنفسجي غامق', 'DarkViolet'],
        ['#FF1493', 'وردي فاقع', 'DeepPink'],
        ['#00BFFF', 'أزرق سماوي فاقع', 'DeepSkyBlue'],
        ['#696969', 'رمادي داكن', 'DimGray'],
        ['#1E90FF', 'أزرق ساطع', 'DodgerBlue'],
        ['#B22222', 'أحمر طوبي', 'FireBrick'],
        ['#FFFAF0', 'أبيض زهري', 'FloralWhite'],
        ['#228B22', 'أخضر غابي', 'ForestGreen'],
        ['#DCDCDC', 'رمادي فاتح جداً', 'Gainsboro'],
        ['#F8F8FF', 'أبيض مزرق', 'GhostWhite'],
        ['#DAA520', 'ذهبي عسلي', 'Goldenrod'],
        ['#ADFF2F', 'أصفر مخضر', 'GreenYellow'],
        ['#F0FFF0', 'أخضر ندي', 'Honeydew'],
        ['#FF69B4', 'وردي زاهي', 'HotPink'],
        ['#CD5C5C', 'أحمر هندي', 'IndianRed'],
        ['#FFF0F5', 'لافندر وردي', 'LavenderBlush'],
        ['#7CFC00', 'أخضر عشبي', 'LawnGreen'],
        ['#FFFACD', 'ليموني فاتح', 'LemonChiffon'],
        ['#ADD8E6', 'أزرق فاتح', 'LightBlue'],
        ['#F08080', 'مرجاني فاتح', 'LightCoral'],
        ['#E0FFFF', 'سماوي ثلجي', 'LightCyan'],
        ['#FAFAD2', 'أصفر ذهبي فاتح', 'LightGoldenrodYellow'],
        ['#90EE90', 'أخضر فاتح', 'LightGreen'],
        ['#D3D3D3', 'رمادي فاتح', 'LightGrey'],
        ['#FFB6C1', 'زهري فاتح', 'LightPink'],
        ['#FFA07A', 'سلموني فاتح', 'LightSalmon'],
        ['#20B2AA', 'أخضر بحري فاتح', 'LightSeaGreen'],
        ['#87CEFA', 'أزرق سماوي فاتح', 'LightSkyBlue'],
        ['#778899', 'رمادي أردوازي فاتح', 'LightSlateGray'],
        ['#B0C4DE', 'أزرق فولاذي فاتح', 'LightSteelBlue'],
        ['#FFFFE0', 'أصفر فاتح', 'LightYellow'],
        ['#00FF00', 'أخضر فسفوري', 'Lime'],
        ['#32CD32', 'أخضر ليموني', 'LimeGreen'],
        ['#FAF0E6', 'كتاني', 'Linen'],
        ['#66CDAA', 'زبرجدي متوسط', 'MediumAquamarine'],
        ['#0000CD', 'أزرق متوسط', 'MediumBlue'],
        ['#BA55D3', 'أوركيدي متوسط', 'MediumOrchid'],
        ['#9370DB', 'بنفسجي متوسط', 'MediumPurple'],
        ['#3CB371', 'أخضر بحري متوسط', 'MediumSeaGreen'],
        ['#7B68EE', 'أزرق أردوازي متوسط', 'MediumSlateBlue'],
        ['#00FA9A', 'أخضر ربيعي متوسط', 'MediumSpringGreen'],
        ['#48D1CC', 'تركواز متوسط', 'MediumTurquoise'],
        ['#C71585', 'أحمر بنفسجي', 'MediumVioletRed'],
        ['#191970', 'أزرق ليلي', 'MidnightBlue'],
        ['#F5FFFA', 'نعناعي كريمي', 'MintCream'],
        ['#FFE4E1', 'وردي ضبابي', 'MistyRose'],
        ['#FFE4B5', 'موكا فاتح', 'Moccasin'],
        ['#FFDEAD', 'بيج نافاجو', 'NavajoWhite'],
        ['#FDF5E6', 'أبيض دانتيل', 'OldLace'],
        ['#6B8E23', 'زيتي عسكري', 'OliveDrab'],
        ['#FF4500', 'أحمر برتقالي', 'OrangeRed'],
        ['#DA70D6', 'أوركيدي', 'Orchid'],
        ['#EEE8AA', 'ذهبي باهت', 'PaleGoldenrod'],
        ['#98FB98', 'أخضر باهت', 'PaleGreen'],
        ['#AFEEEE', 'تركواز باهت', 'PaleTurquoise'],
        ['#DB7093', 'وردي بنفسجي باهت', 'PaleVioletRed'],
        ['#FFEFD5', 'بابايا فاتح', 'PapayaWhip'],
        ['#FFDAB9', 'خوخي فاتح', 'PeachPuff'],
        ['#CD853F', 'بني نحاسي فاتح', 'Peru'],
        ['#DDA0DD', 'برقوقي', 'Plum'],
        ['#B0E0E6', 'أزرق بودرة', 'PowderBlue'],
        ['#BC8F8F', 'بني وردي', 'RosyBrown'],
        ['#4169E1', 'أزرق ملكي', 'RoyalBlue'],
        ['#8B4513', 'بني جلدي', 'SaddleBrown'],
        ['#F4A460', 'بني رملي', 'SandyBrown'],
        ['#2E8B57', 'أخضر بحري', 'SeaGreen'],
        ['#FFF5EE', 'صدفي', 'Seashell'],
        ['#A0522D', 'بني محمر', 'Sienna'],
        ['#6A5ACD', 'أزرق أردوازي', 'SlateBlue'],
        ['#708090', 'رمادي أردوازي', 'SlateGray'],
        ['#FFFAFA', 'أبيض ثلجي', 'Snow'],
        ['#00FF7F', 'أخضر ربيعي', 'SpringGreen'],
        ['#4682B4', 'أزرق فولاذي', 'SteelBlue'],
        ['#D2B48C', 'بني فاتح', 'Tan'],
        ['#D8BFD8', 'ليلكي فاتح', 'Thistle'],
        ['#FF6347', 'طماطمي', 'Tomato'],
        ['#EE82EE', 'بنفسجي فاتح', 'Violet'],
        ['#F5DEB3', 'قمحي', 'Wheat'],
        ['#F5F5F5', 'أبيض دخاني', 'WhiteSmoke'],
        ['#9ACD32', 'أخضر مصفر', 'YellowGreen'],
    ];

    $myColors = [];
    foreach ($colors as [$code, $name, $name_en]) {
        $myColors[] = ['id' => $code, 'name' => $name, 'name_en' => $name_en];
    }

    return $myColors;

}

// Split a variant name like "أحمر-XL" (or older "Red-XL") into its Arabic color name and its size
function splitVariantColorSize($variantName, $colorCode)
{
    $color = $colorCode ? collect(getAllColors())->firstWhere('id', $colorCode) : null;
    if (!$color) {
        return ['color' => null, 'size' => $variantName];
    }

    $size = $variantName;
    foreach ([$color['name'], $color['name_en']] as $prefix) {
        if (strcasecmp((string) $variantName, $prefix) === 0) {
            $size = null;
            break;
        }
        if (stripos((string) $variantName, $prefix . '-') === 0) {
            $size = substr($variantName, strlen($prefix) + 1);
            break;
        }
    }

    return ['color' => $color['name'], 'size' => $size];
}

function getColorByCode($code)
{
    $colors = getAllColors();
    $collect = collect($colors);
    $search = $collect->where('id', '=', $code)->first();
    if ($search)
        return $search['name'];

    return null;
}

function getDefaultWareHouse()
{
    $settings = Setting::where('deleted_at', '=', null)->first();
    if ($settings->warehouse_id) {
        if (Warehouse::where('id', $settings->warehouse_id)->where('deleted_at', '=', null)->first()) {
            $warehouse_id = $settings->warehouse_id;
        } else {
            $warehouse_id = '';
        }
    } else {
        $warehouse_id = '';
    }

    return $warehouse_id;
}

function getDefaultSetting($key)
{
    $settings = Setting::where('deleted_at', '=', null)->first();
    if ($settings->$key) {
        return $settings->$key;
    } else {
        $value = '';
    }

    return $value;
}

function getProductQty($tbl, $product_id, $from = null, $to = null, $user_id = null)
{

    $date_filed = $tbl == "sale_details" ? $tbl . '.date' : $tbl . '.created_at';

    $table = DB::table($tbl)
        ->where($tbl.'.product_id', $product_id);

    if ($user_id && $tbl == "sale_details") {
        $table = $table->join('sales', 'sale_details.sale_id', '=', 'sales.id')
            ->where('sales.user_id', $user_id)
            ->where('sales.deleted_at', '=', null);
    }

    if ($from && $to)
        $table = $table->whereBetween($date_filed, [$from, $to]);
    else {
        $table = $table->whereBetween($date_filed, [Carbon::now()->startOfDay()->format('Y-m-d\TH:i'), Carbon::now()->endOfDay()->format('Y-m-d\TH:i')]);
    }


//    $qty = $table->groupBy('product_id')
//        ->sum('quantity');
    $qty = $table->sum('quantity');

    $re_tbl=$tbl=="sale_details"?"purchase_returns":"sale_returns";
    $return_qty=getReturnProductQty($re_tbl,$product_id,$from,$to, ($tbl == "sale_details" ? $user_id : null));

    return $qty+$return_qty;


}

function getReturnProductQty($tbl, $product_id, $from = null, $to = null, $user_id = null)
{
    $current_tbl = $tbl == "sale_returns" ? "sale_return_details" : "purchase_return_details";
    $current_tbl_ref_id = $tbl == "sale_returns" ? "sale_return_id" : "purchase_return_id";
    $date_filed = 'date';

    $base_table=  DB::table($tbl);

    if ($user_id && $tbl == "sale_returns") {
        $base_table = $base_table->where('user_id', $user_id);
    }

    if ($from && $to)
        $base_table = $base_table->whereBetween($date_filed, [$from, $to])->pluck('id')->toArray();
    else {
        $base_table = $base_table->whereBetween($date_filed, [Carbon::now()->startOfDay()->format('Y-m-d\TH:i'), Carbon::now()->endOfDay()->format('Y-m-d\TH:i')])->pluck('id')->toArray();
    }

    $table = DB::table($current_tbl)
        ->where('product_id', $product_id)
        ->whereIn($current_tbl_ref_id,$base_table);




//    $qty = $table->groupBy('product_id')
//        ->sum('quantity');
    $qty = $table->sum('quantity');


    return $qty;


}

function getCurrentProductQTY($product_id, $product_variant_id = null)
{
    $product_warehouse = DB::table('product_warehouse')
        ->where('product_id', $product_id)
        ->where('deleted_at', '=', null);

    if ($product_variant_id) {
        $product_warehouse->where('product_variant_id', $product_variant_id);
    }

    return (float) $product_warehouse->sum('qte');
}

function addProductQuantityReport($product_id, $qty, $product_variant_id = null)
{
    $product_qty = \App\Models\ProductQuantity::create([
        'product_id' => $product_id,
//        'product_variant_id' => $product_variant_id,
        'qty' => $qty,
    ]);

    return $product_qty ? true : false;
}

function addProductQuantityHelper($product_id)
{
    //to add total history cost
    addHistoryTotalCostProductBD();
    return addProductQuantityReport($product_id, getCurrentProductQTY($product_id));

}

function getOldQty($product_id, $from, $to)
{

    $old_qty = DB::table('product_quantities')
        ->where('product_id', $product_id);


    if ($from && $to)
        $old_qty = $old_qty->where('created_at', '<', $from)
            ->orderBy('id', 'desc');
    else {

        $old_qty = $old_qty->where('created_at', '<', Carbon::now()->startOfDay()->format('Y-m-d\TH:i'))->orderBy('id', 'desc');

    }

    $result = $old_qty->where('deleted_at', '=', null)->first();

    if (!$result) {
        $result = DB::table('product_quantities')
            ->where('product_id', $product_id)
            ->where('deleted_at', '=', null);
        if ($from && $to)
            $result = $result->where('created_at', '<', $from)
                ->orderBy('id', 'desc');
        else {

            $result = $result->where('created_at', '<', Carbon::now()->startOfDay()->format('Y-m-d\TH:i'))->orderBy('id', 'desc');

        }

        $result = $result->first();

    }


    return (!empty($result)) ? $result->qty : 0;
}

/*Calculate cost product*/
function getCostProducts($date)
{

    $product_cost_history = DB::table('product_cost_histories')
        ->where('deleted_at', '=', null)
        ->where('created_at', '<=', $date)
        ->latest()
        ->first();


    return $product_cost_history ? $product_cost_history->total : 0;

}

function calculateCurrentTotalCostProducts()
{
    return (float) DB::table('products')
        ->leftJoin('product_warehouse', function ($join) {
            $join->on('products.id', '=', 'product_warehouse.product_id')
                ->whereNull('product_warehouse.deleted_at');
        })
        ->whereNull('products.deleted_at')
        ->selectRaw('COALESCE(SUM(products.cost * product_warehouse.qte), 0) as total')
        ->value('total');
}


function addHistoryTotalCostProductBD()
{
    $ProductCostHistory = \App\Models\ProductCostHistory::create([
        'total' => calculateCurrentTotalCostProducts(),
    ]);

    return $ProductCostHistory ? true : false;
}

// Sub barcode of a product variant: product code + 2 digit suffix, unique across products and variants
function generateVariantCode($productId, array $reserved = [])
{
    $productCode = Product::where('id', $productId)->value('code');
    if (!$productCode) {
        return null;
    }

    for ($i = 1; $i < 10000; $i++) {
        $code = $productCode . str_pad($i, 2, '0', STR_PAD_LEFT);
        if (in_array($code, $reserved, true)) {
            continue;
        }
        if (ProductVariant::where('code', $code)->exists() || Product::where('code', $code)->exists()) {
            continue;
        }
        return $code;
    }

    return null;
}

// Code shown for a variant line: its own sub barcode, or the old "variant-product code" form
function variantCode($variant, $productCode)
{
    if ($variant && !empty($variant->code)) {
        return $variant->code;
    }

    return ($variant ? $variant->name . '-' : '') . $productCode;
}
