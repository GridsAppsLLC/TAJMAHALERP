<?php

namespace App\Services;

use App\Models\Client;
use App\Models\RewardPointTransaction;
use App\Models\RewardSetting;
use App\Models\Sale;
use App\Models\SaleReturn;
use Carbon\Carbon;
use DB;
use Illuminate\Validation\ValidationException;

class RewardsService
{
    public function settings()
    {
        return RewardSetting::firstOrCreate([], [
            'is_enabled' => true,
            'points_per_currency' => 1,
            'points_per_discount_currency' => 100,
            'minimum_redeem_points' => 500,
            'earn_after_discount' => true,
            'include_shipping' => false,
            'points_expiry_days' => 365,
            'allow_redeem_during_promotions' => true,
        ]);
    }

    public function currencyValue($points)
    {
        $settings = $this->settings();
        if (!$settings->points_per_discount_currency) {
            return 0;
        }

        return floor((int) $points / $settings->points_per_discount_currency);
    }

    public function redeemForSale(Sale $sale, $points, $userId = null)
    {
        $points = (int) $points;
        if ($points <= 0) {
            return null;
        }

        $settings = $this->settings();
        if (!$settings->is_enabled) {
            throw ValidationException::withMessages(['reward_points' => ['Reward points are disabled.']]);
        }

        if ($points < $settings->minimum_redeem_points) {
            throw ValidationException::withMessages(['reward_points' => ['Minimum reward redemption is ' . $settings->minimum_redeem_points . ' points.']]);
        }

        $client = Client::lockForUpdate()->findOrFail($sale->client_id);
        if ($client->reward_status === 'blocked') {
            throw ValidationException::withMessages(['reward_points' => ['Customer reward account is blocked.']]);
        }

        if ((int) $client->reward_points < $points) {
            throw ValidationException::withMessages(['reward_points' => ['Customer does not have enough reward points.']]);
        }

        $client->reward_points = (int) $client->reward_points - $points;
        $client->reward_points_redeemed = (int) $client->reward_points_redeemed + $points;
        $client->save();

        return RewardPointTransaction::create([
            'client_id' => $client->id,
            'sale_id' => $sale->id,
            'user_id' => $userId,
            'type' => RewardPointTransaction::TYPE_REDEEM,
            'points' => -$points,
            'balance_after' => $client->reward_points,
            'currency_value' => $this->currencyValue($points),
            'description' => 'Redeemed points on sale ' . $sale->Ref,
        ]);
    }

    public function earnFromSale(Sale $sale, $userId = null)
    {
        $settings = $this->settings();
        if (!$settings->is_enabled || $sale->statut !== 'completed') {
            return null;
        }

        $baseAmount = $this->eligibleRewardAmount($sale, 'sale_details', 'sale_id', $settings);
        $points = (int) floor($baseAmount * (float) $settings->points_per_currency);

        if ($points <= 0) {
            return null;
        }

        $client = Client::lockForUpdate()->findOrFail($sale->client_id);
        if ($client->reward_status === 'blocked') {
            return null;
        }

        $client->reward_points = (int) $client->reward_points + $points;
        $client->reward_points_earned = (int) $client->reward_points_earned + $points;
        $client->save();

        return RewardPointTransaction::create([
            'client_id' => $client->id,
            'sale_id' => $sale->id,
            'user_id' => $userId,
            'type' => RewardPointTransaction::TYPE_EARN,
            'points' => $points,
            'balance_after' => $client->reward_points,
            'currency_value' => 0,
            'description' => 'Earned points from sale ' . $sale->Ref,
            'expires_at' => $settings->points_expiry_days ? Carbon::now()->addDays($settings->points_expiry_days) : null,
        ]);
    }

    public function deductForSaleReturn(SaleReturn $saleReturn, $userId = null)
    {
        $settings = $this->settings();
        if (!$settings->is_enabled || $saleReturn->statut !== 'received') {
            return null;
        }

        $baseAmount = $this->eligibleRewardAmount($saleReturn, 'sale_return_details', 'sale_return_id', $settings);
        $points = (int) floor(max(0, $baseAmount) * (float) $settings->points_per_currency);
        if ($points <= 0) {
            return null;
        }

        $client = Client::lockForUpdate()->findOrFail($saleReturn->client_id);
        $deducted = min((int) $client->reward_points, $points);
        $client->reward_points = (int) $client->reward_points - $deducted;
        $client->save();

        return RewardPointTransaction::create([
            'client_id' => $client->id,
            'sale_return_id' => $saleReturn->id,
            'user_id' => $userId,
            'type' => RewardPointTransaction::TYPE_RETURN_DEDUCT,
            'points' => -$deducted,
            'balance_after' => $client->reward_points,
            'currency_value' => 0,
            'description' => 'Deducted points from sale return ' . $saleReturn->Ref,
        ]);
    }

    public function manualAdjust(Client $client, $points, $type, $description = null, $userId = null)
    {
        $points = (int) $points;
        if ($points === 0) {
            throw ValidationException::withMessages(['points' => ['Points must not be zero.']]);
        }

        $client = Client::lockForUpdate()->findOrFail($client->id);
        $isDeduct = $type === RewardPointTransaction::TYPE_MANUAL_DEDUCT;
        $delta = $isDeduct ? -abs($points) : abs($points);

        if ($isDeduct && (int) $client->reward_points < abs($points)) {
            throw ValidationException::withMessages(['points' => ['Customer does not have enough reward points.']]);
        }

        $client->reward_points = (int) $client->reward_points + $delta;
        if ($delta > 0) {
            $client->reward_points_earned = (int) $client->reward_points_earned + $delta;
        } else {
            $client->reward_points_redeemed = (int) $client->reward_points_redeemed + abs($delta);
        }
        $client->save();

        return RewardPointTransaction::create([
            'client_id' => $client->id,
            'user_id' => $userId,
            'type' => $isDeduct ? RewardPointTransaction::TYPE_MANUAL_DEDUCT : RewardPointTransaction::TYPE_MANUAL_ADD,
            'points' => $delta,
            'balance_after' => $client->reward_points,
            'currency_value' => 0,
            'description' => $description,
        ]);
    }

    private function eligibleRewardAmount($document, $detailsTable, $foreignKey, RewardSetting $settings)
    {
        $totals = DB::table($detailsTable)
            ->join('products', 'products.id', '=', $detailsTable . '.product_id')
            ->where($detailsTable . '.' . $foreignKey, $document->id)
            ->selectRaw('COUNT(*) as details_count')
            ->selectRaw('COALESCE(SUM(' . $detailsTable . '.total), 0) as total_amount')
            ->selectRaw('COALESCE(SUM(CASE WHEN products.reward_points_enabled = 1 THEN ' . $detailsTable . '.total ELSE 0 END), 0) as eligible_amount')
            ->first();

        $totalAmount = (float) $totals->total_amount;
        if ((int) $totals->details_count === 0) {
            return $this->documentRewardBaseAmount($document, $settings);
        }
        if ($totalAmount <= 0) {
            return 0;
        }

        $ratio = (float) $totals->eligible_amount / $totalAmount;
        if ($ratio <= 0) {
            return 0;
        }

        return $this->documentRewardBaseAmount($document, $settings) * min(1, $ratio);
    }

    private function documentRewardBaseAmount($document, RewardSetting $settings)
    {
        $baseAmount = (float) $document->GrandTotal;
        if (!$settings->earn_after_discount) {
            $baseAmount += (float) $document->discount;
        }
        if (!$settings->include_shipping) {
            $baseAmount -= (float) $document->shipping;
        }

        return max(0, $baseAmount);
    }
}
