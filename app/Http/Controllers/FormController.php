<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;
use GuzzleHttp\Client;

class FormController extends Controller
{
    public function handleForm(Request $request)
    {
        $formData = $request->all();

        // Send data to OpenAI (or wherever)
        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . env('OPENAI_API_KEY'),
            ])->post('https://api.openai.com/v1/chat/completions', [
                'model' => 'gpt-4o-mini',
                'messages' => [
                    ['role' => 'system', 'content' => 'You are an assistant that helps write good email replies. Basically in this formdata you are getting summaries of the pages of website, you have to make email replies on the basis of those summaries, if user email query is not found in the summaries then just reply with a generic email. Also in the end under greeting section dont puyt anything name or something else, you only have to create the email body. dont create email greater than 300 words. Try to make it under 150-100 words, but if the data is more then you can reach to 300 words.'],
                    ['role' => 'user', 'content' => json_encode($formData)]
                ],
            ]);

            $aiResponse = $response->json();
            $content = $aiResponse['choices'][0]['message']['content'] ?? '(No response)';
            $totalTokenUsage = $aiResponse['usage']['total_tokens'] ?? 0;

            // Extract subject from AI reply
            if (preg_match('/Subject:(.*)\n/i', $content, $matches)) {
                $subject = trim($matches[1]);
            } else {
                $subject = '(No subject found)';
            }

            // Extract email body (remove "Subject:" line)
            $emailBody = trim(preg_replace('/^Subject:.*\n/i', '', $content));

            // Extract sender email from form
            $userEmail = $formData['form_data']['your-email'] ?? '(No email found)';

            // Log only the essential info
            // Log::info("AI Email Subject: {$subject}");
            // Log::info("User Email: {$userEmail}");
            // Log::info("AI Email Body:\n{$emailBody}");

            // Return clean response
            return response()->json([
                'status' => 'success',
                'user_email' => $userEmail,
                'subject' => $subject,
                'ai_response' => $emailBody,
            ]);
        } catch (\Exception $e) {
            Log::error('AI Error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()]);
        }
    }
}
