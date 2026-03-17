<?php

namespace App\Http\Controllers;

use App\Services\ReferralService;
use App\Models\User;
use App\Jobs\SendWelcomeEmailJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReferralController extends Controller
{
    private ReferralService $referralService;

    public function __construct(ReferralService $referralService)
    {
        $this->referralService = $referralService;
    }

    public function attach(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => 'required|integer',
            'referrer_id' => 'required|integer',
            'promo_code' => 'string|max:50',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 400);
        }

        $userId = $request->input('user_id');
        $referrerId = $request->input('referrer_id');
        $promoCode = $request->input('promo_code');

        $result = $this->referralService->attach($userId, $referrerId);

        if ($result) {
            SendWelcomeEmailJob::dispatch($userId, $promoCode, 100);

            return response()->json([
                'success' => true,
                'message' => 'User successfully attached to referrer',
            ], 200);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Failed to attach user',
            ], 400);
        }
    }

    public function getStats(Request $request, int $userId)
    {
        $stats = $this->referralService->getStats($userId);

        return response()->json($stats, 200);
    }

    public function getReferralLink(Request $request, int $userId)
    {
        $user = User::find($userId);

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        $canBeReferrer = $this->referralService->canBeReferrer($userId);

        $link = 'https://example.com/register?ref=' . $userId;

        return response()->json([
            'referral_link' => $link,
            'user_id' => $userId,
            'total_referrals' => $user->total_referrals,
        ], 200);
    }

    public function detach(Request $request, int $userId)
    {
        $this->referralService->detach($userId);

        return response()->json([
            'success' => true,
            'message' => 'User detached from referrer',
        ], 200);
    }

    public function bulkAttach(Request $request)
    {
        $referrerId = $request->input('referrer_id');
        $userIds = $request->input('user_ids', []);

        $results = [
            'success' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        foreach ($userIds as $userId) {
            try {
                $result = $this->referralService->attach($userId, $referrerId);
                if ($result) {
                    $results['success']++;
                    
                    SendWelcomeEmailJob::dispatch($userId, null, 100);
                } else {
                    $results['failed']++;
                }
            } catch (\Exception $e) {
                $results['failed']++;
                $results['errors'][] = "User {$userId}: " . $e->getMessage();
            }
        }

        return response()->json($results, 200);
    }
}
