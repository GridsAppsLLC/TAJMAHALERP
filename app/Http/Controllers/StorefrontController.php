<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Client;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StorefrontController extends Controller
{
    private function settings()
    {
        $disk = Storage::disk('local');
        $saved = $disk->exists('taj-store-settings.json') ? json_decode($disk->get('taj-store-settings.json'), true) : [];
        return array_merge(['whatsapp' => '970598579108', 'hero_title_en' => '', 'hero_title_ar' => '', 'hero_text_en' => '', 'hero_text_ar' => '', 'hidden_ids' => '', 'featured_ids' => ''], is_array($saved) ? $saved : []);
    }

    private function productIds($value)
    {
        return array_values(array_unique(array_filter(array_map('intval', explode(',', (string) $value)))));
    }

    public function home()
    {
        return response()->view('store.generalhub', ['storeSettings' => $this->settings()])->header('Cache-Control', 'no-store, private, max-age=0');
    }

    public function product($id)
    {
        abort_if(in_array((int) $id, $this->productIds($this->settings()['hidden_ids']), true), 404);
        $product = Product::whereNull('deleted_at')->where(function ($q) {
            $q->where('is_active', 1)->orWhereNull('is_active');
        })->findOrFail($id);
        return response()->view('store.generalhub', ['storeProduct' => $product, 'storeSettings' => $this->settings()])->header('Cache-Control', 'no-store, private, max-age=0');
    }

    public function admin(Request $request)
    {
        abort_unless($request->user() && $request->user()->hasAdminFeatureAccess(), 403);
        return view('store.settings', ['settings' => $this->settings()]);
    }

    public function addCatalogOption(Request $request)
    {
        abort_unless($request->user() && $request->user()->statut && $request->user()->hasAdminFeatureAccess(), 403);
        abort_unless(\App\Services\TajCatalog::ready() && \Illuminate\Support\Facades\Schema::hasTable('taj_catalog_fields'), 404);
        \App\Services\TajCatalog::managerLocale($request);
        $fields = \App\Services\TajCatalog::fields();
        $data = $request->validate([
            'field' => ['required', 'string', \Illuminate\Validation\Rule::in(array_merge(['new'], array_keys($fields)))],
            'field_ar' => 'required_if:field,new|nullable|string|max:80',
            'field_en' => 'required_if:field,new|nullable|string|max:80',
            'option_ar' => 'required|string|max:100',
            'option_en' => 'required|string|max:100',
            'lang' => 'nullable|in:ar,en',
        ], \App\Services\TajCatalog::validationMessages());
        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $fields) {
            $key = $data['field'];
            if ($key === 'new') {
                foreach ($fields as $labels) {
                    if ($labels[0] === $data['field_ar'] || strcasecmp($labels[1], $data['field_en']) === 0) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['field' => __('taj_catalog.field_duplicate')]);
                    }
                }
                $key = 'attr_'.bin2hex(random_bytes(10));
                \Illuminate\Support\Facades\DB::table('taj_catalog_fields')->insert([
                    'field' => $key, 'ar' => $data['field_ar'], 'en' => $data['field_en'],
                ]);
            }
            $options = \Illuminate\Support\Facades\DB::table('taj_catalog_options');
            if ((clone $options)->where('field', $key)->where(function ($q) use ($data) {
                $q->where('ar', $data['option_ar'])->orWhere('en', $data['option_en']);
            })->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['option_ar' => __('taj_catalog.option_duplicate')]);
            }
            $options->insert(['field' => $key, 'ar' => $data['option_ar'], 'en' => $data['option_en']]);
        });
        return back()->with('catalog_saved', $request->has('lang')
            ? __('taj_catalog.option_created',['name'=>$data['option_'.app()->getLocale()]]) : $data['option_ar']);
    }

    public function update(Request $request)
    {
        abort_unless($request->user() && $request->user()->hasAdminFeatureAccess(), 403);
        $data = $request->validate([
            'whatsapp' => 'required|regex:/^[1-9][0-9]{7,14}$/',
            'hero_title_en' => 'nullable|string|max:120',
            'hero_title_ar' => 'nullable|string|max:120',
            'hero_text_en' => 'nullable|string|max:240',
            'hero_text_ar' => 'nullable|string|max:240',
            'hidden_ids' => 'nullable|string|max:2000|regex:/^\\s*\\d+(?:\\s*,\\s*\\d+)*\\s*$/',
            'featured_ids' => 'nullable|string|max:2000|regex:/^\\s*\\d+(?:\\s*,\\s*\\d+)*\\s*$/',
            'hero_image' => 'nullable|image|mimes:jpeg,png,webp|max:5120|dimensions:min_width=1200,min_height=350',
        ]);
        $current = $this->settings();
        if ($request->hasFile('hero_image')) {
            $path = $request->file('hero_image')->store('taj-store-hero', 'local');
            $data['hero_image_path'] = $path;
        }
        unset($data['hero_image']);
        Storage::disk('local')->put('taj-store-settings.json', json_encode(array_merge($current, $data), JSON_UNESCAPED_UNICODE));
        return redirect()->route('store.settings')->with('saved', true);
    }
    public function heroImage()
    {
        $settings = $this->settings();
        $path = $settings['hero_image_path'] ?? '';
        abort_unless($path && strpos($path, 'taj-store-hero/') === 0 && Storage::disk('local')->exists($path), 404);
        return response()->file(Storage::disk('local')->path($path), ['Cache-Control' => 'no-cache', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function recoverCustomer(Request $request)
    {
        abort_unless($request->user() && $request->user()->hasAdminFeatureAccess(), 403);
        $data = $request->validate([
            'client_code' => 'required|string|max:64|regex:/^[0-9]+$/',
            'verified' => 'accepted',
            'password' => 'required|string|min:8|max:72|confirmed',
        ]);
        $matches = Client::whereNull('deleted_at')->where('code', $data['client_code'])->limit(2)->get();
        if ($matches->count() !== 1) return back()->withErrors(['client_code' => 'Customer code was not found or is ambiguous.']);
        $client = $matches->first();
        $client->store_password = Hash::make($data['password']);
        $client->save();
        return redirect()->route('store.settings')->with('recovered', true);
    }
}
