<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WpWordCountController extends Controller
{
    public function analyze(Request $request)
    {
        $request->validate([
            'post_ids' => 'required|array',
        ]);

        $user = $request->user();
        $baseUrl = rtrim($request->site_url, "/");

        $results = [];
        $totalWords = 0;
        $totalPages = 0;

        foreach ($request->post_ids as $postId) {
            // Default fallbacks
            $wordCount = 0;
            $pageCount = 1;
            $title = 'N/A';
            $type = 'unknown';

            // Try fetching from Posts endpoint
            try {
                $response = Http::get("$baseUrl/wp-json/wp/v2/posts/{$postId}");

                // If not found (404), try pages
                if ($response->status() === 404) {
                    $response = Http::get("$baseUrl/wp-json/wp/v2/pages/{$postId}");
                }
            } catch (\Exception $e) {
                Log::warning("HTTP request failed for ID {$postId}: " . $e->getMessage());
                $response = null;
            }

            // If fetch succeeded, parse content
            if ($response && $response->successful()) {
                $post = $response->json();

                $type = $post['type'] ?? ($post['post_type'] ?? 'unknown');
                $title = $post['title']['rendered'] ?? ($post['title'] ?? 'Untitled');

                // Extract & clean up content
                $content = strip_tags($post['content']['rendered'] ?? ($post['content'] ?? ''));
                $content = html_entity_decode($content, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $content = preg_replace(['/\\s+/', "/(\\r?\\n)+/"], [' ', "\n"], $content);
                $content = trim($content);

                // Word count and page count (2000 words per page)
                $wordCount = str_word_count($content);
                $pageCount = (int) max(0, ceil($wordCount / 2000.0));
            } else {
                // If fetch failed, log and assume 1 page (wordCount = 0)
                Log::warning("Failed to fetch content for ID {$postId}");
                $wordCount = 0;
                $pageCount = 1;
            }

            $results[] = [
                'id'          => $postId,
                'type'        => $type,
                'title'       => $title,
                'word_count'  => $wordCount,
                'page_count'  => $pageCount,
            ];

            $totalWords += $wordCount;
            $totalPages += $pageCount;
        }

        // SELECT_LIMIT check (env SELECT_LIMIT expected to be integer)
        $selectLimit = (int) env('SELECT_LIMIT', 10);

        if ($user) {
            // If over limit -> return error (do not save)
            if ($totalPages > $selectLimit) {
                return response()->json([
                    'success' => false,
                    'error'   => 'You have selected too many pages. Please select less than ' . $selectLimit . ' pages.',
                    'code'    => 'limit_exceeded',
                    'data'    => [
                        'items'  => $results,
                        'totals' => [
                            'total_words' => $totalWords,
                            'total_pages' => $totalPages,
                        ]
                    ]
                ]);
            }

            // Under limit -> save selected_pages and return success
            $user->selected_pages = $totalPages;
            $user->save();
        } else {
            // If no user (should not happen when using jwt.verify), still enforce limit
            if ($totalPages > $selectLimit) {
                return response()->json([
                    'success' => false,
                    'error'   => 'You have selected too many pages. Please select less than ' . $selectLimit . ' pages.',
                    'code'    => 'limit_exceeded',
                    'data'    => [
                        'items'  => $results,
                        'totals' => [
                            'total_words' => $totalWords,
                            'total_pages' => $totalPages,
                        ]
                    ]
                ]);
            }
        }

        // Final response when allowed
        return response()->json([
            'success' => true,
            'data' => [
                'items' => $results,
                'totals' => [
                    'total_words' => $totalWords,
                    'total_pages' => $totalPages,
                ]
            ]
        ]);
    }
}
