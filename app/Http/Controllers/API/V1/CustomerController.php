<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Responses\ApiResponse;
use App\Models\Client;
use App\Services\RewardsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function login(Request $request)
    {
        $this->validate($request, [
            'phone' => 'required|string|max:64',
            'password' => 'required|string|max:255',
        ]);

        $client = $this->findByPhone($request->input('phone'));

        if (!$client) {
            return ApiResponse::error('customer_not_found', 'Customer phone was not found.', 404);
        }

        if (!$client->store_password || !Hash::check($request->input('password'), $client->store_password)) {
            return ApiResponse::error('invalid_credentials', 'Phone or password is incorrect.', 401);
        }

        return $this->success($this->presentCustomer($client));
    }

    public function register(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:64',
            'email' => 'nullable|email|max:255',
            'password' => 'required|string|min:4|max:255',
        ]);

        $existing = $this->findByPhone($request->input('phone'));
        if ($existing) {
            if ($existing->store_password && !Hash::check($request->input('password'), $existing->store_password)) {
                return ApiResponse::error('phone_already_registered', 'This phone already has a password. Please login or reset it.', 409);
            }

            if (!$existing->store_password) {
                $existing->store_password = Hash::make($request->input('password'));
                $existing->save();
            }

            return $this->success($this->presentCustomer($existing), 200, [
                'matched_existing' => true,
            ]);
        }

        if ($request->filled('email') && Client::where('deleted_at', '=', null)->where('email', $request->input('email'))->exists()) {
            $this->validate($request, [
                'email' => [
                    Rule::unique('clients')->where(function ($query) {
                        return $query->where('deleted_at', '=', null);
                    }),
                ],
            ]);
        }

        $client = DB::transaction(function () use ($request) {
            return Client::create([
                'name' => trim($request->input('name')),
                'code' => $this->nextClientCode(),
                'phone' => trim($request->input('phone')),
                'email' => $request->filled('email') ? trim($request->input('email')) : null,
                'country' => '',
                'city' => '',
                'adresse' => '',
                'registered_at' => Carbon::now(),
                'reward_status' => 'active',
                'store_password' => Hash::make($request->input('password')),
            ]);
        });

        return $this->success($this->presentCustomer($client), 201, [
            'matched_existing' => false,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $this->validate($request, [
            'phone' => 'required|string|max:64',
            'password' => 'required|string|min:4|max:255|confirmed',
        ]);

        $client = $this->findByPhone($request->input('phone'));

        if (!$client) {
            return ApiResponse::error('customer_not_found', 'Customer phone was not found.', 404);
        }

        $client->store_password = Hash::make($request->input('password'));
        $client->save();

        return $this->success($this->presentCustomer($client));
    }

    public function profile(Request $request)
    {
        $this->validate($request, [
            'customer_id' => 'required|integer',
        ]);

        $client = Client::where('deleted_at', '=', null)->find($request->input('customer_id'));

        if (!$client) {
            return ApiResponse::error('customer_not_found', 'Customer was not found.', 404);
        }

        return $this->success($this->presentCustomer($client));
    }

    private function findByPhone($phone)
    {
        $normalized = $this->normalizePhone($phone);
        if ($normalized === '') {
            return null;
        }

        return Client::where('deleted_at', '=', null)
            ->where(function ($query) use ($normalized) {
                $query->whereRaw($this->normalizedPhoneSql('phone') . ' = ?', [$normalized])
                    ->orWhereRaw($this->normalizedPhoneSql('phone2') . ' = ?', [$normalized]);
            })
            ->first();
    }

    private function normalizedPhoneSql($column)
    {
        return "REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(COALESCE({$column}, ''), ' ', ''), '-', ''), '/', ''), '+', ''), '(', ''), ')', '')";
    }

    private function normalizePhone($phone)
    {
        return preg_replace('/\D+/', '', (string) $phone);
    }

    private function nextClientCode()
    {
        $last = DB::table('clients')->latest('id')->lockForUpdate()->first();

        return $last ? ((int) $last->code + 1) : 1;
    }

    private function presentCustomer(Client $client)
    {
        $rewards = app(RewardsService::class);

        return [
            'id' => $client->id,
            'code' => $client->code,
            'name' => $client->name,
            'phone' => $client->phone,
            'email' => $client->email,
            'points' => (int) $client->reward_points,
            'points_earned' => (int) $client->reward_points_earned,
            'points_redeemed' => (int) $client->reward_points_redeemed,
            'points_value' => $rewards->currencyValue($client->reward_points),
            'reward_status' => $client->reward_status,
        ];
    }
}
