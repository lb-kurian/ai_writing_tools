<?php
namespace AIWritingTools\Admin;

use AIWritingTools\API\APIManager;
use AIWritingTools\Database\DatabaseManager;
use AIWritingTools\Database\Repository\UsageRepository;
use AIWritingTools\Database\Repository\TemplateRepository;

/**
 * Admin Manager - Handles all admin-related functionality
 */
class AdminManager {
    
    private $api_manager;
    private $db_manager;
    private $usage_repository;
    private $template_repository;
    
    public function __construct(APIManager $api_manager) {
        $this->api_manager = $api_manager;
        $this->db_manager = new DatabaseManager();
        $this->usage_repository = new UsageRepository($this->db_manager);
        $this->template_repository = new TemplateRepository($this->db_manager);
        
        $this->init_hooks();
    }
    
    private function init_hooks() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('wp_ajax_awt_save_settings', [$this, 'handle_save_settings']);
        add_action('wp_ajax_awt_test_api', [$this, 'handle_test_api']);
        add_action('wp_ajax_awt_toggle_tool', [$this, 'handle_toggle_tool']);
        add_action('wp_ajax_awt_refresh_stats', [$this, 'handle_refresh_stats']);
        add_action('wp_ajax_awt_delete_template', [$this, 'handle_delete_template']);
    }
    
    public function add_admin_menu() {
        // Main menu page
        add_menu_page(
            __('AI Writing Tools', 'ai-writing-tools'),
            __('AI Writing Tools', 'ai-writing-tools'),
            'manage_options',
            'ai-writing-tools',
            [$this, 'render_dashboard_page'],
            'dashicons-edit-large',
            30
        );
        
        // Dashboard submenu
        add_submenu_page(
            'ai-writing-tools',
            __('Dashboard', 'ai-writing-tools'),
            __('Dashboard', 'ai-writing-tools'),
            'manage_options',
            'ai-writing-tools',
            [$this, 'render_dashboard_page']
        );
        
        // Settings submenu
        add_submenu_page(
            'ai-writing-tools',
            __('Settings', 'ai-writing-tools'),
            __('Settings', 'ai-writing-tools'),
            'manage_options',
            'ai-writing-tools-settings',
            [$this, 'render_settings_page']
        );
        
        // Tools Management submenu
        add_submenu_page(
            'ai-writing-tools',
            __('Tools Management', 'ai-writing-tools'),
            __('Tools Management', 'ai-writing-tools'),
            'manage_options',
            'ai-writing-tools-tools',
            [$this, 'render_tools_page']
        );
        
        // Analytics submenu
        add_submenu_page(
            'ai-writing-tools',
            __('Analytics', 'ai-writing-tools'),
            __('Analytics', 'ai-writing-tools'),
            'manage_options',
            'ai-writing-tools-analytics',
            [$this, 'render_analytics_page']
        );
        
        // Templates submenu
        add_submenu_page(
            'ai-writing-tools',
            __('Templates', 'ai-writing-tools'),
            __('Templates', 'ai-writing-tools'),
            'manage_options',
            'ai-writing-tools-templates',
            [$this, 'render_templates_page']
        );
    }
    
    public function register_settings() {
        register_setting('ai_writing_tools_settings', 'ai_writing_tools_api_key');
        register_setting('ai_writing_tools_settings', 'ai_writing_tools_default_model');
        register_setting('ai_writing_tools_settings', 'ai_writing_tools_max_tokens');
        register_setting('ai_writing_tools_settings', 'ai_writing_tools_temperature');
        register_setting('ai_writing_tools_settings', 'ai_writing_tools_enabled_tools');
        register_setting('ai_writing_tools_settings', 'ai_writing_tools_rate_limit');
        register_setting('ai_writing_tools_settings', 'ai_writing_tools_user_roles');
    }
    
    public function enqueue_scripts($hook) {
        if (strpos($hook, 'ai-writing-tools') === false) {
            return;
        }
        
        wp_enqueue_style(
            'ai-writing-tools-admin',
            AI_WRITING_TOOLS_PLUGIN_URL . 'assets/css/admin-styles.css',
            [],
            AI_WRITING_TOOLS_VERSION
        );
        
        wp_enqueue_script(
            'ai-writing-tools-admin',
            AI_WRITING_TOOLS_PLUGIN_URL . 'assets/js/admin-scripts.js',
            ['jquery'],
            AI_WRITING_TOOLS_VERSION,
            true
        );
        
        // Enqueue Chart.js for analytics
        if ($hook === 'ai-writing-tools_page_ai-writing-tools-analytics') {
            wp_enqueue_script(
                'chart-js',
                'https://cdn.jsdelivr.net/npm/chart.js',
                [],
                '3.9.1',
                true
            );
        }
        
        wp_localize_script('ai-writing-tools-admin', 'awtAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('ai_writing_tools_admin'),
            'chartData' => $this->get_chart_data()
        ]);
    }
    
    public function render_dashboard_page() {
        $stats = $this->get_dashboard_stats();
        $recent_usage = $this->usage_repository->get_global_usage_summary(7);
        $popular_tools = $this->usage_repository->get_popular_tools(5);
        
        include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Admin/views/dashboard.php';
    }
    
    public function render_settings_page() {
        $api_key = get_option('ai_writing_tools_api_key', '');
        $default_model = get_option('ai_writing_tools_default_model', 'google/gemini-2.5-pro-exp-03-25:free');
        $max_tokens = get_option('ai_writing_tools_max_tokens', 2000);
        $temperature = get_option('ai_writing_tools_temperature', 0.7);
        $enabled_tools = get_option('ai_writing_tools_enabled_tools', []);
        $rate_limit = get_option('ai_writing_tools_rate_limit', 100);
        $user_roles = get_option('ai_writing_tools_user_roles', ['administrator', 'editor']);
        
        $available_models = [
            'google/gemini-2.5-pro-exp-03-25:free' => 'Google Gemini 2.5 Pro (Free)',
            'deepseek/deepseek-r1-distill-llama-70b:free' => 'DeepSeek R1 Distill Llama 70B (Free)',
            'qwen/qwen2.5-vl-72b-instruct:free' => 'Qwen 2.5 VL 72B Instruct (Free)',
            'cognitivecomputations/dolphin3.0-mistral-24b:free' => 'Dolphin 3.0 Mistral 24B (Free)'
        ];
        
        include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Admin/views/settings.php';
    }
    
    public function render_tools_page() {
        $available_tools = $this->get_available_tools();
        $enabled_tools = get_option('ai_writing_tools_enabled_tools', []);
        
        include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Admin/views/tools.php';
    }
    
    public function render_analytics_page() {
        $analytics_data = $this->db_manager->get_detailed_analytics(null, 30);
        $top_tools = $this->usage_repository->get_popular_tools(10);
        $usage_trends = $this->usage_repository->get_usage_trends(30);
        
        include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Admin/views/analytics.php';
    }
    
    public function render_templates_page() {
        $public_templates = $this->template_repository->get_public_templates();
        
        include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Admin/views/templates.php';
    }
    
    public function handle_save_settings() {
        check_ajax_referer('ai_writing_tools_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized access', 'ai-writing-tools'));
        }
        
        parse_str($_POST['settings'], $settings);
        
        $updated = 0;
        $setting_keys = [
            'ai_writing_tools_api_key',
            'ai_writing_tools_default_model',
            'ai_writing_tools_max_tokens',
            'ai_writing_tools_temperature',
            'ai_writing_tools_rate_limit'
        ];
        
        foreach ($setting_keys as $key) {
            if (isset($settings[$key])) {
                update_option($key, sanitize_text_field($settings[$key]));
                $updated++;
            }
        }
        
        // Handle array settings
        if (isset($settings['ai_writing_tools_enabled_tools'])) {
            update_option('ai_writing_tools_enabled_tools', array_map('sanitize_text_field', $settings['ai_writing_tools_enabled_tools']));
            $updated++;
        }
        
        if (isset($settings['ai_writing_tools_user_roles'])) {
            update_option('ai_writing_tools_user_roles', array_map('sanitize_text_field', $settings['ai_writing_tools_user_roles']));
            $updated++;
        }
        
        wp_send_json_success([
            'message' => sprintf(__('%d settings updated successfully', 'ai-writing-tools'), $updated)
        ]);
    }
    
    public function handle_test_api() {
        check_ajax_referer('ai_writing_tools_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized access', 'ai-writing-tools'));
        }
        
        $api_key = sanitize_text_field($_POST['api_key']);
        
        if (empty($api_key)) {
            wp_send_json_error(['message' => __('API key is required', 'ai-writing-tools')]);
        }
        
        // Test API connection
        $test_result = $this->api_manager->test_connection($api_key);
        
        if ($test_result['success']) {
            wp_send_json_success(['message' => __('API connection successful!', 'ai-writing-tools')]);
        } else {
            wp_send_json_error(['message' => $test_result['message']]);
        }
    }
    
    public function handle_toggle_tool() {
        check_ajax_referer('ai_writing_tools_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized access', 'ai-writing-tools'));
        }
        
        $tool = sanitize_text_field($_POST['tool']);
        $enabled = $_POST['enabled'] === 'true';
        
        $enabled_tools = get_option('ai_writing_tools_enabled_tools', []);
        
        if ($enabled) {
            if (!in_array($tool, $enabled_tools)) {
                $enabled_tools[] = $tool;
            }
        } else {
            $enabled_tools = array_diff($enabled_tools, [$tool]);
        }
        
        update_option('ai_writing_tools_enabled_tools', $enabled_tools);
        
        wp_send_json_success([
            'message' => sprintf(__('Tool %s %s successfully', 'ai-writing-tools'), $tool, $enabled ? 'enabled' : 'disabled')
        ]);
    }
    
    public function handle_refresh_stats() {
        check_ajax_referer('ai_writing_tools_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized access', 'ai-writing-tools'));
        }
        
        $stats = $this->get_dashboard_stats();
        
        wp_send_json_success($stats);
    }
    
    public function handle_delete_template() {
        check_ajax_referer('ai_writing_tools_admin', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('Unauthorized access', 'ai-writing-tools'));
        }
        
        $template_id = intval($_POST['template_id']);
        $user_id = get_current_user_id();
        
        $result = $this->template_repository->delete_template($template_id, $user_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error(['message' => $result->get_error_message()]);
        } else {
            wp_send_json_success(['message' => __('Template deleted successfully', 'ai-writing-tools')]);
        }
    }
    
    private function get_dashboard_stats() {
        global $wpdb;
        
        $usage_table = $wpdb->prefix . 'ai_writing_tools_usage_logs';
        $templates_table = $wpdb->prefix . 'ai_writing_tools_templates';
        
        // Total usage in last 30 days
        $total_usage = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $usage_table WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
            30
        ));
        
        // Total tokens used
        $total_tokens = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(tokens_used) FROM $usage_table WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
            30
        ));
        
        // Active users
        $active_users = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) FROM $usage_table WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)",
            7
        ));
        
        // Total templates
        $total_templates = $wpdb->get_var("SELECT COUNT(*) FROM $templates_table");
        
        // Average processing time
        $avg_processing_time = $wpdb->get_var($wpdb->prepare(
            "SELECT AVG(processing_time) FROM $usage_table WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY) AND processing_time > 0",
            30
        ));
        
        return [
            'total_usage' => intval($total_usage),
            'total_tokens' => intval($total_tokens),
            'active_users' => intval($active_users),
            'total_templates' => intval($total_templates),
            'avg_processing_time' => round(floatval($avg_processing_time), 2)
        ];
    }
    
    private function get_chart_data() {
        $usage_stats = $this->usage_repository->get_popular_tools(6);
        
        $labels = [];
        $data = [];
        
        foreach ($usage_stats as $stat) {
            $labels[] = $stat->tool_name;
            $data[] = $stat->usage_count;
        }
        
        return [
            'labels' => $labels,
            'data' => $data
        ];
    }
    
    private function get_available_tools() {
        return [
            'blog-post-generator' => [
                'name' => __('Blog Post Generator', 'ai-writing-tools'),
                'description' => __('Generate engaging blog posts on any topic', 'ai-writing-tools'),
                'category' => 'content'
            ],
            'email-writer' => [
                'name' => __('Email Writer', 'ai-writing-tools'),
                'description' => __('Create professional emails for any purpose', 'ai-writing-tools'),
                'category' => 'business'
            ],
            'social-media-captions' => [
                'name' => __('Social Media Captions', 'ai-writing-tools'),
                'description' => __('Generate catchy captions for social media posts', 'ai-writing-tools'),
                'category' => 'social'
            ],
            'product-descriptions' => [
                'name' => __('Product Descriptions', 'ai-writing-tools'),
                'description' => __('Write compelling product descriptions that sell', 'ai-writing-tools'),
                'category' => 'ecommerce'
            ],
            'seo-meta-tags' => [
                'name' => __('SEO Meta Tags', 'ai-writing-tools'),
                'description' => __('Generate SEO-optimized meta titles and descriptions', 'ai-writing-tools'),
                'category' => 'seo'
            ],
            'content-rewriter' => [
                'name' => __('Content Rewriter', 'ai-writing-tools'),
                'description' => __('Rewrite existing content to make it unique', 'ai-writing-tools'),
                'category' => 'content'
            ],
            'headline-generator' => [
                'name' => __('Headline Generator', 'ai-writing-tools'),
                'description' => __('Create attention-grabbing headlines', 'ai-writing-tools'),
                'category' => 'content'
            ],
            'grammar-checker' => [
                'name' => __('Grammar Checker', 'ai-writing-tools'),
                'description' => __('Check and improve grammar and style', 'ai-writing-tools'),
                'category' => 'editing'
            ]
        ];
    }
}
