<?php
/*
AI Writing Tools Shortcode
Add this to your plugin to create a shortcode for displaying the tools interface
*/

// Add shortcode for AI Writing Tools
add_shortcode('ai_writing_tools', 'awt_tools_shortcode');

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
    
    // Create frontend manager instance
    $frontend_manager = new AIWritingTools\Frontend\FrontendManager();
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

// Add shortcode for individual tool
add_shortcode('ai_writing_tool', 'awt_single_tool_shortcode');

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
    
    // Create frontend manager instance
    $frontend_manager = new AIWritingTools\Frontend\FrontendManager();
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
