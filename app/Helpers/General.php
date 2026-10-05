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
    $colors = [
        '#0000FF' => 'Blue',
        '#FFFF00' => 'Yellow',
        '#FF0000' => 'Red',
        '#008000' => 'Green',
        '#FFC0CB' => 'Pink',
        '#800080' => 'Purple',
        '#A52A2A' => 'Brown',
        '#FFA500' => 'Orange',
        '#808080' => 'Gray',
        '#FFFFFF' => 'White',
        '#000000' => 'Black',


        '#F0F8FF' => 'AliceBlue',
        '#9966CC' => 'Amethyst',
        '#FAEBD7' => 'AntiqueWhite',
        '#00FFFF' => 'Aqua',
        '#7FFFD4' => 'Aquamarine',
        '#F0FFFF' => 'Azure',
        '#F5F5DC' => 'Beige',
        '#FFE4C4' => 'Bisque',

        '#FFEBCD' => 'BlanchedAlmond',


        '#DEB887' => 'BurlyWood',
        '#5F9EA0' => 'CadetBlue',
        '#7FFF00' => 'Chartreuse',
        '#D2691E' => 'Chocolate',
        '#FF7F50' => 'Coral',
        '#6495ED' => 'CornflowerBlue',
        '#FFF8DC' => 'Cornsilk',
        '#DC143C' => 'Crimson',
        '#00FFFF' => 'Cyan',
        '#00008B' => 'DarkBlue',
        '#008B8B' => 'DarkCyan',
        '#B8860B' => 'DarkGoldenrod',
        '#A9A9A9' => 'DarkGray',
        '#006400' => 'DarkGreen',
        '#BDB76B' => 'DarkKhaki',
        '#8B008B' => 'DarkMagenta',
        '#556B2F' => 'DarkOliveGreen',
        '#FF8C00' => 'DarkOrange',
        '#9932CC' => 'DarkOrchid',
        '#8B0000' => 'DarkRed',
        '#E9967A' => 'DarkSalmon',
        '#8FBC8F' => 'DarkSeaGreen',
        '#483D8B' => 'DarkSlateBlue',
        '#2F4F4F' => 'DarkSlateGray',
        '#00CED1' => 'DarkTurquoise',
        '#9400D3' => 'DarkViolet',
        '#FF1493' => 'DeepPink',
        '#00BFFF' => 'DeepSkyBlue',
        '#696969' => 'DimGray',
        '#1E90FF' => 'DodgerBlue',
        '#B22222' => 'FireBrick',
        '#FFFAF0' => 'FloralWhite',
        '#228B22' => 'ForestGreen',
        '#FF00FF' => 'Fuchsia',
        '#DCDCDC' => 'Gainsboro',
        '#F8F8FF' => 'GhostWhite',
        '#FFD700' => 'Gold',
        '#DAA520' => 'Goldenrod',


        '#ADFF2F' => 'GreenYellow',
        '#F0FFF0' => 'Honeydew',
        '#FF69B4' => 'HotPink',
        '#CD5C5C' => 'IndianRed',
        '#4B0082' => 'Indigo',
        '#FFFFF0' => 'Ivory',
        '#F0E68C' => 'Khaki',
        '#E6E6FA' => 'Lavender',
        '#FFF0F5' => 'LavenderBlush',
        '#7CFC00' => 'LawnGreen',
        '#FFFACD' => 'LemonChiffon',
        '#ADD8E6' => 'LightBlue',
        '#F08080' => 'LightCoral',
        '#E0FFFF' => 'LightCyan',
        '#FAFAD2' => 'LightGoldenrodYellow',
        '#90EE90' => 'LightGreen',
        '#D3D3D3' => 'LightGrey',
        '#FFB6C1' => 'LightPink',
        '#FFA07A' => 'LightSalmon',
        '#FFA07A' => 'LightSalmon',
        '#20B2AA' => 'LightSeaGreen',
        '#87CEFA' => 'LightSkyBlue',
        '#778899' => 'LightSlateGray',
        '#B0C4DE' => 'LightSteelBlue',
        '#FFFFE0' => 'LightYellow',
        '#00FF00' => 'Lime',
        '#32CD32' => 'LimeGreen',
        '#FAF0E6' => 'Linen',
        '#FF00FF' => 'Magenta',
        '#800000' => 'Maroon',
        '#66CDAA' => 'MediumAquamarine',
        '#0000CD' => 'MediumBlue',
        '#BA55D3' => 'MediumOrchid',
        '#9370DB' => 'MediumPurple',
        '#3CB371' => 'MediumSeaGreen',
        '#7B68EE' => 'MediumSlateBlue',
        '#7B68EE' => 'MediumSlateBlue',
        '#00FA9A' => 'MediumSpringGreen',
        '#48D1CC' => 'MediumTurquoise',
        '#C71585' => 'MediumVioletRed',
        '#191970' => 'MidnightBlue',
        '#F5FFFA' => 'MintCream',
        '#FFE4E1' => 'MistyRose',
        '#FFE4B5' => 'Moccasin',
        '#FFDEAD' => 'NavajoWhite',
        '#000080' => 'Navy',
        '#FDF5E6' => 'OldLace',
        '#808000' => 'Olive',
        '#6B8E23' => 'OliveDrab',

        '#FF4500' => 'OrangeRed',
        '#DA70D6' => 'Orchid',
        '#EEE8AA' => 'PaleGoldenrod',
        '#98FB98' => 'PaleGreen',
        '#AFEEEE' => 'PaleTurquoise',
        '#DB7093' => 'PaleVioletRed',
        '#FFEFD5' => 'PapayaWhip',
        '#FFDAB9' => 'PeachPuff',
        '#CD853F' => 'Peru',

        '#DDA0DD' => 'Plum',
        '#B0E0E6' => 'PowderBlue',


        '#BC8F8F' => 'RosyBrown',
        '#4169E1' => 'RoyalBlue',
        '#8B4513' => 'SaddleBrown',
        '#FA8072' => 'Salmon',
        '#F4A460' => 'SandyBrown',
        '#2E8B57' => 'SeaGreen',
        '#FFF5EE' => 'Seashell',
        '#A0522D' => 'Sienna',
        '#C0C0C0' => 'Silver',
        '#87CEEB' => 'SkyBlue',
        '#6A5ACD' => 'SlateBlue',
        '#708090' => 'SlateGray',
        '#FFFAFA' => 'Snow',
        '#00FF7F' => 'SpringGreen',
        '#4682B4' => 'SteelBlue',
        '#D2B48C' => 'Tan',
        '#008080' => 'Teal',
        '#D8BFD8' => 'Thistle',
        '#FF6347' => 'Tomato',
        '#40E0D0' => 'Turquoise',
        '#EE82EE' => 'Violet',
        '#F5DEB3' => 'Wheat',

        '#F5F5F5' => 'WhiteSmoke',
        '#9ACD32' => 'YellowGreen',
    ];
    $colors_key_value = [];
    $myColors = [];
    foreach ($colors as $key => $color) {
        $colors_key_value['id'] = $key;
        $colors_key_value['name'] = $color;
        array_push($myColors, $colors_key_value);
    }

    return $myColors;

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
