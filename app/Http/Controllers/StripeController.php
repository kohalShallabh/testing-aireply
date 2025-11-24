<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Stripe\Customer;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class StripeController extends Controller
{
    public function createCheckoutSession(Request $request)
    {
        $user = $request->auth_user;
        $site_url = $request->site_url;

        Stripe::setApiKey(env('STRIPE_SECRET'));

        $plan = $request->plan;
        $priceId = match ($plan) {
            'pro' => env('STRIPE_PRO_PRICE_ID'),
            'vip' => env('STRIPE_VIP_PRICE_ID'),
            default => env('STRIPE_BASIC_PRICE_ID'),
        };
        
        $stripeCustomer = Customer::create([
            'email' => $user->email,
            'metadata' => [
                'user_id' => $user->id,
                'wp_email' => $user->email,
            ],
        ]);

        $session = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => [[
                'price' => $priceId,
                'quantity' => 1,
            ]],
            'mode' => 'subscription',
            'customer' => $stripeCustomer->id,
            'subscription_data' => [
                'metadata' => [
                    'user_id' => $user->id,
                    'wp_email' => $user->email,
                    'site_url' => $site_url
                ],
            ],
            'success_url' => env('APP_URL') . '/success?site_url=' . urlencode($site_url),
            'cancel_url' => env('APP_URL') . '/cancel',
        ]);


        return response()->json(['url' => $session->url]);
    }

    public function success()
    {
        return view('stripe.success');
    }
}