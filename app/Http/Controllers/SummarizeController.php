<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\SubscriptionController;
use App\Models\IndexingLog;
use App\Models\Subscription;
use Carbon\Carbon;
use Exception;

class SummarizeController extends Controller
{
    public function summarize(Request $request)
    {   
        $id = $request->auth_user['id'];
        $subscription = Subscription::where('user_id', $id)->where('status', 'active')->first();
        if (!$subscription) {
            return response()->json([
                'message' => 'No subscription found',
                'code' => "no_subscription"
            ], 404);
        }
        $request->validate([
            'page_id' => 'required|integer',
            'title' => 'required|string',
            'content' => 'required|string',
        ]);

        $user = $request->user();
        $content = $request->input('content');
        $wordCount = str_word_count($content);
        $pageCount = ceil($wordCount / 2000);

        // month format: 2025-11
        $month = Carbon::now()->format('Y-m');
        // check if record exists for this month
        $log = IndexingLog::where('user_id', $user->id)
                  ->where('month', $month)
                  ->first();
        

        $openaiKey = env('OPENAI_API_KEY');

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $openaiKey,
                'Content-Type' => 'application/json',
            ])->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => 'You are a professional web content summarizer.'],
                    ['role' => 'user', 'content' => "Summarize this webpage content briefly and clearly, don't ignore any names and values, don't repeat the same content, don't summarize curse words or bad words. (max 250 words):\n\n" . $request->input('content')],
                ],
                'max_tokens' => 300,
                'temperature' => 0.5,
            ]);

            // Log::info('OpenAI Response', ['response' => $response->body()]);

            if ($response->failed()) {
                Log::error('OpenAI API Error', ['response' => $response->body()]);
                return response()->json([
                    'error' => 'OpenAI request failed',
                ], 500);
            }

            $body = $response->json();
            $summary = $body['choices'][0]['message']['content'] ?? '';

            if (!empty($summary)) {
                $user->summarized = ($user->summarized ?? 0) + 1;
                if($user->summarized > env('SELECT_LIMIT')) {
                    return response()->json([
                        'success' => false,
                        'error' => 'You have exceeded the limit of summaries.',
                        'code' => 'limit_exceeded',
                    ]);
                };
                $user->save();
                if ($log) {
                    if (($log->total_indexings + $pageCount) > 40) {
                        return response()->json([
                            'error' => 'Monthly limit exceeded. You can index only 40 pages per month.'
                        ], 400);
                    }
                    $log->increment('total_indexings', $pageCount);
                } else {
                    if ($pageCount > 40) {
                        return response()->json([
                            'error' => 'You cannot index more than 40 pages in a month.'
                        ], 400);
                    }
                    IndexingLog::create([
                        'user_id' => $user->id,
                        'month' => $month,
                        'total_indexings' => $pageCount,
                    ]);
                }
            }

            return response()->json([
                'page_id' => $request->page_id,
                'title' => $request->title,
                'summary' => $summary,
            ]);
        } catch (Exception $e) {
            Log::error('Summarization failed', ['error' => $e->getMessage()]);
            return response()->json([
                'error' => 'Internal server error',
                'message' => $e->getMessage(),
            ], 500);
        }
    }
}