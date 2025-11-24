<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FormController;
use Illuminate\Support\Facades\Http;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\StripeController;
use App\Http\Controllers\WpWordCountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SummarizeController;
use App\Http\Controllers\StripeWebhookController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
Route::post('/check-subscription', [SubscriptionController::class, 'checkSubscription']);
Route::post('/cf7-data', [FormController::class, 'handleForm']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);
Route::middleware(['jwt.verify'])->group(function () {
    Route::post('/cancel-subscription', [StripeWebhookController::class, 'cancelSubscription']);
    Route::post('/create-checkout-session', [StripeController::class, 'createCheckoutSession']);
    Route::post('/wp/wordcount', [WpWordCountController::class, 'analyze']);
    Route::post('/summarize', [SummarizeController::class, 'summarize']);
    Route::get('/subscription/logs', [SubscriptionController::class, 'logs']);
});
Route::post('/stripe/webhook', [StripeWebhookController::class, 'handleWebhook']);

Route::post('/receive-form', function (Request $request) {
    // Log or store incoming data
    Log::info('Received CF7 data:', $request->all());

    // Return a JSON response
    return response()->json([
        'success' => true,
        'message' => 'Data received successfully from WordPress!',
        'received' => $request->all()
    ]);
});

