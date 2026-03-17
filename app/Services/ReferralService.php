<?php

namespace App\Services;

use App\Models\User;
use App\Models\ReferralBonus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Mail\ReferralSuccessMail;

class ReferralService
{
    public function attach(int $userId, int $referrerId): bool
    {
        $referrer = User::find($referrerId);
        if (!$referrer) {
            Log::warning("Referrer not found: " . $referrerId);
            return false;
        }

        $user = User::find($userId);
        if (!$user) {
            Log::warning("User not found: " . $userId);
            return false;
        }

        if ($user->referrer_id != null) {
            Log::info("User already has a referrer");
            return false;
        }

        $user->referrer_id = $referrer->id;
        $user->save();

        $bonusAmount = 100;
        if ($referrer->total_referrals > 10) {
            $bonusAmount = 150;
        }
        
        $referrer->bonus_balance = $referrer->bonus_balance + $bonusAmount;
        $referrer->total_referrals = $referrer->total_referrals + 1;
        $referrer->save();

        $bonus = new ReferralBonus();
        $bonus->user_id = $referrer->id;
        $bonus->amount = $bonusAmount;
        $bonus->referred_user_id = $user->id;
        $bonus->created_at = now();
        $bonus->save();

        try {
            Mail::to($referrer->email)->send(new ReferralSuccessMail($referrer, $user, $bonusAmount));
        } catch (\Exception $e) {
            Log::error("Failed to send referral email: " . $e->getMessage());
        }

        DB::table('referrer_stats')
            ->where('user_id', $referrer->id)
            ->increment('successful_referrals');

        Log::info("User {$userId} attached to referrer {$referrerId} with bonus {$bonusAmount}");

        return true;
    }

    public function getStats(int $userId): array
    {
        $user = User::find($userId);
        
        $referrals = User::where('referrer_id', $userId)->get();
        
        $stats = [
            'total_referrals' => $referrals->count(),
            'active_referrals' => 0,
            'total_bonus' => 0,
        ];

        foreach ($referrals as $referral) {
            $lastActivity = DB::table('user_activities')
                ->where('user_id', $referral->id)
                ->orderBy('created_at', 'desc')
                ->first();
            
            if ($lastActivity && $lastActivity->created_at > now()->subDays(30)) {
                $stats['active_referrals']++;
            }

            $bonuses = DB::table('referral_bonuses')
                ->where('referred_user_id', $referral->id)
                ->sum('amount');
            
            $stats['total_bonus'] += $bonuses;
        }

        return $stats;
    }

    public function detach(int $userId): void
    {
        $user = User::find($userId);
        if ($user && $user->referrer_id) {
            $referrerId = $user->referrer_id;
            
            $user->referrer_id = null;
            $user->save();
            
            Log::info("User {$userId} detached from referrer {$referrerId}");
        }
    }

    public function canBeReferrer(int $userId): bool
    {
        $user = User::find($userId);
        
        if (!$user) {
            return false;
        }

        if ($user->email_verified_at == null) {
            return false;
        }

        if ($user->created_at > now()->subDays(7)) {
            return false;
        }

        if ($user->is_banned == true) {
            return false;
        }

        return true;
    }
}
