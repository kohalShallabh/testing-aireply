<?php
namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Subscription;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends Controller
{
    public static function checkSubscription(Request $request)
    {
        $siteUrl = $request->input('site_url');

        $subscription = Subscription::where('site_url', $siteUrl)->first();

        if ($subscription) {
            return response()->json([
                'status' => 'active',
                'plan' => $subscription->plan,
                'token_limit' => $subscription->token_limit,
                'tokens_used' => $subscription->tokens_used,
            ]);
        }

        return response()->json([
            'status' => 'inactive',
        ]);
    }

    public static function subscriptionActive(Request $request)
    {
        $id = $request->auth_user['id'];

        $subscription = Subscription::where('user_id', $id)->first();
        if(empty($subscription)) {
            return false;
        }
        if ($subscription->status === 'active') {
            return true;
        }

        return false;
    }

    public function logs(Request $request)
    {
        $userId = $request->auth_user->id;

        // If logs are stored in the subscription table itself
        $subscription = Subscription::where('user_id', $userId)->orderBy('created_at', 'desc')->get();

        if (!$subscription) {
            return response()->json([
                'message' => 'No subscription found'
            ], 404);
        }

        return response()->json([
            'subscription' => $subscription
        ]);
    }
}
