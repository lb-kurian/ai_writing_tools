<?php
/**
 * Plugin Name: AI Writing Tools
 * Plugin URI: https://yoursite.com/ai-writing-tools
 * Description: A comprehensive AI-powered writing tools plugin with OpenRouter integration
 * Version: 1.0.0
 * Author: Your Name
 * License: GPL v2 or later
 * Text Domain: ai-writing-tools
 * Domain Path: /languages
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AI_WRITING_TOOLS_VERSION', '1.0.0');
define('AI_WRITING_TOOLS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AI_WRITING_TOOLS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('AI_WRITING_TOOLS_PLUGIN_FILE', __FILE__);

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'AIWritingTools\\';
    $base_dir = AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/';
    
    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }
    
    $relative_class = substr($class, $len);
    $file = $base_dir . str_replace('\\', '/', $relative_class) . '.php';
    
    if (file_exists($file)) {
        require $file;
    }
});

// Initialize the plugin
function ai_writing_tools_init() {
    $plugin = new AIWritingTools\Core\Plugin();
    $plugin->init();
}

// Hook into WordPress
add_action('plugins_loaded', 'ai_writing_tools_init');

// Add shortcodes
add_action('init', 'ai_writing_tools_add_shortcodes');

function ai_writing_tools_add_shortcodes() {
    // Add shortcode for AI Writing Tools
    add_shortcode('ai_writing_tools', 'awt_tools_shortcode');
    
    // Add shortcode for individual tool
    add_shortcode('ai_writing_tool', 'awt_single_tool_shortcode');
}

function awt_tools_shortcode($atts) {
    // Prevent direct access
    if (!defined('ABSPATH')) {
        return '';
    }
    
    // Check if plugin is active
    if (!class_exists('AIWritingTools\Frontend\FrontendManager')) {
        return '<div class="awt-error">AI Writing Tools plugin is not active.</div>';
    }
    
    // Enqueue scripts and styles
    wp_enqueue_style('awt-frontend-styles', AI_WRITING_TOOLS_PLUGIN_URL . 'assets/css/frontend-styles.css', [], AI_WRITING_TOOLS_VERSION);
    wp_enqueue_script('awt-frontend-scripts', AI_WRITING_TOOLS_PLUGIN_URL . 'assets/js/frontend-scripts.js', ['jquery'], AI_WRITING_TOOLS_VERSION, true);
    
    // Create API manager and frontend manager instances
    $api_manager = new AIWritingTools\API\APIManager();
    $frontend_manager = new AIWritingTools\Frontend\FrontendManager($api_manager);
    $frontend_manager->enqueue_scripts();
    
    // Get available tools
    $reflection = new ReflectionClass($frontend_manager);
    $method = $reflection->getMethod('get_available_tools');
    $method->setAccessible(true);
    $filtered_tools = $method->invoke($frontend_manager);
    
    // Get categories
    $method = $reflection->getMethod('get_categories');
    $method->setAccessible(true);
    $categories = $method->invoke($frontend_manager, $filtered_tools);
    
    // Get routing manager
    $routing_manager = new AIWritingTools\Frontend\RoutingManager($frontend_manager);
    
    // Start output buffering
    ob_start();
    
    // Include the tools interface
    include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Frontend/views/tools-interface.php';
    
    // Return the buffered content
    return ob_get_clean();
}

function awt_single_tool_shortcode($atts) {
    // Prevent direct access
    if (!defined('ABSPATH')) {
        return '';
    }
    
    // Parse attributes
    $atts = shortcode_atts([
        'tool' => '',
        'slug' => ''
    ], $atts);
    
    $tool_slug = !empty($atts['tool']) ? $atts['tool'] : $atts['slug'];
    
    if (empty($tool_slug)) {
        return '<div class="awt-error">Tool slug is required. Use: [ai_writing_tool tool="strategic-plan-generator"]</div>';
    }
    
    // Check if plugin is active
    if (!class_exists('AIWritingTools\Frontend\FrontendManager')) {
        return '<div class="awt-error">AI Writing Tools plugin is not active.</div>';
    }
    
    // Enqueue scripts and styles
    wp_enqueue_style('awt-frontend-styles', AI_WRITING_TOOLS_PLUGIN_URL . 'assets/css/frontend-styles.css', [], AI_WRITING_TOOLS_VERSION);
    wp_enqueue_script('awt-frontend-scripts', AI_WRITING_TOOLS_PLUGIN_URL . 'assets/js/frontend-scripts.js', ['jquery'], AI_WRITING_TOOLS_VERSION, true);
    
    // Create API manager and frontend manager instances
    $api_manager = new AIWritingTools\API\APIManager();
    $frontend_manager = new AIWritingTools\Frontend\FrontendManager($api_manager);
    $frontend_manager->enqueue_scripts();
    
    // Get available tools
    $reflection = new ReflectionClass($frontend_manager);
    $method = $reflection->getMethod('get_available_tools');
    $method->setAccessible(true);
    $available_tools = $method->invoke($frontend_manager);
    
    if (!isset($available_tools[$tool_slug])) {
        return '<div class="awt-error">Tool not found: ' . esc_html($tool_slug) . '</div>';
    }
    
    $tool_info = $available_tools[$tool_slug];
    $routing_manager = new AIWritingTools\Frontend\RoutingManager($frontend_manager);
    
    // Start output buffering
    ob_start();
    
    // Include the single tool interface
    include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Frontend/views/single-tool.php';
    
    // Return the buffered content
    return ob_get_clean();
}

// Activation hook
register_activation_hook(__FILE__, function() {
    AIWritingTools\Core\Activator::activate();
});

// Deactivation hook
register_deactivation_hook(__FILE__, function() {
    AIWritingTools\Core\Deactivator::deactivate();
});
