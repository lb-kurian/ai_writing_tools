<?php
namespace AIWritingTools\API;

use AIWritingTools\Database\DatabaseManager;
use AIWritingTools\Database\Repository\UsageRepository;
use AIWritingTools\API\Services\OpenRouterService;
use AIWritingTools\API\Services\RateLimitService;
use AIWritingTools\API\Services\ValidationService;

/**
 * API Manager - Central API management and routing
 */
class APIManager {
    
    private $db_manager;
    private $usage_repository;
    private $openrouter_service;
    private $rate_limit_service;
    private $validation_service;
    
    public function __construct() {
        $this->db_manager = new DatabaseManager();
        $this->usage_repository = new UsageRepository($this->db_manager);
        $this->openrouter_service = new OpenRouterService();
        $this->rate_limit_service = new RateLimitService();
        $this->validation_service = new ValidationService();
    }
    
    public function register_rest_routes() {
        register_rest_route('ai-writing-tools/v1', '/generate', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_generate_request'],
            'permission_callback' => [$this, 'check_permissions'],
            'args' => [
                'tool' => [
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field'
                ],
                'input' => [
                    'required' => true,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_textarea_field'
                ],
                'model' => [
                    'required' => false,
                    'type' => 'string',
                    'sanitize_callback' => 'sanitize_text_field'
                ],
                'temperature' => [
                    'required' => false,
                    'type' => 'number',
                    'default' => 0.7
                ],
                'max_tokens' => [
                    'required' => false,
                    'type' => 'integer',
                    'default' => 2000
                ]
            ]
        ]);
        
        register_rest_route('ai-writing-tools/v1', '/tools', [
            'methods' => 'GET',
            'callback' => [$this, 'get_available_tools'],
            'permission_callback' => [$this, 'check_permissions']
        ]);
        
        register_rest_route('ai-writing-tools/v1', '/usage', [
            'methods' => 'GET',
            'callback' => [$this, 'get_user_usage'],
            'permission_callback' => [$this, 'check_permissions']
        ]);
    }
    
    public function handle_ajax_request() {
        check_ajax_referer('ai_writing_tools_nonce', 'nonce');
        
        $action = sanitize_text_field($_POST['action'] ?? '');
        
        switch ($action) {
            case 'awt_process_tool':
                $this->handle_tool_processing();
                break;
            case 'awt_load_tool':
                $this->handle_tool_loading();
                break;
            case 'awt_save_template':
                $this->handle_template_saving();
                break;
            default:
                wp_send_json_error(['message' => __('Invalid action', 'ai-writing-tools')]);
        }
    }
    
    public function handle_generate_request($request) {
        $user_id = get_current_user_id();
        $tool = $request->get_param('tool');
        $input = $request->get_param('input');
        $model = $request->get_param('model') ?: get_option('ai_writing_tools_default_model');
        $temperature = $request->get_param('temperature') ?: get_option('ai_writing_tools_temperature', 0.7);
        $max_tokens = $request->get_param('max_tokens') ?: get_option('ai_writing_tools_max_tokens', 2000);
        
        // Rate limiting check
        if (!$this->rate_limit_service->check_rate_limit($user_id)) {
            return new \WP_Error('rate_limit_exceeded', __('Rate limit exceeded. Please try again later.', 'ai-writing-tools'), ['status' => 429]);
        }
        
        // Input validation
        $validation_result = $this->validation_service->validate_input($tool, $input);
        if (is_wp_error($validation_result)) {
            return $validation_result;
        }
        
        try {
            $start_time = microtime(true);
            
            // Generate content using OpenRouter
            $result = $this->openrouter_service->generate_content([
                'tool' => $tool,
                'input' => is_array($input) ? $input : ['input' => $input],
                'model' => $model,
                'temperature' => $temperature,
                'max_tokens' => $max_tokens
            ]);
            
            $processing_time = microtime(true) - $start_time;
            
            if (is_wp_error($result)) {
                return $result;
            }
            
            // Log usage
            $this->usage_repository->log_tool_usage(
                $user_id,
                $tool,
                is_array($input) ? wp_json_encode($input) : $input,
                $result['output'],
                [
                    'tokens_used' => $result['tokens_used'],
                    'model_used' => $model,
                    'processing_time' => $processing_time,
                    'cost' => $result['cost'] ?? 0
                ]
            );
            
            // Update rate limit
            $this->rate_limit_service->increment_usage($user_id);
            
            return rest_ensure_response([
                'success' => true,
                'output' => $result['output'],
                'tokens_used' => $result['tokens_used'],
                'processing_time' => round($processing_time, 2)
            ]);
            
        } catch (\Exception $e) {
            error_log('AI Writing Tools API Error: ' . $e->getMessage());
            return new \WP_Error('api_error', __('An error occurred while processing your request.', 'ai-writing-tools'), ['status' => 500]);
        }
    }
    
    public function get_available_tools($request) {
        $enabled_tools = get_option('ai_writing_tools_enabled_tools', []);
        $all_tools = $this->get_tool_definitions();
        
        $available_tools = [];
        foreach ($all_tools as $tool_slug => $tool_data) {
            if (in_array($tool_slug, $enabled_tools)) {
                $available_tools[$tool_slug] = $tool_data;
            }
        }
        
        return rest_ensure_response($available_tools);
    }
    
    public function get_user_usage($request) {
        $user_id = get_current_user_id();
        $days = $request->get_param('days') ?: 30;
        
        $usage_stats = $this->usage_repository->get_user_usage_summary($user_id, $days);
        
        return rest_ensure_response([
            'usage_stats' => $usage_stats,
            'rate_limit_status' => $this->rate_limit_service->get_rate_limit_status($user_id)
        ]);
    }
    
    public function check_permissions($request) {
        if (!is_user_logged_in()) {
            return false;
        }
        
        $user = wp_get_current_user();
        $allowed_roles = get_option('ai_writing_tools_user_roles', ['administrator', 'editor']);
        
        return !empty(array_intersect($user->roles, $allowed_roles));
    }
    
    public function test_connection($api_key = null) {
        if (!$api_key) {
            $api_key = get_option('ai_writing_tools_api_key');
        }
        
        if (empty($api_key)) {
            return [
                'success' => false,
                'message' => __('API key is required', 'ai-writing-tools')
            ];
        }
        
        return $this->openrouter_service->test_connection($api_key);
    }
    
    private function handle_tool_processing() {
        $user_id = get_current_user_id();
        $tool = sanitize_text_field($_POST['tool'] ?? '');
        $input_data = $this->sanitize_input_data($_POST);
        
        if (empty($tool) || empty($input_data)) {
            wp_send_json_error(['message' => __('Missing required data', 'ai-writing-tools')]);
        }
        
        // Rate limiting check
        if (!$this->rate_limit_service->check_rate_limit($user_id)) {
            wp_send_json_error(['message' => __('Rate limit exceeded', 'ai-writing-tools')]);
        }
        
        try {
            $start_time = microtime(true);
            
            $result = $this->openrouter_service->generate_content([
                'tool' => $tool,
                'input' => $input_data,
                'model' => get_option('ai_writing_tools_default_model'),
                'temperature' => get_option('ai_writing_tools_temperature', 0.7),
                'max_tokens' => get_option('ai_writing_tools_max_tokens', 2000)
            ]);
            
            $processing_time = microtime(true) - $start_time;
            
            if (is_wp_error($result)) {
                wp_send_json_error(['message' => $result->get_error_message()]);
            }
            
            // Log usage
            $this->usage_repository->log_tool_usage(
                $user_id,
                $tool,
                wp_json_encode($input_data),
                $result['output'],
                [
                    'tokens_used' => $result['tokens_used'],
                    'model_used' => get_option('ai_writing_tools_default_model'),
                    'processing_time' => $processing_time,
                    'cost' => $result['cost'] ?? 0
                ]
            );
            
            wp_send_json_success([
                'output' => $result['output'],
                'tokens_used' => $result['tokens_used'],
                'processing_time' => round($processing_time, 2)
            ]);
            
        } catch (\Exception $e) {
            error_log('AI Writing Tools Processing Error: ' . $e->getMessage());
            wp_send_json_error(['message' => __('Processing failed', 'ai-writing-tools')]);
        }
    }
    
    private function handle_tool_loading() {
        $tool = sanitize_text_field($_POST['tool'] ?? '');
        
        if (empty($tool)) {
            wp_send_json_error(['message' => __('Tool not specified', 'ai-writing-tools')]);
        }
        
        $tool_definitions = $this->get_tool_definitions();
        
        if (!isset($tool_definitions[$tool])) {
            wp_send_json_error(['message' => __('Tool not found', 'ai-writing-tools')]);
        }
        
        $tool_data = $tool_definitions[$tool];
        $tool_data['form_html'] = $this->generate_tool_form($tool, $tool_data);
        
        wp_send_json_success($tool_data);
    }
    
    private function handle_template_saving() {
        $user_id = get_current_user_id();
        $template_name = sanitize_text_field($_POST['template_name'] ?? '');
        $tool_name = sanitize_text_field($_POST['tool_name'] ?? '');
        $content = sanitize_textarea_field($_POST['content'] ?? '');
        $is_public = !empty($_POST['is_public']);
        
        if (empty($template_name) || empty($tool_name) || empty($content)) {
            wp_send_json_error(['message' => __('Missing required fields', 'ai-writing-tools')]);
        }
        
        $template_repo = new \AIWritingTools\Database\Repository\TemplateRepository($this->db_manager);
        $result = $template_repo->create_template($user_id, $template_name, $tool_name, $content, $is_public);
        
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        }
        
        wp_send_json_success(['message' => __('Template saved successfully', 'ai-writing-tools')]);
    }
    
    private function sanitize_input_data($data) {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $sanitized[$key] = array_map('sanitize_textarea_field', $value);
            } else {
                $sanitized[$key] = sanitize_textarea_field($value);
            }
        }
        
        return $sanitized;
    }
    
    private function get_tool_definitions() {
        return [
            'strategic-plan-generator' => [
                'name' => 'Strategic Plan Generator',
                'description' => 'Creates comprehensive strategic plans for businesses and projects',
                'category' => 'Business',
                'fields' => [
                    'company_name' => ['type' => 'text', 'label' => 'Company/Project Name', 'required' => true],
                    'industry' => ['type' => 'select', 'label' => 'Industry/Market', 'required' => true, 'options' => ['Technology', 'Healthcare', 'Finance', 'Education', 'Retail', 'Manufacturing', 'Automation & AI', 'Other']],
                    'vision' => ['type' => 'textarea', 'label' => 'Vision Statement', 'required' => false, 'placeholder' => 'Where do you want the organization to be in 5 years?'],
                    'mission' => ['type' => 'textarea', 'label' => 'Mission Statement', 'required' => false, 'placeholder' => 'What\'s your core purpose right now?'],
                    'strategic_goals' => ['type' => 'textarea', 'label' => 'Strategic Goals', 'required' => false, 'placeholder' => 'Increase market share, Enhance product reliability'],
                    'strengths' => ['type' => 'textarea', 'label' => 'Strengths', 'required' => false, 'placeholder' => 'In-house R&D, Strong brand'],
                    'weaknesses' => ['type' => 'textarea', 'label' => 'Weaknesses', 'required' => false, 'placeholder' => 'High costs, Limited distribution'],
                    'opportunities' => ['type' => 'textarea', 'label' => 'Opportunities', 'required' => false, 'placeholder' => 'Emerging markets, New tech'],
                    'threats' => ['type' => 'textarea', 'label' => 'Threats', 'required' => false, 'placeholder' => 'Regulation changes, New competitors'],
                    'plan_type' => ['type' => 'select', 'label' => 'Plan Type', 'required' => true, 'options' => ['Detailed', 'Concise', 'One-Page', 'Creative']]
                ]
            ],
            'mission-statement-generator' => [
                'name' => 'Mission Statement Generator',
                'description' => 'Writes powerful business mission statements',
                'category' => 'Business',
                'fields' => [
                    'company_name' => ['type' => 'text', 'label' => 'Company Name', 'required' => true],
                    'industry' => ['type' => 'select', 'label' => 'Industry', 'required' => true, 'options' => ['Technology', 'Healthcare', 'Finance', 'Education', 'Retail', 'Manufacturing', 'Other']],
                    'vision' => ['type' => 'textarea', 'label' => 'Vision Statement', 'required' => false, 'placeholder' => 'What is your long-term vision?'],
                    'values' => ['type' => 'textarea', 'label' => 'Core Values', 'required' => false, 'placeholder' => 'Innovation, Integrity, Customer Focus'],
                    'target_audience' => ['type' => 'text', 'label' => 'Target Audience', 'required' => false, 'placeholder' => 'Who do you serve?'],
                    'unique_value' => ['type' => 'textarea', 'label' => 'Unique Value Proposition', 'required' => false, 'placeholder' => 'What makes you different?']
                ]
            ],
            'financial-statement-generator' => [
                'name' => 'Financial Statement Generator',
                'description' => 'Creates professional financial statements in an instant',
                'category' => 'Business',
                'fields' => [
                    'company_name' => ['type' => 'text', 'label' => 'Company Name', 'required' => true],
                    'year' => ['type' => 'select', 'label' => 'Year', 'required' => true, 'options' => ['2024', '2025', '2026']],
                    'quarter' => ['type' => 'select', 'label' => 'Period', 'required' => true, 'options' => ['Q1', 'Q2', 'Q3', 'Q4', 'Full Year']],
                    'revenue' => ['type' => 'number', 'label' => 'Revenue ($)', 'required' => false, 'placeholder' => '1000000'],
                    'net_income' => ['type' => 'number', 'label' => 'Net Income ($)', 'required' => false, 'placeholder' => '150000'],
                    'cash_flow' => ['type' => 'number', 'label' => 'Cash Flow ($)', 'required' => false, 'placeholder' => '200000'],
                    'statement_type' => ['type' => 'select', 'label' => 'Statement Type', 'required' => true, 'options' => ['Income Statement', 'Balance Sheet', 'Cash Flow', 'All Three']]
                ]
            ],
            'research-paper-title-generator' => [
                'name' => 'Research Paper Title Generator',
                'description' => 'Creates well-written titles for academic and research papers',
                'category' => 'Academic',
                'fields' => [
                    'topic' => ['type' => 'text', 'label' => 'Research Topic', 'required' => true, 'placeholder' => 'Artificial Intelligence in Healthcare'],
                    'keywords' => ['type' => 'text', 'label' => 'Key Keywords', 'required' => false, 'placeholder' => 'AI, healthcare, machine learning'],
                    'field' => ['type' => 'select', 'label' => 'Academic Field', 'required' => true, 'options' => ['Computer Science', 'Medicine', 'Engineering', 'Social Sciences', 'Business', 'Other']],
                    'length' => ['type' => 'select', 'label' => 'Title Length', 'required' => true, 'options' => ['Short', 'Medium', 'Long']],
                    'style' => ['type' => 'select', 'label' => 'Writing Style', 'required' => true, 'options' => ['Academic', 'Professional', 'Creative']]
                ]
            ],
            'resignation-letter-generator' => [
                'name' => 'Resignation Letter Generator',
                'description' => 'Crafts professional resignation letters in seconds',
                'category' => 'Job/Resume',
                'fields' => [
                    'name' => ['type' => 'text', 'label' => 'Your Name', 'required' => true],
                    'position' => ['type' => 'text', 'label' => 'Your Position', 'required' => true],
                    'company' => ['type' => 'text', 'label' => 'Company Name', 'required' => true],
                    'reason' => ['type' => 'textarea', 'label' => 'Reason for Resignation', 'required' => false, 'placeholder' => 'Career growth, Personal reasons, etc.'],
                    'notice_period' => ['type' => 'select', 'label' => 'Notice Period', 'required' => true, 'options' => ['Two weeks', 'One month', 'Immediate', 'Other']],
                    'last_day' => ['type' => 'date', 'label' => 'Last Working Day', 'required' => true],
                    'tone' => ['type' => 'select', 'label' => 'Tone', 'required' => true, 'options' => ['Professional', 'Friendly', 'Formal', 'Grateful']]
                ]
            ],
            'youtube-description-generator' => [
                'name' => 'YouTube Description Generator',
                'description' => 'Writes detailed descriptions for YT videos and channels',
                'category' => 'Social Media',
                'fields' => [
                    'title' => ['type' => 'text', 'label' => 'Video Title', 'required' => true],
                    'keywords' => ['type' => 'text', 'label' => 'Target Keywords', 'required' => false, 'placeholder' => 'AI, tutorial, beginners'],
                    'description' => ['type' => 'textarea', 'label' => 'Video Description', 'required' => false, 'placeholder' => 'Brief description of what the video covers'],
                    'length' => ['type' => 'select', 'label' => 'Description Length', 'required' => true, 'options' => ['Short', 'Medium', 'Long']],
                    'include_hashtags' => ['type' => 'checkbox', 'label' => 'Include Hashtags', 'required' => false],
                    'call_to_action' => ['type' => 'text', 'label' => 'Call to Action', 'required' => false, 'placeholder' => 'Like, Subscribe, Comment']
                ]
            ],
            'chatgpt-prompt-generator' => [
                'name' => 'ChatGPT Prompt Generator',
                'description' => 'Writes detailed prompts for OpenAI models',
                'category' => 'Prompts',
                'fields' => [
                    'prompt_name' => ['type' => 'text', 'label' => 'Prompt Name', 'required' => true, 'placeholder' => 'Business Plan Writer'],
                    'description' => ['type' => 'textarea', 'label' => 'What you want to achieve', 'required' => true, 'placeholder' => 'I need help writing a business plan for a tech startup'],
                    'tone' => ['type' => 'select', 'label' => 'Desired Tone', 'required' => true, 'options' => ['Professional', 'Casual', 'Academic', 'Creative', 'Technical']],
                    'format' => ['type' => 'select', 'label' => 'Output Format', 'required' => true, 'options' => ['Paragraph', 'Bullet Points', 'Step-by-step', 'Table', 'Free Form']],
                    'length' => ['type' => 'select', 'label' => 'Response Length', 'required' => true, 'options' => ['Short', 'Medium', 'Long']]
                ]
            ],
            'seo-title-generator' => [
                'name' => 'SEO Title Generator',
                'description' => 'Writes SEO-boosting titles in seconds',
                'category' => 'SEO',
                'fields' => [
                    'topic' => ['type' => 'text', 'label' => 'Main Topic', 'required' => true, 'placeholder' => 'Digital Marketing Strategies'],
                    'keywords' => ['type' => 'text', 'label' => 'Target Keywords', 'required' => false, 'placeholder' => 'digital marketing, SEO, strategies'],
                    'business_type' => ['type' => 'select', 'label' => 'Business Type', 'required' => false, 'options' => ['B2B', 'B2C', 'E-commerce', 'Service', 'Other']],
                    'title_type' => ['type' => 'select', 'label' => 'Title Type', 'required' => true, 'options' => ['How-to', 'List', 'Question', 'Problem-Solution', 'Generic']],
                    'length' => ['type' => 'select', 'label' => 'Title Length', 'required' => true, 'options' => ['Short (under 50 chars)', 'Medium (50-60 chars)', 'Long (over 60 chars)']]
                ]
            ],
            'ai-notes-generator' => [
                'name' => 'AI Notes Generator',
                'description' => 'Writes detailed notes and to-do lists by your input',
                'category' => 'Writing',
                'fields' => [
                    'topic' => ['type' => 'text', 'label' => 'Topic/Subject', 'required' => true, 'placeholder' => 'Project Management'],
                    'content' => ['type' => 'textarea', 'label' => 'Content to Organize', 'required' => false, 'placeholder' => 'Key points, ideas, or concepts to organize'],
                    'format' => ['type' => 'select', 'label' => 'Notes Format', 'required' => true, 'options' => ['Bullet Points', 'Numbered List', 'Mind Map', 'Table', 'Summary']],
                    'detail_level' => ['type' => 'select', 'label' => 'Detail Level', 'required' => true, 'options' => ['Basic', 'Detailed', 'Comprehensive']],
                    'include_actions' => ['type' => 'checkbox', 'label' => 'Include Action Items', 'required' => false]
                ]
            ],
            'ai-product-description-generator' => [
                'name' => 'AI Product Description Generator',
                'description' => 'Writes engaging descriptions for products you want to sell',
                'category' => 'Writing',
                'fields' => [
                    'product_name' => ['type' => 'text', 'label' => 'Product Name', 'required' => true],
                    'category' => ['type' => 'select', 'label' => 'Product Category', 'required' => true, 'options' => ['Electronics', 'Clothing', 'Home & Garden', 'Beauty', 'Sports', 'Other']],
                    'features' => ['type' => 'textarea', 'label' => 'Key Features', 'required' => false, 'placeholder' => 'Durable, lightweight, waterproof'],
                    'target_audience' => ['type' => 'text', 'label' => 'Target Audience', 'required' => false, 'placeholder' => 'Young professionals, parents, students'],
                    'benefits' => ['type' => 'textarea', 'label' => 'Main Benefits', 'required' => false, 'placeholder' => 'Saves time, improves efficiency, cost-effective'],
                    'tone' => ['type' => 'select', 'label' => 'Writing Tone', 'required' => true, 'options' => ['Professional', 'Casual', 'Luxury', 'Friendly', 'Technical']]
                ]
            ],
            'blog-post-generator' => [
                'name' => 'Blog Post Generator',
                'description' => 'Creates engaging blog posts on any topic',
                'category' => 'Writing',
                'fields' => [
                    'topic' => ['type' => 'text', 'label' => 'Blog Topic', 'required' => true],
                    'tone' => ['type' => 'select', 'label' => 'Writing Tone', 'required' => true, 'options' => ['Professional', 'Casual', 'Academic', 'Conversational', 'Technical']],
                    'length' => ['type' => 'select', 'label' => 'Post Length', 'required' => true, 'options' => ['Short (300-500 words)', 'Medium (800-1200 words)', 'Long (1500-2000 words)']],
                    'target_audience' => ['type' => 'text', 'label' => 'Target Audience', 'required' => false, 'placeholder' => 'Beginners, professionals, students'],
                    'include_headings' => ['type' => 'checkbox', 'label' => 'Include Subheadings', 'required' => false]
                ]
            ],
            'email-writer' => [
                'name' => 'Email Writer',
                'description' => 'Creates professional emails for any purpose',
                'category' => 'Email',
                'fields' => [
                    'purpose' => ['type' => 'text', 'label' => 'Email Purpose', 'required' => true, 'placeholder' => 'Meeting request, follow-up, introduction'],
                    'recipient' => ['type' => 'text', 'label' => 'Recipient', 'required' => false, 'placeholder' => 'Client, colleague, manager'],
                    'tone' => ['type' => 'select', 'label' => 'Tone', 'required' => true, 'options' => ['Professional', 'Friendly', 'Formal', 'Casual', 'Urgent']],
                    'context' => ['type' => 'textarea', 'label' => 'Context/Details', 'required' => false, 'placeholder' => 'Additional context for the email'],
                    'include_subject' => ['type' => 'checkbox', 'label' => 'Include Subject Line', 'required' => false]
                ]
            ],
            'social-media-captions' => [
                'name' => 'Social Media Captions',
                'description' => 'Creates engaging social media content',
                'category' => 'Social Media',
                'fields' => [
                    'content' => ['type' => 'text', 'label' => 'Content Topic', 'required' => true, 'placeholder' => 'Product launch, company update, industry insight'],
                    'platform' => ['type' => 'select', 'label' => 'Platform', 'required' => true, 'options' => ['Instagram', 'Facebook', 'Twitter', 'LinkedIn', 'TikTok', 'General']],
                    'tone' => ['type' => 'select', 'label' => 'Tone', 'required' => true, 'options' => ['Professional', 'Casual', 'Humorous', 'Inspirational', 'Educational']],
                    'include_hashtags' => ['type' => 'checkbox', 'label' => 'Include Hashtags', 'required' => false],
                    'call_to_action' => ['type' => 'text', 'label' => 'Call to Action', 'required' => false, 'placeholder' => 'Learn more, shop now, follow us']
                ]
            ],
            'product-descriptions' => [
                'name' => 'Product Description Generator',
                'description' => 'Creates compelling product descriptions',
                'category' => 'Writing',
                'fields' => [
                    'product_name' => ['type' => 'text', 'label' => 'Product Name', 'required' => true],
                    'features' => ['type' => 'textarea', 'label' => 'Key Features', 'required' => false, 'placeholder' => 'Durable, lightweight, waterproof'],
                    'target_audience' => ['type' => 'text', 'label' => 'Target Audience', 'required' => false, 'placeholder' => 'Young professionals, parents, students'],
                    'benefits' => ['type' => 'textarea', 'label' => 'Main Benefits', 'required' => false, 'placeholder' => 'Saves time, improves efficiency, cost-effective'],
                    'tone' => ['type' => 'select', 'label' => 'Writing Tone', 'required' => true, 'options' => ['Professional', 'Casual', 'Luxury', 'Friendly', 'Technical']]
                ]
            ],
            'seo-meta-tags' => [
                'name' => 'SEO Meta Tags Generator',
                'description' => 'Generates SEO-optimized meta titles and descriptions',
                'category' => 'SEO',
                'fields' => [
                    'page_content' => ['type' => 'textarea', 'label' => 'Page Content', 'required' => true, 'placeholder' => 'Brief description of your page content'],
                    'keywords' => ['type' => 'text', 'label' => 'Target Keywords', 'required' => false, 'placeholder' => 'main keyword, secondary keyword'],
                    'business_type' => ['type' => 'select', 'label' => 'Business Type', 'required' => false, 'options' => ['E-commerce', 'Service Business', 'Blog', 'Corporate', 'Other']],
                    'page_type' => ['type' => 'select', 'label' => 'Page Type', 'required' => true, 'options' => ['Homepage', 'Product Page', 'Blog Post', 'Service Page', 'About Page']]
                ]
            ]
        ];
    }
    
    private function generate_tool_form($tool_slug, $tool_data) {
        $form_html = '';
        
        foreach ($tool_data['fields'] as $field_name => $field_config) {
            $form_html .= '<div class="awt-form-group">';
            $form_html .= '<label for="' . esc_attr($field_name) . '" class="awt-label">';
            $form_html .= esc_html($field_config['label']);
            if (!empty($field_config['required'])) {
                $form_html .= ' <span style="color: #dc2626;">*</span>';
            }
            $form_html .= '</label>';
            
            switch ($field_config['type']) {
                case 'text':
                    $form_html .= '<input type="text" id="' . esc_attr($field_name) . '" name="' . esc_attr($field_name) . '" class="awt-input"';
                    if (!empty($field_config['required'])) {
                        $form_html .= ' required';
                    }
                    $form_html .= '>';
                    break;
                    
                case 'textarea':
                    $form_html .= '<textarea id="' . esc_attr($field_name) . '" name="' . esc_attr($field_name) . '" class="awt-input awt-textarea"';
                    if (!empty($field_config['required'])) {
                        $form_html .= ' required';
                    }
                    $form_html .= '></textarea>';
                    break;
                    
                case 'select':
                    $form_html .= '<select id="' . esc_attr($field_name) . '" name="' . esc_attr($field_name) . '" class="awt-input awt-select">';
                    foreach ($field_config['options'] as $option) {
                        $form_html .= '<option value="' . esc_attr($option) . '">' . esc_html(ucfirst($option)) . '</option>';
                    }
                    $form_html .= '</select>';
                    break;
                    
                case 'checkbox':
                    $form_html .= '<label class="awt-checkbox-label">';
                    $form_html .= '<input type="checkbox" id="' . esc_attr($field_name) . '" name="' . esc_attr($field_name) . '" value="1">';
                    $form_html .= esc_html($field_config['label']);
                    $form_html .= '</label>';
                    break;
            }
            
            $form_html .= '</div>';
        }
        
        return $form_html;
    }
}
