<?php
namespace AIWritingTools\Frontend;

use AIWritingTools\API\APIManager;

/**
 * Frontend Manager - Handles frontend functionality
 */
class FrontendManager {
    
    private $api_manager;
    
    public function __construct(APIManager $api_manager) {
        $this->api_manager = $api_manager;
        $this->init_hooks();
    }
    
    private function init_hooks() {
        add_shortcode('ai_writing_tools', [$this, 'render_tools_interface']);
        add_action('wp_ajax_awt_load_tool', [$this, 'handle_load_tool']);
        add_action('wp_ajax_awt_process_tool', [$this->api_manager, 'handle_ajax_request']);
        add_action('wp_ajax_awt_save_template', [$this->api_manager, 'handle_ajax_request']);
        add_action('wp_ajax_nopriv_awt_load_tool', [$this, 'handle_load_tool']);
        add_action('wp_ajax_nopriv_awt_process_tool', [$this->api_manager, 'handle_ajax_request']);
    }
    
    public function enqueue_scripts() {
        if (!$this->should_load_scripts()) {
            return;
        }
        
        wp_enqueue_style(
            'ai-writing-tools-frontend',
            AI_WRITING_TOOLS_PLUGIN_URL . 'assets/css/frontend-styles.css',
            [],
            AI_WRITING_TOOLS_VERSION
        );
        
        wp_enqueue_script(
            'ai-writing-tools-frontend',
            AI_WRITING_TOOLS_PLUGIN_URL . 'assets/js/frontend-scripts.js',
            ['jquery'],
            AI_WRITING_TOOLS_VERSION,
            true
        );
        
        wp_localize_script('ai-writing-tools-frontend', 'awtFrontend', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ai_writing_tools_nonce'),
            'restUrl' => rest_url('ai-writing-tools/v1/'),
            'restNonce' => wp_create_nonce('wp_rest')
        ]);
    }
    
    public function render_tools_interface($atts = []) {
        $atts = shortcode_atts([
            'category' => '',
            'tools' => '',
            'layout' => 'grid'
        ], $atts);
        
        if (!$this->check_user_permissions()) {
            return '<p>' . __('You do not have permission to access AI writing tools.', 'ai-writing-tools') . '</p>';
        }
        
        $enabled_tools = get_option('ai_writing_tools_enabled_tools', []);
        $all_tools = $this->get_available_tools();
        
        // Filter tools based on shortcode attributes
        $filtered_tools = $this->filter_tools($all_tools, $enabled_tools, $atts);
        
        ob_start();
        include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Frontend/views/tools-interface.php';
        return ob_get_clean();
    }
    
    private function should_load_scripts() {
        global $post;
        
        // Load on pages with shortcode
        if ($post && has_shortcode($post->post_content, 'ai_writing_tools')) {
            return true;
        }
        
        // Load on specific pages/posts (can be configured)
        $load_pages = get_option('ai_writing_tools_load_pages', []);
        if (!empty($load_pages) && is_page($load_pages)) {
            return true;
        }
        
        return false;
    }
    
    private function check_user_permissions() {
        if (!is_user_logged_in()) {
            return false;
        }
        
        $user = wp_get_current_user();
        $allowed_roles = get_option('ai_writing_tools_user_roles', ['administrator', 'editor']);
        
        return !empty(array_intersect($user->roles, $allowed_roles));
    }
    
    public function get_available_tools() {
        return [
            'strategic-plan-generator' => [
                'name' => 'Strategic Plan Generator',
                'description' => 'Creates comprehensive strategic plans for businesses and projects',
                'icon' => '💡',
                'category' => 'business',
                'popular' => true
            ],
            'research-paper-title-generator' => [
                'name' => 'Research Paper Title Generator',
                'description' => 'Creates well-written titles for academic and research papers',
                'icon' => '🔬',
                'category' => 'academic'
            ],
            'flux-prompt-generator' => [
                'name' => 'Flux Prompt Generator',
                'description' => 'Creates optimized prompts for Flux AI image generation',
                'icon' => '🎨',
                'category' => 'art'
            ],
            'resignation-letter-generator' => [
                'name' => 'Resignation Letter Generator',
                'description' => 'Crafts professional resignation letters in seconds',
                'icon' => '👋',
                'category' => 'job'
            ],
            'financial-statement-generator' => [
                'name' => 'Financial Statement Generator',
                'description' => 'Creates professional financial statements in an instant',
                'icon' => '🏦',
                'category' => 'business'
            ],
            'mission-statement-generator' => [
                'name' => 'Mission Statement Generator',
                'description' => 'Writes powerful business mission statements',
                'icon' => '🚀',
                'category' => 'business'
            ],
            'ai-research-paper-summarizer' => [
                'name' => 'AI Research Paper Summarizer',
                'description' => 'Provides summarizes for your papers in different formats',
                'icon' => '🔬',
                'category' => 'academic'
            ],
            'c-code-generator' => [
                'name' => 'C/C#/C++ Code Generator',
                'description' => 'Writes and explains code for C languages',
                'icon' => '👨🏼‍💻',
                'category' => 'coding'
            ],
            'css-ai-generator' => [
                'name' => 'CSS AI Generator',
                'description' => 'Helps you write CSS code, like a pro',
                'icon' => '👨🏼‍💻',
                'category' => 'coding'
            ],
            'ai-notes-generator' => [
                'name' => 'AI Notes Generator',
                'description' => 'Writes detailed notes and to-do lists by your input',
                'icon' => '📝',
                'category' => 'productivity'
            ],
            'ai-product-description-generator' => [
                'name' => 'AI Product Description Generator',
                'description' => 'Writes engaging descriptions for products you want to sell',
                'icon' => '🛍',
                'category' => 'marketing'
            ],
            'youtube-description-generator' => [
                'name' => 'YouTube Description Generator',
                'description' => 'Writes detailed descriptions for YT videos and channels',
                'icon' => '📹',
                'category' => 'social'
            ],
            'youtube-hashtag-generator' => [
                'name' => 'YouTube Hashtag Generator',
                'description' => 'Creates viral trendy tags for YT shorts and videos',
                'icon' => '📹',
                'category' => 'social'
            ],
            'chatgpt-prompt-generator' => [
                'name' => 'ChatGPT Prompt Generator',
                'description' => 'Writes detailed prompts for OpenAI models',
                'icon' => '✍🏼',
                'category' => 'prompts'
            ],
            'seo-title-generator' => [
                'name' => 'SEO Title Generator',
                'description' => 'Writes SEO-boosting titles in seconds',
                'icon' => '🌐',
                'category' => 'seo'
            ],
            'ai-text-generator' => [
                'name' => 'AI Text Generator',
                'description' => 'Easily creates unique text content',
                'icon' => '📝',
                'category' => 'writing'
            ],
            'ai-pdf-summarizer' => [
                'name' => 'AI PDF Summarizer',
                'description' => 'Accurately summarizes PDF documents',
                'icon' => '📁',
                'category' => 'productivity'
            ],
            'dalle-prompt-generator' => [
                'name' => 'Dalle Prompt Generator',
                'description' => 'Creates detailed prompts for Dalle',
                'icon' => '👨🏻‍🎨',
                'category' => 'art'
            ],
            'email-writer' => [
                'name' => 'Email Writer',
                'description' => 'Writes professional emails for any purpose',
                'icon' => '📧',
                'category' => 'email'
            ],
            'social-media-captions' => [
                'name' => 'Social Media Captions',
                'description' => 'Creates engaging captions for social media posts',
                'icon' => '📱',
                'category' => 'social'
            ],
            'product-descriptions' => [
                'name' => 'Product Descriptions',
                'description' => 'Writes compelling product descriptions for e-commerce',
                'icon' => '🛍',
                'category' => 'marketing'
            ],
            'seo-meta-tags' => [
                'name' => 'SEO Meta Tags',
                'description' => 'Generates optimized meta tags for better SEO',
                'icon' => '🌐',
                'category' => 'seo'
            ],
            'blog-post-generator' => [
                'name' => 'Blog Post Generator',
                'description' => 'Creates engaging blog posts on any topic',
                'icon' => '📝',
                'category' => 'writing'
            ]
        ];
    }
    
    private function filter_tools($all_tools, $enabled_tools, $atts) {
        $filtered = [];
        
        foreach ($all_tools as $tool_slug => $tool_data) {
            // Check if tool is enabled
            if (!in_array($tool_slug, $enabled_tools)) {
                continue;
            }
            
            // Filter by category if specified
            if (!empty($atts['category']) && $tool_data['category'] !== $atts['category']) {
                continue;
            }
            
            // Filter by specific tools if specified
            if (!empty($atts['tools'])) {
                $specific_tools = array_map('trim', explode(',', $atts['tools']));
                if (!in_array($tool_slug, $specific_tools)) {
                    continue;
                }
            }
            
            $filtered[$tool_slug] = $tool_data;
        }
        
        return $filtered;
    }
    
    public function handle_load_tool() {
        check_ajax_referer('ai_writing_tools_nonce', 'nonce');
        
        $tool_slug = sanitize_text_field($_POST['tool'] ?? '');
        
        if (empty($tool_slug)) {
            wp_send_json_error(['message' => 'Tool not specified']);
        }
        
        $all_tools = $this->get_available_tools();
        
        if (!isset($all_tools[$tool_slug])) {
            wp_send_json_error(['message' => 'Tool not found']);
        }
        
        $tool_data = $all_tools[$tool_slug];
        $tool_data['form_html'] = $this->generate_tool_form($tool_slug, $tool_data);
        
        wp_send_json_success($tool_data);
    }
    
    private function generate_tool_form($tool_slug, $tool_data) {
        $forms = [
            'strategic-plan-generator' => '
                <div class="awt-form-group">
                    <label for="company_name">Company/Project Name</label>
                    <input type="text" id="company_name" name="company_name" placeholder="Acme Robotics" required>
                </div>
                <div class="awt-form-group">
                    <label for="industry">Industry/Market</label>
                    <input type="text" id="industry" name="industry" placeholder="Automation & AI" required>
                </div>
                <div class="awt-form-group">
                    <label for="vision">Vision (5-year destination)</label>
                    <textarea id="vision" name="vision" rows="3" placeholder="Where do you want the organization to be in 5 years?" required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="mission">Mission (current purpose)</label>
                    <textarea id="mission" name="mission" rows="3" placeholder="What is your core purpose right now?" required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="strategic_goals">Strategic Goals (comma-separated)</label>
                    <textarea id="strategic_goals" name="strategic_goals" rows="3" placeholder="Increase market share, Enhance product reliability" required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="strengths">SWOT: Strengths (comma-separated)</label>
                    <textarea id="strengths" name="strengths" rows="2" placeholder="In-house R&D, Strong brand"></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="weaknesses">SWOT: Weaknesses (comma-separated)</label>
                    <textarea id="weaknesses" name="weaknesses" rows="2" placeholder="High costs, Limited distribution"></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="opportunities">SWOT: Opportunities (comma-separated)</label>
                    <textarea id="opportunities" name="opportunities" rows="2" placeholder="Emerging markets, New tech"></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="threats">SWOT: Threats (comma-separated)</label>
                    <textarea id="threats" name="threats" rows="2" placeholder="Regulation changes, New competitors"></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="plan_type">Plan Type</label>
                    <select id="plan_type" name="plan_type">
                        <option value="detailed">Detailed</option>
                        <option value="concise">Concise</option>
                        <option value="one-page">One-Page</option>
                        <option value="creative">Creative</option>
                    </select>
                </div>',
            'mission-statement-generator' => '
                <div class="awt-form-group">
                    <label for="company_name">Company Name</label>
                    <input type="text" id="company_name" name="company_name" placeholder="Your Company" required>
                </div>
                <div class="awt-form-group">
                    <label for="industry">Industry</label>
                    <input type="text" id="industry" name="industry" placeholder="Technology, Finance, Healthcare" required>
                </div>
                <div class="awt-form-group">
                    <label for="vision">Vision</label>
                    <textarea id="vision" name="vision" rows="3" placeholder="What is your company\'s long-term vision?" required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="mission">Mission</label>
                    <textarea id="mission" name="mission" rows="3" placeholder="What is your company\'s current mission?" required></textarea>
                </div>',
            'financial-statement-generator' => '
                <div class="awt-form-group">
                    <label for="company_name">Company Name</label>
                    <input type="text" id="company_name" name="company_name" placeholder="Your Company" required>
                </div>
                <div class="awt-form-group">
                    <label for="financial_period">Financial Period</label>
                    <select id="financial_period" name="financial_period">
                        <option value="quarterly">Quarterly</option>
                        <option value="annual">Annual</option>
                        <option value="custom">Custom</option>
                    </select>
                </div>
                <div class="awt-form-group">
                    <label for="custom_period">Custom Period (YYYY-MM-DD)</label>
                    <input type="text" id="custom_period" name="custom_period" placeholder="YYYY-MM-DD">
                </div>',
            'research-paper-title-generator' => '
                <div class="awt-form-group">
                    <label for="topic">Research Topic</label>
                    <input type="text" id="topic" name="topic" placeholder="Enter your research topic..." required>
                </div>
                <div class="awt-form-group">
                    <label for="academic_level">Academic Level</label>
                    <select id="academic_level" name="academic_level">
                        <option value="undergraduate">Undergraduate</option>
                        <option value="graduate">Graduate</option>
                        <option value="phd">PhD</option>
                    </select>
                </div>
                <div class="awt-form-group">
                    <label for="keywords">Keywords (comma-separated)</label>
                    <input type="text" id="keywords" name="keywords" placeholder="e.g., AI, Machine Learning, Deep Learning">
                </div>',
            'resignation-letter-generator' => '
                <div class="awt-form-group">
                    <label for="employee_name">Your Name</label>
                    <input type="text" id="employee_name" name="employee_name" placeholder="John Doe" required>
                </div>
                <div class="awt-form-group">
                    <label for="position">Your Position</label>
                    <input type="text" id="position" name="position" placeholder="Software Engineer" required>
                </div>
                <div class="awt-form-group">
                    <label for="notice_period">Notice Period (days)</label>
                    <input type="number" id="notice_period" name="notice_period" min="0" value="30" required>
                </div>
                <div class="awt-form-group">
                    <label for="reason">Reason for Resignation</label>
                    <textarea id="reason" name="reason" rows="3" placeholder="I am resigning due to personal reasons." required></textarea>
                </div>',
            'youtube-description-generator' => '
                <div class="awt-form-group">
                    <label for="video_title">Video Title</label>
                    <input type="text" id="video_title" name="video_title" placeholder="Enter your video title..." required>
                </div>
                <div class="awt-form-group">
                    <label for="video_length">Video Length</label>
                    <select id="video_length" name="video_length">
                        <option value="short">Short (1-2 minutes)</option>
                        <option value="medium">Medium (2-5 minutes)</option>
                        <option value="long">Long (5+ minutes)</option>
                    </select>
                </div>
                <div class="awt-form-group">
                    <label for="keywords">Keywords (comma-separated)</label>
                    <input type="text" id="keywords" name="keywords" placeholder="e.g., AI, Machine Learning, Deep Learning">
                </div>',
            'chatgpt-prompt-generator' => '
                <div class="awt-form-group">
                    <label for="model_name">Model Name</label>
                    <input type="text" id="model_name" name="model_name" placeholder="e.g., GPT-4, Claude 3.5 Turbo" required>
                </div>
                <div class="awt-form-group">
                    <label for="prompt_type">Prompt Type</label>
                    <select id="prompt_type" name="prompt_type">
                        <option value="general">General</option>
                        <option value="code">Code</option>
                        <option value="research">Research</option>
                        <option value="creative">Creative</option>
                    </select>
                </div>
                <div class="awt-form-group">
                    <label for="prompt_details">Prompt Details</label>
                    <textarea id="prompt_details" name="prompt_details" rows="4" placeholder="Describe your prompt in detail..." required></textarea>
                </div>',
            'seo-title-generator' => '
                <div class="awt-form-group">
                    <label for="page_topic">Page Topic/Keyword</label>
                    <input type="text" id="page_topic" name="page_topic" placeholder="Main keyword or topic..." required>
                </div>
                <div class="awt-form-group">
                    <label for="page_content">Page Content Summary</label>
                    <textarea id="page_content" name="page_content" rows="4" placeholder="Briefly describe what the page is about..." required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="business_type">Business Type</label>
                    <input type="text" id="business_type" name="business_type" placeholder="e.g., Restaurant, Tech Company, Blog...">
                </div>',
            'ai-notes-generator' => '
                <div class="awt-form-group">
                    <label for="notes_input">Your Notes/To-Do List</label>
                    <textarea id="notes_input" name="notes_input" rows="6" placeholder="Enter your notes or to-do list here..." required></textarea>
                </div>',
            'ai-product-description-generator' => '
                <div class="awt-form-group">
                    <label for="product_name">Product Name</label>
                    <input type="text" id="product_name" name="product_name" placeholder="Enter product name..." required>
                </div>
                <div class="awt-form-group">
                    <label for="product_features">Key Features</label>
                    <textarea id="product_features" name="product_features" rows="3" placeholder="List the main features and benefits..." required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="target_audience">Target Audience</label>
                    <input type="text" id="target_audience" name="target_audience" placeholder="Who is this product for?">
                </div>',
            'blog-post-generator' => '
                <div class="awt-form-group">
                    <label for="topic">Blog Topic</label>
                    <input type="text" id="topic" name="topic" placeholder="Enter your blog topic..." required>
                </div>
                <div class="awt-form-group">
                    <label for="tone">Writing Tone</label>
                    <select id="tone" name="tone">
                        <option value="professional">Professional</option>
                        <option value="casual">Casual</option>
                        <option value="friendly">Friendly</option>
                        <option value="authoritative">Authoritative</option>
                    </select>
                </div>
                <div class="awt-form-group">
                    <label for="length">Content Length</label>
                    <select id="length" name="length">
                        <option value="short">Short (300-500 words)</option>
                        <option value="medium">Medium (500-800 words)</option>
                        <option value="long">Long (800+ words)</option>
                    </select>
                </div>',
            
            'email-writer' => '
                <div class="awt-form-group">
                    <label for="email_type">Email Type</label>
                    <select id="email_type" name="email_type" required>
                        <option value="business">Business Email</option>
                        <option value="marketing">Marketing Email</option>
                        <option value="follow-up">Follow-up Email</option>
                        <option value="apology">Apology Email</option>
                        <option value="thank-you">Thank You Email</option>
                    </select>
                </div>
                <div class="awt-form-group">
                    <label for="recipient">Recipient</label>
                    <input type="text" id="recipient" name="recipient" placeholder="Who are you writing to?" required>
                </div>
                <div class="awt-form-group">
                    <label for="purpose">Email Purpose</label>
                    <textarea id="purpose" name="purpose" rows="3" placeholder="What is the main purpose of this email?" required></textarea>
                </div>',
            
            'social-media-captions' => '
                <div class="awt-form-group">
                    <label for="platform">Social Media Platform</label>
                    <select id="platform" name="platform" required>
                        <option value="instagram">Instagram</option>
                        <option value="facebook">Facebook</option>
                        <option value="twitter">Twitter/X</option>
                        <option value="linkedin">LinkedIn</option>
                        <option value="tiktok">TikTok</option>
                    </select>
                </div>
                <div class="awt-form-group">
                    <label for="content_topic">Content Topic</label>
                    <input type="text" id="content_topic" name="content_topic" placeholder="What is your post about?" required>
                </div>
                <div class="awt-form-group">
                    <label for="hashtags">Include Hashtags</label>
                    <input type="checkbox" id="hashtags" name="hashtags" value="1" checked>
                    <small>Generate relevant hashtags for better reach</small>
                </div>',
            
            'product-descriptions' => '
                <div class="awt-form-group">
                    <label for="product_name">Product Name</label>
                    <input type="text" id="product_name" name="product_name" placeholder="Enter product name..." required>
                </div>
                <div class="awt-form-group">
                    <label for="product_features">Key Features</label>
                    <textarea id="product_features" name="product_features" rows="3" placeholder="List the main features and benefits..." required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="target_audience">Target Audience</label>
                    <input type="text" id="target_audience" name="target_audience" placeholder="Who is this product for?">
                </div>',
            
            'seo-meta-tags' => '
                <div class="awt-form-group">
                    <label for="page_topic">Page Topic/Keyword</label>
                    <input type="text" id="page_topic" name="page_topic" placeholder="Main keyword or topic..." required>
                </div>
                <div class="awt-form-group">
                    <label for="page_content">Page Content Summary</label>
                    <textarea id="page_content" name="page_content" rows="4" placeholder="Briefly describe what the page is about..." required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="business_type">Business Type</label>
                    <input type="text" id="business_type" name="business_type" placeholder="e.g., Restaurant, Tech Company, Blog...">
                </div>',
            
            'content-rewriter' => '
                <div class="awt-form-group">
                    <label for="original_content">Original Content</label>
                    <textarea id="original_content" name="original_content" rows="6" placeholder="Paste the content you want to rewrite..." required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="rewrite_style">Rewriting Style</label>
                    <select id="rewrite_style" name="rewrite_style">
                        <option value="improve">Improve & Enhance</option>
                        <option value="simplify">Simplify Language</option>
                        <option value="formal">Make More Formal</option>
                        <option value="casual">Make More Casual</option>
                        <option value="creative">Add Creativity</option>
                    </select>
                </div>',
            
            'headline-generator' => '
                <div class="awt-form-group">
                    <label for="content_type">Content Type</label>
                    <select id="content_type" name="content_type" required>
                        <option value="blog">Blog Post</option>
                        <option value="article">News Article</option>
                        <option value="ad">Advertisement</option>
                        <option value="email">Email Subject</option>
                        <option value="social">Social Media</option>
                    </select>
                </div>
                <div class="awt-form-group">
                    <label for="topic">Topic/Subject</label>
                    <input type="text" id="topic" name="topic" placeholder="What is your content about?" required>
                </div>
                <div class="awt-form-group">
                    <label for="emotion">Desired Emotion</label>
                    <select id="emotion" name="emotion">
                        <option value="curiosity">Curiosity</option>
                        <option value="urgency">Urgency</option>
                        <option value="excitement">Excitement</option>
                        <option value="trust">Trust</option>
                        <option value="surprise">Surprise</option>
                    </select>
                </div>',
            
            'grammar-checker' => '
                <div class="awt-form-group">
                    <label for="text_to_check">Text to Check</label>
                    <textarea id="text_to_check" name="text_to_check" rows="8" placeholder="Paste your text here for grammar and style checking..." required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="check_type">Check Type</label>
                    <select id="check_type" name="check_type">
                        <option value="grammar">Grammar Only</option>
                        <option value="style">Style & Clarity</option>
                        <option value="both">Grammar & Style</option>
                    </select>
                </div>',
            
            'press-release' => '
                <div class="awt-form-group">
                    <label for="release_title">Release Title</label>
                    <input type="text" id="release_title" name="release_title" placeholder="Enter the title of your press release..." required>
                </div>
                <div class="awt-form-group">
                    <label for="release_details">Release Details</label>
                    <textarea id="release_details" name="release_details" rows="6" placeholder="Provide the details of your press release..." required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="contact_info">Contact Information</label>
                    <textarea id="contact_info" name="contact_info" rows="3" placeholder="Include contact details for media inquiries..." required></textarea>
                </div>',
            
            'landing-page-copy' => '
                <div class="awt-form-group">
                    <label for="page_title">Page Title</label>
                    <input type="text" id="page_title" name="page_title" placeholder="Enter the title of your landing page..." required>
                </div>
                <div class="awt-form-group">
                    <label for="page_summary">Page Summary</label>
                    <textarea id="page_summary" name="page_summary" rows="4" placeholder="Provide a brief summary of what your landing page is about..." required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="call_to_action">Call to Action</label>
                    <input type="text" id="call_to_action" name="call_to_action" placeholder="What action should visitors take?">
                </div>',
            
            'video-scripts' => '
                <div class="awt-form-group">
                    <label for="video_type">Video Type</label>
                    <select id="video_type" name="video_type" required>
                        <option value="youtube">YouTube Video</option>
                        <option value="tiktok">TikTok Video</option>
                        <option value="promotional">Promotional Video</option>
                    </select>
                </div>
                <div class="awt-form-group">
                    <label for="video_topic">Video Topic</label>
                    <input type="text" id="video_topic" name="video_topic" placeholder="What is your video about?" required>
                </div>
                <div class="awt-form-group">
                    <label for="video_length">Video Length</label>
                    <select id="video_length" name="video_length">
                        <option value="short">Short (1-2 minutes)</option>
                        <option value="medium">Medium (2-5 minutes)</option>
                        <option value="long">Long (5+ minutes)</option>
                    </select>
                </div>',
            
            'job-descriptions' => '
                <div class="awt-form-group">
                    <label for="job_title">Job Title</label>
                    <input type="text" id="job_title" name="job_title" placeholder="Enter the job title..." required>
                </div>
                <div class="awt-form-group">
                    <label for="job_responsibilities">Job Responsibilities</label>
                    <textarea id="job_responsibilities" name="job_responsibilities" rows="6" placeholder="List the main responsibilities of the job..." required></textarea>
                </div>
                <div class="awt-form-group">
                    <label for="required_skills">Required Skills</label>
                    <textarea id="required_skills" name="required_skills" rows="3" placeholder="List the required skills for the job..." required></textarea>
                </div>'
        ];
        
        return $forms[$tool_slug] ?? '<p>Form configuration not found for this tool.</p>';
    }
    
    public function get_categories($tools = []) {
        $categories = [
            'business' => 'Business',
            'coding' => 'Coding',
            'academic' => 'Academic',
            'seo' => 'SEO',
            'email' => 'Email',
            'job' => 'Job/Resume',
            'writing' => 'Writing',
            'art' => 'Art & Images',
            'social' => 'Social Media',
            'prompts' => 'Prompts',
            'fun' => 'Fun',
            'marketing' => 'Marketing',
            'productivity' => 'Productivity'
        ];
        
        return $categories;
    }
}
