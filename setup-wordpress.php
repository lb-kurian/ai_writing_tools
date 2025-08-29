<?php
// WordPress Setup Script
// This script will configure WordPress and activate the AI Writing Tools plugin

// Load WordPress
require_once('wp-config.php');

// Update site URL to localhost
update_option('siteurl', 'http://localhost:8081');
update_option('home', 'http://localhost:8081');

echo "✅ Site URL updated to: http://localhost:8081\n";

// Check if plugin is active
$active_plugins = get_option('active_plugins');
$plugin_file = 'ai-writing-tools/ai-writing-tools.php';

if (!in_array($plugin_file, $active_plugins)) {
    // Activate the plugin
    $active_plugins[] = $plugin_file;
    update_option('active_plugins', $active_plugins);
    echo "✅ AI Writing Tools plugin activated!\n";
} else {
    echo "✅ AI Writing Tools plugin is already active!\n";
}

// Flush rewrite rules
flush_rewrite_rules();

echo "✅ Rewrite rules flushed!\n";
echo "\n🎉 Setup complete! You can now:\n";
echo "1. Visit: http://localhost:8081\n";
echo "2. Create a page and add shortcode: [ai_writing_tools]\n";
echo "3. Or visit individual tools: [ai_writing_tool tool=\"strategic-plan-generator\"]\n";
?>
