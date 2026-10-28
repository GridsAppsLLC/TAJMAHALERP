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

        return round((int) $points / $settings->points_per_discount_currency, 2);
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

    // Money value of the points redeemed on a sale (net of any refund), i.e. the discount already taken off its GrandTotal.
    public function redeemedValueForSale(Sale $sale)
    {
        return max(0.0, (float) RewardPointTransaction::where('sale_id', $sale->id)
            ->where('type', RewardPointTransaction::TYPE_REDEEM)
            ->sum('currency_value'));
    }

    /**
     * Undoes a sale's points when it is deleted: gives back the points redeemed on it and takes
     * back the points it earned (capped at the balance, like returns). Reversal rows use the same
     * types with the opposite sign, so sums per sale net to zero and calling it twice is harmless.
     */
    public function reverseForSale(Sale $sale, $userId = null)
    {
        $rows = RewardPointTransaction::where('sale_id', $sale->id)
            ->whereIn('type', [RewardPointTransaction::TYPE_REDEEM, RewardPointTransaction::TYPE_EARN])
            ->groupBy('client_id', 'type')
            ->selectRaw('client_id, type, SUM(points) as points, SUM(currency_value) as currency_value')
            ->get()
            // Refund redeemed points before taking earned ones back, so the cap sees the refunded balance.
            ->sortBy(function ($row) {
                return $row->type === RewardPointTransaction::TYPE_REDEEM ? 0 : 1;
            });

        foreach ($rows as $row) {
            $client = Client::lockForUpdate()->find($row->client_id);
            $net = (int) $row->points;
            if (!$client || $net === 0) {
                continue;
            }

            if ($row->type === RewardPointTransaction::TYPE_REDEEM) {
                // $net < 0: points spent on this sale, refund them.
                $points = -$net;
                $client->reward_points_redeemed = max(0, (int) $client->reward_points_redeemed - $points);
                $currencyValue = -(float) $row->currency_value;
                $description = 'Refunded redeemed points of deleted sale ';
            } else {
                $points = -min((int) $client->reward_points, $net);
                if ($points === 0) {
                    continue;
                }
                $client->reward_points_earned = max(0, (int) $client->reward_points_earned + $points);
                $currencyValue = 0;
                $description = 'Removed earned points of deleted sale ';
            }

            $client->reward_points = (int) $client->reward_points + $points;
            $client->save();

            RewardPointTransaction::create([
                'client_id' => $client->id,
                'sale_id' => $sale->id,
                'user_id' => $userId,
                'type' => $row->type,
                'points' => $points,
                'balance_after' => $client->reward_points,
                'currency_value' => $currencyValue,
                'description' => $description . $sale->Ref,
            ]);
        }
    }

    /**
     * Brings the points taken back for a sale return in line with the return as it is now,
     * so it is safe to call after creating, editing or deleting it ($removed = true):
     * a received return takes back the points its amount earned — from the customer's
     * balance and from their earned total — and editing or deleting it gives back the
     * difference. If the customer moved to another client, the old one is refunded.
     *
     * The deduction stops at the customer's balance (never negative); a shortfall can only
     * come from points already spent, and is taken on a later sync if points came back.
     *
     * Returns the transaction written for the return's current customer, if any.
     */
    public function deductForSaleReturn(SaleReturn $saleReturn, $userId = null, $removed = false)
    {
        $settings = $this->settings();
        $target = 0;
        if (!$removed && $settings->is_enabled && $saleReturn->statut === 'received') {
            $baseAmount = $this->eligibleRewardAmount($saleReturn, 'sale_return_details', 'sale_return_id', $settings);
            $target = (int) floor(max(0, $baseAmount) * (float) $settings->points_per_currency);
        }

        // Net points already taken back for this return, per customer (restores are positive rows).
        $alreadyDeducted = RewardPointTransaction::where('sale_return_id', $saleReturn->id)
            ->where('type', RewardPointTransaction::TYPE_RETURN_DEDUCT)
            ->groupBy('client_id')
            ->selectRaw('client_id, -SUM(points) as deducted')
            ->pluck('deducted', 'client_id');

        foreach ($alreadyDeducted as $clientId => $deducted) {
            if ((int) $clientId !== (int) $saleReturn->client_id && (int) $deducted !== 0) {
                $this->applyReturnPoints($saleReturn, $clientId, -(int) $deducted, $userId);
            }
        }

        $delta = $target - (int) ($alreadyDeducted[$saleReturn->client_id] ?? 0);

        return $delta === 0 ? null : $this->applyReturnPoints($saleReturn, $saleReturn->client_id, $delta, $userId);
    }

    // $delta > 0 takes points back (capped at the balance), $delta < 0 gives them back.
    private function applyReturnPoints(SaleReturn $saleReturn, $clientId, $delta, $userId)
    {
        $client = Client::lockForUpdate()->find($clientId);
        if (!$client) {
            return null;
        }

        $points = $delta > 0 ? -min((int) $client->reward_points, $delta) : -$delta;
        if ($points === 0) {
            return null;
        }

        $client->reward_points = (int) $client->reward_points + $points;
        $client->reward_points_earned = max(0, (int) $client->reward_points_earned + $points);
        $client->save();

        return RewardPointTransaction::create([
            'client_id' => $client->id,
            'sale_return_id' => $saleReturn->id,
            'user_id' => $userId,
            'type' => RewardPointTransaction::TYPE_RETURN_DEDUCT,
            'points' => $points,
            'balance_after' => $client->reward_points,
            'currency_value' => 0,
            'description' => ($points < 0 ? 'Deducted points from sale return ' : 'Restored points after editing/deleting sale return ')
                . $saleReturn->Ref,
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
