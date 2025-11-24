<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

use Stripe\Webhook;
use Stripe\Stripe;
use App\Models\User;
use App\Models\Subscription;
use Carbon\Carbon;

class StripeWebhookController extends Controller
{
    public function handleWebhook(Request $request)
    {
        $payload = $request->getContent();
        $sigHeader = $request->header('Stripe-Signature');
        $secret = env('STRIPE_WEBHOOK_SECRET');

        try {
            $event = Webhook::constructEvent($payload, $sigHeader, $secret);
        } catch (\Throwable $e) {
            Log::warning("Stripe webhook error: ".$e->getMessage());
            return response()->json(['message' => 'Invalid'], 400);
        }

        $type = $event->type;
        $data = $event->data->object;

        DB::beginTransaction();
        try {

            match ($type) {
                'checkout.session.completed'   => $this->checkoutCompleted($data),
                'customer.subscription.created',
                'customer.subscription.updated' => $this->subscriptionUpdated($data),
                'customer.created'              => $this->customerCreated($data),
                'customer.subscription.deleted' => $this->subscriptionDeleted($data),
                // 'invoice.paid'                  => $this->invoicePaid($data),
                // 'invoice.payment_failed'        => $this->invoiceFailed($data),
                default                         => Log::info("Unhandled: ".$type),
            };

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            Log::error("Stripe webhook handler failed: ".$e->getMessage());
            return response()->json(['message' => 'Error'], 500);
        }

        return response()->json(['received' => true], 200);
    }

    // -----------------------------------------------------------
    // CHECKOUT SESSION COMPLETED
    // -----------------------------------------------------------
    protected function checkoutCompleted($data)
    {
        $customerId     = $data->customer ?? null;
        $subscriptionId = $data->subscription ?? null;
        $metadata       = $data->metadata ?? null;
        Log::warning("Metadata:". json_encode($metadata));

        if (!$subscriptionId) {
            Log::warning("Checkout completed but no subscription ID found");
            return;
        }

        // STEP 1: Find user
        if ($metadata && isset($metadata->user_id)) {
            $user = User::find($metadata->user_id);
        } else {
            $email = $data->customer_details->email ?? null;
            $user  = $email ? User::where('email', $email)->first() : null;
        }

        if (!$user) {
            Log::warning("No matching user for checkout.session.completed");
            return;
        }

        // Save customer ID on user
        if ($customerId) {
            $user->stripe_id = $customerId;
            $user->save();
        }

        // STEP 2: Create or update subscription
        Subscription::updateOrCreate(
            ['stripe_subscription_id' => $subscriptionId],
            [
                'user_id'             => $user->id,
                'status'              => 'active',
                'plan'                => null,   // plan will be updated when subscription.updated arrives
                'current_period_end'  => null,
                'site_url'            => $metadata->site_url ?? null,
            ]
        );
    }

    // -----------------------------------------------------------
    // CUSTOMER CREATED
    // -----------------------------------------------------------
    protected function customerCreated($data)
    {
        if (!isset($data->metadata->user_id) || empty($data->metadata->user_id)) {
            Log::warning("customer.created webhook missing user id");
            return;
        }

        $user = User::where('id', $data->metadata->user_id)->first();
        if ($user) {
            $user->stripe_customer_id = $data->id; // correct field
            $user->save();
            // Log::info("Saved stripe_customer_id for user: {$user->email}");
        }
    }

    // -----------------------------------------------------------
    // FUNCTION TO ELIMINATE DUPLICATES
    // -----------------------------------------------------------

    protected function saveOrUpdateSubscription($user, $siteUrl, $subscriptionId, $status, $priceId, $periodEnd)
    {
        // Data for new subscription row
        $newData = [
            'user_id' => $user->id,
            'stripe_subscription_id' => $subscriptionId,
            'status' => $status,
            'plan' => $priceId,
            'current_period_end' => $periodEnd,
            'site_url' => $siteUrl,
        ];

        // Check if any subscription exists for this site_url
        $existingForSite = Subscription::where('site_url', $siteUrl)->get();

        if ($existingForSite->count() > 0) {
            foreach ($existingForSite as $oldSub) {
                // If old subscription is active → mark expired
                if ($oldSub->status === 'active') {
                    $oldSub->update(['status' => 'canceled']);
                    Log::info("Marked old subscription {$oldSub->id} as expired for site: {$siteUrl}");
                }
            }
        }

        // Now safely create new row
        Subscription::create($newData);

        // Log::info("Created NEW subscription row for site: {$siteUrl}");
    }


    // -----------------------------------------------------------
    // SUBSCRIPTION UPDATED
    // -----------------------------------------------------------
    protected function subscriptionUpdated($data)
    {
        $stripeCustomerId = $data->customer;
        $user = User::where('stripe_customer_id', $stripeCustomerId)->first();

        if (!$user) {
            Log::warning("subscription.updated: No user found for customer {$stripeCustomerId}");
            return;
        }

        $siteUrl = $data->metadata->site_url ?? null;
        $subscriptionId = $data->id;
        $status = $data->status;
        $planId = $data->items->data[0]->price->id ?? null;

        $periodEnd = isset($data->current_period_end)
            ? Carbon::createFromTimestamp($data->current_period_end)
            : null;

        // Use your smart handler to avoid duplicates
        $this->saveOrUpdateSubscription(
            $user,
            $siteUrl,
            $subscriptionId,
            $status,
            $planId,
            $periodEnd
        );
    }

    // -----------------------------------------------------------
    // TO UPDATE THE DATABASE AFTER CANCELLATION
    // -----------------------------------------------------------
    protected function subscriptionDeleted($data)
    {
        $sub = Subscription::where('stripe_subscription_id', $data->id)->first();
        if (!$sub) return;

        $sub->update([
            'status' => 'canceled'
        ]);
    }

    // -----------------------------------------------------------
    // INVOICE PAID
    // -----------------------------------------------------------
    protected function invoicePaid($data)
    {
        $subscriptionId = $data->subscription ?? null;
        if (!$subscriptionId) return;

        $periodEnd = $data->lines->data[0]->period->end ?? null;
        $periodEnd = $periodEnd ? date('Y-m-d H:i:s', $periodEnd) : null;

        $sub = Subscription::where('stripe_subscription_id', $subscriptionId)->first();
        if ($sub) {
            $sub->update([
                'status'             => 'active',
                'current_period_end' => $periodEnd
            ]);
        }
    }

    // -----------------------------------------------------------
    // INVOICE PAYMENT FAILED
    // -----------------------------------------------------------
    protected function invoiceFailed($data)
    {
        $subscriptionId = $data->subscription ?? null;
        if (!$subscriptionId) return;

        $sub = Subscription::where('stripe_subscription_id', $subscriptionId)->first();
        if ($sub) {
            $sub->update([
                'status' => 'past_due'
            ]);
        }
    }

    // -----------------------------------------------------------
    // CANCEL SUBSCRIPTION
    // ----------------------------------------------------------
    public function cancelSubscription(Request $request)
    {
        $userId = $request->auth_user->id;
        $subscriptionId = Subscription::where('user_id', $userId)->where('status', 'active')->first();
        $stripeSubscriptionId = $subscriptionId?->stripe_subscription_id;

        if (! $stripeSubscriptionId) {
            return response()->json(['error' => 'No subscription found'], 400);
        }

        Stripe::setApiKey(env('STRIPE_SECRET'));

        try {
            // Cancel on Stripe
            $sub = \Stripe\Subscription::retrieve($stripeSubscriptionId);
            $sub->cancel();

            // Update DB
            Subscription::where('stripe_subscription_id', $stripeSubscriptionId)
                ->update(['status' => 'canceled']);

            return response()->json(['message' => 'Subscription cancelled!']);
        } catch (\Throwable $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
