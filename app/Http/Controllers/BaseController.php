<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Warehouse;
use Config;
use DB;

class BaseController extends Controller
{

    // Feature pages are opened by their role checkbox (or by an admin account).
    protected function authorizeFeature($request, $permission)
    {
        $user = $request->user('api');
        if (!$user || !$user->hasFeaturePermission($permission)) {
            abort(403);
        }
    }

    // The older permission still opens this action; otherwise the feature checkbox does.
    protected function authorizeFeatureOr($request, $permission, $ability, $model)
    {
        $user = $request->user('api');
        if (!$user || !$user->can($ability, $model)) {
            $this->authorizeFeature($request, $permission);
        }
    }

    public function sendResponse($result,$msg){
        $response=[
            'success'=>true,
            'message'=>$msg,
        ];
        if(!empty($result)){
            $response['data']=$result;
        }
        return response()->json($response, 200);
    }

    public function sendError($error_msg, $error=null){
        $response=[
            'success'=>false,
            'message'=>$error_msg,
        ];
        if(isset($error)){
            $response['errors']= $error;
        }

        return response()->json($response, 400);
    }

    protected function arabicSearchTerms($search)
    {
        $search = trim(str_replace('ـ', '', (string) $search));
        if ($search === '') {
            return [];
        }

        $terms = [$search];
        $replacements = [
            ['ة', 'ه'],
            ['ه', 'ة'],
            ['ي', 'ى'],
            ['ى', 'ي'],
            ['أ', 'ا'],
            ['إ', 'ا'],
            ['آ', 'ا'],
            ['ا', 'أ'],
            ['ا', 'إ'],
            ['ا', 'آ'],
        ];

        foreach ($replacements as [$from, $to]) {
            foreach ($terms as $term) {
                if (strpos($term, $from) !== false) {
                    $terms[] = str_replace($from, $to, $term);
                }
            }
            $terms = array_slice(array_values(array_unique($terms)), 0, 32);
        }

        return $terms;
    }

    protected function addArabicLikeSearch($query, $column, array $terms)
    {
        foreach ($terms as $term) {
            $query->orWhere($column, 'LIKE', "%{$term}%");
        }

        return $query;
    }

    protected function getMainWarehouseId($fallback = '')
    {
        $warehouse = Warehouse::where('deleted_at', '=', null)
            ->where(function ($query) {
                $query->where('name', 'المخزن الرئيسي')
                    ->orWhere('name', 'main warehouse')
                    ->orWhere('name', 'Main Warehouse')
                    ->orWhere('name', 'General')
                    ->orWhere('name', 'general')
                    ->orWhere('name', 'المخزن الرئيسي');
            })
            ->first(['id']);

        return $warehouse ? $warehouse->id : $fallback;
    }

    //    Set cookie
    public function setCookie($cookie_name, $cookie_value)
    {
        $domain = ($_SERVER['SERVER_NAME'] != 'localhost') ? $_SERVER['SERVER_NAME'] : '.'.$_SERVER['SERVER_NAME'];
        $this->destroyCookie($cookie_name);
        setcookie($cookie_name, $cookie_value, time() + 2147483647, '/', $domain); 
    }

    // Get cookie
    public function getCookie($cookie_name)
    {
        if (isset($_COOKIE[$cookie_name])) {
            return $_COOKIE[$cookie_name];
        } else {
            return false;
        }
    }
    // Has cookie
    public function hasCookie($cookie_name)
    {
        if (isset($_COOKIE[$cookie_name])) {
            return true;
        } else {
            return false;
        }
    }

    // Destroy cookie
    public function destroyCookie($cookie_name)
    {
        $domain = ($_SERVER['SERVER_NAME'] != 'localhost') ? $_SERVER['SERVER_NAME'] : '.'.$_SERVER['SERVER_NAME'];
        if (isset($_COOKIE[$cookie_name])) {
            unset($_COOKIE[$cookie_name]);
            setcookie($cookie_name, '', time() - 2147483647, '/',  $domain);

        }
    }

    // Clear cookie
    public function clearCookie()
    {
        $domain = ($_SERVER['SERVER_NAME'] != 'localhost') ? $_SERVER['SERVER_NAME'] : '.'.$_SERVER['SERVER_NAME'];
        if (isset($_COOKIE['Stocky_token'])) {
            unset($_COOKIE['Stocky_token']);
            setcookie('Stocky_token', '', time() - 2147483647, '/', $domain); // empty value and old timestamp
        }
    }

    // Set config mail
    public function Set_config_mail()
    {

        $server = DB::table('servers')->where('deleted_at', '=', null)->first();
        $settings = DB::table('settings')->where('deleted_at', '=', null)->first();
        if ($server && $settings) //checking if table is not empty
        {
            $config = array(
                'driver' => 'smtp',
                'host' => $server->host,
                'port' => $server->port,
                'from' => array('address' => $settings->email, 'name' => 'Admin'),
                'encryption' => $server->encryption,
                'username' => $server->username,
                'password' => $server->password,
                'sendmail' => '/usr/sbin/sendmail -bs',
                'pretend' => false,
            );
            Config::set('mail', $config);
        }
    }

}
