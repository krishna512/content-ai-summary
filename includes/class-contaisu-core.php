<?php
if (!defined('ABSPATH')) exit;

class CONTAISU_Core {
    protected $api_key;
    protected $meta_key = '_ai_news_summary';

    public function __construct() {
        // Load the API key from settings
        $this->api_key = get_option('contaisu_summary_api_key');
    }

    /**
     * Get allowed post types for AI summary generation
     */
    public function get_allowed_post_types() {
        $post_types = get_option('contaisu_post_types', ['post']);
        return array_filter($post_types, 'post_type_exists');
    }

    /**
     * Generate AI-powered summary using Gemini API
     */
    public function generate_summary($content) {
        $api_key = get_option('contaisu_summary_api_key');

        if (empty($api_key)) {
            return new WP_Error('invalid_api_key', __('Missing Gemini API key', 'content-ai-summary'));
        }

        // Gemini API endpoint (v1beta with gemini-pro or flash)
        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($api_key);

        // Prompt as a regular PHP string
         $prompt = '
        You are a multilingual summarizer. Summarize the following news article in the **same language** as the input (may be Nepali or English). 

        Instructions:
        - Write exactly **3 bullet points** summarizing the key content.
        - Use an HTML unordered list.
        - Each bullet point must be inside a `<li>` tag.
        - Do **not** use markdown, code blocks, or triple backticks.
        - Format must be like:
        <ul>
          <li>First point</li>
          <li>Second point</li>
          <li>Third point</li>
        </ul>

        Now summarize this content:
        ';

        

        // Use wp_strip_all_tags instead of strip_tags
        $input_text = mb_substr(wp_strip_all_tags($content), 0, 3000, 'UTF-8');

        $request_body = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt . $input_text]
                    ]
                ]
            ]
        ];

        $response = wp_remote_post($url, [
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body' => json_encode($request_body),
            'timeout' => 20
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $status_code = wp_remote_retrieve_response_code($response);
    
        $body = json_decode(wp_remote_retrieve_body($response), true);

        if ($status_code !== 200) {
            return new WP_Error(
                'api_error',
                __('Gemini API Error: ', 'content-ai-summary') .
                ($body['error']['message'] ?? __('Unknown error', 'content-ai-summary'))
            );
        }

        return $body['candidates'][0]['content']['parts'][0]['text'] ?? false;
    }
}
