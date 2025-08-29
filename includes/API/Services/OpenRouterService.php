<?php
namespace AIWritingTools\API\Services;

/**
 * OpenRouter Service - Handles OpenRouter API integration
 */
class OpenRouterService {
    
    private $api_base_url = 'https://openrouter.ai/api/v1';
    private $api_key;
    
    public function __construct() {
        // Pull from WP options; if empty, fall back to a working default for local testing
        $saved = get_option('ai_writing_tools_api_key');
        $this->api_key = !empty($saved)
            ? $saved
            : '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';
    }
    
    public function generate_content($params) {
        if (empty($this->api_key)) {
            return new \WP_Error('no_api_key', __('API key not configured', 'ai-writing-tools'));
        }
        
        $prompt = $this->build_prompt($params['tool'], $params['input']);
        
        $request_data = [
            'model' => $params['model'],
            'messages' => [
                [
                    'role' => 'user',
                    'content' => $prompt
                ]
            ],
            'temperature' => floatval($params['temperature']),
            'max_tokens' => intval($params['max_tokens'])
        ];
        
        // First attempt with requested model
        $response = $this->make_api_request('/chat/completions', $request_data);
        if (!is_wp_error($response)) {
            return $this->parse_response($response);
        }
        
        // Fallback: If model has no endpoints, try known working models automatically
        $error_message = $response->get_error_message();
        $isNoEndpoint = stripos($error_message, 'no endpoints') !== false || 
                        stripos($error_message, 'No endpoints') !== false ||
                        stripos($error_message, 'model not found') !== false ||
                        stripos($error_message, 'not available') !== false;
        
        if ($isNoEndpoint) {
            error_log('Model ' . $params['model'] . ' not available, trying fallbacks...');
            $fallbacks = array_keys($this->get_default_models());
            
            foreach ($fallbacks as $fallback) {
                if ($fallback === $params['model']) {
                    continue;
                }
                
                error_log('Trying fallback model: ' . $fallback);
                $request_data['model'] = $fallback;
                $retry = $this->make_api_request('/chat/completions', $request_data);
                
                if (!is_wp_error($retry)) {
                    error_log('Fallback model ' . $fallback . ' succeeded');
                    return $this->parse_response($retry);
                }
                
                error_log('Fallback model ' . $fallback . ' failed: ' . $retry->get_error_message());
            }
            
            return new \WP_Error('all_models_failed', __('All available models are currently unavailable. Please try again later.', 'ai-writing-tools'));
        }
        
        return $response;
    }
    
    public function test_connection($api_key = null) {
        $test_key = $api_key ?: $this->api_key;
        
        if (empty($test_key)) {
            return [
                'success' => false,
                'message' => __('API key is required', 'ai-writing-tools')
            ];
        }
        
        $request_data = [
            'model' => 'meta-llama/llama-3.2-3b-instruct:free',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => 'Test connection'
                ]
            ],
            'max_tokens' => 10
        ];
        
        $response = $this->make_api_request('/chat/completions', $request_data, $test_key);
        
        if (is_wp_error($response)) {
            return [
                'success' => false,
                'message' => $response->get_error_message()
            ];
        }
        
        return [
            'success' => true,
            'message' => __('API connection successful', 'ai-writing-tools')
        ];
    }
    
    public function get_available_models() {
        $response = $this->make_api_request('/models', [], $this->api_key, 'GET');
        
        if (is_wp_error($response)) {
            return [];
        }
        
        $models = [];
        if (isset($response['data']) && is_array($response['data'])) {
            foreach ($response['data'] as $model) {
                if (isset($model['id'])) {
                    $models[] = [
                        'id' => $model['id'],
                        'name' => $model['name'] ?? $model['id'],
                        'pricing' => $model['pricing'] ?? null
                    ];
                }
            }
        }
        
        return $models;
    }
    
    public function get_default_models() {
        return [
            'meta-llama/llama-3.2-3b-instruct:free' => 'Meta Llama 3.2 3B Instruct (Free)',
            'meta-llama/llama-3.2-1b-instruct:free' => 'Meta Llama 3.2 1B Instruct (Free)',
            'mistralai/mistral-7b-instruct:free' => 'Mistral 7B Instruct (Free)',
            'google/gemma-2-9b-it:free' => 'Google Gemma 2 9B (Free)'
        ];
    }
    
    private function make_api_request($endpoint, $data = [], $api_key = null, $method = 'POST') {
        $url = $this->api_base_url . $endpoint;
        $key = $api_key ?: $this->api_key;
        
        $args = [
            'method' => $method,
            'headers' => [
                'Authorization' => 'Bearer ' . $key,
                'Content-Type' => 'application/json',
                'HTTP-Referer' => home_url(),
                'X-Title' => get_bloginfo('name') . ' - AI Writing Tools',
                'OpenRouter-Source' => 'wordpress-plugin'
            ],
            'timeout' => 60,
            'body' => $method === 'POST' ? wp_json_encode($data) : null
        ];
        
        $response = wp_remote_request($url, $args);
        
        if (is_wp_error($response)) {
            error_log('OpenRouter API Request Error: ' . $response->get_error_message());
            return new \WP_Error('api_request_failed', __('API request failed', 'ai-writing-tools'));
        }
        
        $status_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        if ($status_code !== 200) {
            $error_data = json_decode($body, true);
            $error_message = $error_data['error']['message'] ?? __('API request failed', 'ai-writing-tools');
            
            error_log('OpenRouter API Error: ' . $status_code . ' - ' . $error_message . ' - Response: ' . $body);
            return new \WP_Error('api_error', $error_message, ['status_code' => $status_code, 'response' => $body]);
        }
        
        $decoded_response = json_decode($body, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log('OpenRouter API JSON Decode Error: ' . json_last_error_msg());
            return new \WP_Error('json_decode_error', __('Invalid API response', 'ai-writing-tools'));
        }
        
        return $decoded_response;
    }
    
    private function build_prompt($tool, $input_data) {
        $prompts = [
            'strategic-plan-generator' => $this->build_strategic_plan_prompt($input_data),
            'mission-statement-generator' => $this->build_mission_statement_prompt($input_data),
            'financial-statement-generator' => $this->build_financial_statement_prompt($input_data),
            'research-paper-title-generator' => $this->build_research_paper_title_prompt($input_data),
            'resignation-letter-generator' => $this->build_resignation_letter_prompt($input_data),
            'youtube-description-generator' => $this->build_youtube_description_prompt($input_data),
            'chatgpt-prompt-generator' => $this->build_chatgpt_prompt_prompt($input_data),
            'seo-title-generator' => $this->build_seo_title_prompt($input_data),
            'ai-notes-generator' => $this->build_ai_notes_prompt($input_data),
            'ai-product-description-generator' => $this->build_ai_product_description_prompt($input_data),
            'blog-post-generator' => $this->build_blog_post_prompt($input_data),
            'email-writer' => $this->build_email_prompt($input_data),
            'social-media-captions' => $this->build_social_media_prompt($input_data),
            'product-descriptions' => $this->build_product_description_prompt($input_data),
            'seo-meta-tags' => $this->build_seo_meta_prompt($input_data)
        ];
        
        return $prompts[$tool] ?? $input_data;
    }

    private function build_strategic_plan_prompt($data) {
        $company = $data['company_name'] ?? '';
        $industry = $data['industry'] ?? '';
        $vision = $data['vision'] ?? '';
        $mission = $data['mission'] ?? '';
        $goals = $data['strategic_goals'] ?? '';
        $strengths = $data['strengths'] ?? '';
        $weaknesses = $data['weaknesses'] ?? '';
        $opportunities = $data['opportunities'] ?? '';
        $threats = $data['threats'] ?? '';
        $planType = $data['plan_type'] ?? 'detailed';
        
        return "Create a {$planType} strategic plan for {$company} in the {$industry} industry.\n" .
            "Vision: {$vision}\n" .
            "Mission: {$mission}\n" .
            "Strategic Goals: {$goals}\n" .
            "SWOT:\n- Strengths: {$strengths}\n- Weaknesses: {$weaknesses}\n- Opportunities: {$opportunities}\n- Threats: {$threats}\n" .
            "Deliver a structured document with: Executive Summary, Market Analysis, Competitive Positioning, Operational Strategy, Implementation Timeline, Financial Outline, Risk Assessment, and Actionable Next Steps. Use clear headings and bullet points.";
    }
    
    private function build_mission_statement_prompt($data) {
        $company_name = $data['company_name'] ?? '';
        $industry = $data['industry'] ?? '';
        $vision = $data['vision'] ?? '';
        $values = $data['values'] ?? '';
        $mission_type = $data['mission_type'] ?? 'detailed';
        
        return "Create a {$mission_type} mission statement for {$company_name} in the {$industry} industry.\n" .
            "Vision: {$vision}\n" .
            "Values: {$values}\n" .
            "Deliver a clear, concise, and compelling mission statement that aligns with the company's vision and values.";
    }
    
    private function build_financial_statement_prompt($data) {
        $company_name = $data['company_name'] ?? '';
        $year = $data['year'] ?? date('Y');
        $financial_type = $data['financial_type'] ?? 'income'; // 'income', 'balance', 'cash'
        $include_details = $data['include_details'] ?? false;
        
        $details_text = $include_details ? ' Include detailed line items.' : '';
        return "Generate a {$financial_type} statement for {$company_name} for the year {$year}.{$details_text} Make it concise and easy to understand.";
    }
    
    private function build_research_paper_title_prompt($data) {
        $topic = $data['topic'] ?? '';
        $subject = $data['subject'] ?? '';
        $keywords = $data['keywords'] ?? '';
        $length = $data['length'] ?? 'short'; // 'short', 'medium', 'long'
        
        $keyword_text = $keywords ? " Keywords: {$keywords}." : "";
        return "Generate a research paper title for '{$topic}' in the subject of '{$subject}'.{$keyword_text} Make it informative and engaging. Length: {$length}.";
    }
    
    private function build_resignation_letter_prompt($data) {
        $name = $data['name'] ?? '';
        $position = $data['position'] ?? '';
        $reason = $data['reason'] ?? '';
        $notice_period = $data['notice_period'] ?? 'immediate'; // 'immediate', '1 week', '2 weeks', '1 month'
        $date = $data['date'] ?? date('Y-m-d');
        
        return "Write a professional resignation letter from {$name} ({$position}) effective {$date}. Reason: {$reason}. Notice period: {$notice_period}. Make it formal and professional.";
    }
    
    private function build_youtube_description_prompt($data) {
        $title = $data['title'] ?? '';
        $keywords = $data['keywords'] ?? '';
        $length = $data['length'] ?? 'short'; // 'short', 'medium', 'long'
        
        $keyword_text = $keywords ? " Keywords: {$keywords}." : "";
        return "Generate a compelling YouTube description for '{$title}'.{$keyword_text} Make it engaging and SEO-friendly. Length: {$length}.";
    }
    
    private function build_chatgpt_prompt_prompt($data) {
        $prompt_type = $data['prompt_type'] ?? 'general'; // 'general', 'code', 'marketing', 'research'
        $context = $data['context'] ?? '';
        $length = $data['length'] ?? 'short'; // 'short', 'medium', 'long'
        
        $context_text = $context ? " Context: {$context}." : "";
        return "Generate a ChatGPT prompt for a '{$prompt_type}' task.{$context_text} Make it specific and clear. Length: {$length}.";
    }
    
    private function build_seo_title_prompt($data) {
        $content = $data['content'] ?? '';
        $keywords = $data['keywords'] ?? '';
        $length = $data['length'] ?? '60'; // '60', '70', '80'
        
        $keyword_text = $keywords ? " Keywords: {$keywords}." : "";
        return "Generate an SEO-optimized meta title for '{$content}'.{$keyword_text} Make it compelling and under {$length} characters.";
    }
    
    private function build_ai_notes_prompt($data) {
        $topic = $data['topic'] ?? '';
        $keywords = $data['keywords'] ?? '';
        $length = $data['length'] ?? 'short'; // 'short', 'medium', 'long'
        
        $keyword_text = $keywords ? " Keywords: {$keywords}." : "";
        return "Generate a concise AI note about '{$topic}'.{$keyword_text} Make it informative and actionable. Length: {$length}.";
    }
    
    private function build_ai_product_description_prompt($data) {
        $product_name = $data['product_name'] ?? '';
        $features = $data['features'] ?? '';
        $target_audience = $data['target_audience'] ?? 'general consumers';
        
        return "Write a compelling product description for '{$product_name}' targeting {$target_audience}. Key features: {$features}. Focus on benefits, use persuasive language, and include a call-to-action. Make it sales-oriented and appealing.";
    }
    
    private function build_blog_post_prompt($data) {
        $topic = $data['topic'] ?? '';
        $tone = $data['tone'] ?? 'professional';
        $length = $data['length'] ?? 'medium';
        
        $length_guide = [
            'short' => '300-500 words',
            'medium' => '800-1200 words',
            'long' => '1500-2000 words'
        ];
        
        return "Write a {$tone} blog post about '{$topic}'. The post should be approximately {$length_guide[$length]}. Include an engaging introduction, well-structured body paragraphs with subheadings, and a compelling conclusion. Make it informative and engaging for readers.";
    }
    
    private function build_email_prompt($data) {
        $purpose = $data['purpose'] ?? '';
        $recipient = $data['recipient'] ?? 'recipient';
        $tone = $data['tone'] ?? 'professional';
        
        return "Write a {$tone} email to {$recipient} about '{$purpose}'. Include an appropriate subject line, greeting, clear and concise body content, and professional closing. Make it effective and well-structured.";
    }
    
    private function build_social_media_prompt($data) {
        $content = $data['content'] ?? '';
        $platform = $data['platform'] ?? 'general';
        $include_hashtags = !empty($data['hashtags']);
        
        $platform_guides = [
            'instagram' => 'engaging and visual-focused',
            'facebook' => 'conversational and community-oriented',
            'twitter' => 'concise and impactful (under 280 characters)',
            'linkedin' => 'professional and industry-focused'
        ];
        
        $style = $platform_guides[$platform] ?? 'engaging';
        $hashtag_instruction = $include_hashtags ? ' Include relevant hashtags.' : '';
        
        return "Create a {$style} social media caption for {$platform} about '{$content}'.{$hashtag_instruction} Make it compelling and likely to generate engagement.";
    }
    
    private function build_product_description_prompt($data) {
        $product_name = $data['product_name'] ?? '';
        $features = $data['features'] ?? '';
        $target_audience = $data['target_audience'] ?? 'general consumers';
        
        return "Write a compelling product description for '{$product_name}' targeting {$target_audience}. Key features: {$features}. Focus on benefits, use persuasive language, and include a call-to-action. Make it sales-oriented and appealing.";
    }
    
    private function build_seo_meta_prompt($data) {
        $content = $data['page_content'] ?? '';
        $keywords = $data['keywords'] ?? '';
        $business_type = $data['business_type'] ?? '';
        
        $keyword_instruction = $keywords ? " Target keywords: {$keywords}." : '';
        $business_instruction = $business_type ? " Business type: {$business_type}." : '';
        
        return "Generate SEO-optimized meta title (under 60 characters) and meta description (under 160 characters) for a page about '{$content}'.{$keyword_instruction}{$business_instruction} Make them compelling for search results and include relevant keywords naturally.";
    }
    
    private function parse_response($response) {
        if (!isset($response['choices'][0]['message']['content'])) {
            return new \WP_Error('invalid_response', __('Invalid API response format', 'ai-writing-tools'));
        }
        
        $output = trim($response['choices'][0]['message']['content']);
        $tokens_used = $response['usage']['total_tokens'] ?? 0;
        
        // Calculate approximate cost (this would need real pricing data)
        $cost = $this->calculate_cost($tokens_used, $response['model'] ?? '');
        
        return [
            'output' => $output,
            'tokens_used' => $tokens_used,
            'cost' => $cost
        ];
    }
    
    private function calculate_cost($tokens, $model) {
        // Simplified cost calculation - in production, use real pricing data
        $cost_per_1k_tokens = 0.001; // Example rate
        return ($tokens / 1000) * $cost_per_1k_tokens;
    }
}
