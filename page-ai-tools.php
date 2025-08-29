<?php
/*
Template Name: AI Writing Tools
*/

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Include the plugin's frontend manager
if (class_exists('AIWritingTools\Frontend\FrontendManager')) {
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
} else {
    // Fallback if plugin is not loaded
    $filtered_tools = [];
    $categories = [];
    $routing_manager = null;
}

get_header();
?>

<div class="ai-writing-tools-frontend">
    <?php if (empty($filtered_tools)): ?>
        <!-- Plugin not activated message -->
        <div class="awt-hero-section">
            <div class="awt-hero-content">
                <h1 class="awt-hero-title">AI Writing Tools</h1>
                <p class="awt-hero-subtitle">
                    Please activate the AI Writing Tools plugin to access our comprehensive suite of AI-powered writing tools.
                </p>
                <div class="awt-hero-stats">
                    <div class="awt-stat">
                        <span class="awt-stat-number">15+</span>
                        <span class="awt-stat-label">Free Tools</span>
                    </div>
                    <div class="awt-stat">
                        <span class="awt-stat-number">8</span>
                        <span class="awt-stat-label">Categories</span>
                    </div>
                    <div class="awt-stat">
                        <span class="awt-stat-number">100%</span>
                        <span class="awt-stat-label">Free to Use</span>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="awt-section">
            <div class="awt-section-header">
                <h2 class="awt-section-title">🚀 Activate the Plugin</h2>
                <p class="awt-section-description">
                    To access our AI writing tools, please activate the AI Writing Tools plugin from the WordPress admin dashboard.
                </p>
            </div>
            
            <div style="text-align: center; padding: 40px;">
                <a href="<?php echo admin_url('plugins.php'); ?>" class="awt-button awt-button-primary">
                    Go to Plugins Page
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Plugin is active, show tools interface -->
        <?php include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Frontend/views/tools-interface.php'; ?>
    <?php endif; ?>
</div>

<?php get_footer(); ?>
