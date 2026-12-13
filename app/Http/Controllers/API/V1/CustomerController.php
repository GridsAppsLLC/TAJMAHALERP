<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Responses\ApiResponse;
use App\Models\Client;
use App\Services\RewardsService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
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

        return $this->success($this->presentCustomer($client) + ['store_token' => $this->issueToken($client)]);
    }

    public function register(Request $request)
    {
        $this->validate($request, [
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:64',
            'email' => 'nullable|email|max:255',
            'password' => 'required|string|min:8|max:72',
        ]);

        $existing = $this->findByPhone($request->input('phone'));
        if ($existing) {
            if ($existing->store_password && !Hash::check($request->input('password'), $existing->store_password)) {
                return ApiResponse::error('phone_already_registered', 'This phone already has a password. Please login or reset it.', 409);
            }

            if (!$existing->store_password) {
                return ApiResponse::error('staff_verification_required', 'Please contact the store to verify ownership of your existing account.', 403);
            }

            return $this->success($this->presentCustomer($existing) + ['store_token' => $this->issueToken($existing)], 200, [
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

        return $this->success($this->presentCustomer($client) + ['store_token' => $this->issueToken($client)], 201, [
            'matched_existing' => false,
        ]);
    }

    public function resetPassword(Request $request)
    {
        return ApiResponse::error('staff_verification_required', 'Contact the store for verified password recovery.', 403);
    }

    public function profile(Request $request)
    {
        try {
            $token = Crypt::decrypt($request->bearerToken() ?: '');
            if (!is_array($token) || $token['exp'] < time()) throw new \RuntimeException();
            $client = Client::whereNull('deleted_at')->findOrFail($token['id']);
            if (!$client->store_password || !hash_equals(hash('sha256', $client->store_password), $token['pwd'])) throw new \RuntimeException();
        } catch (\Throwable $e) {
            return ApiResponse::error('invalid_credentials', 'Please sign in again.', 401);
        }
        return $this->success($this->presentCustomer($client) + ['store_token' => $request->bearerToken()]);
    }

    private function issueToken(Client $client)
    {
        return Crypt::encrypt(['id' => $client->id, 'exp' => time() + 86400 * 30, 'pwd' => hash('sha256', $client->store_password)]);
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
