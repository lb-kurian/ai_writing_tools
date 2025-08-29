<?php
namespace AIWritingTools\Core;

/**
 * Plugin Deactivation Handler
 */
class Deactivator {
    
    public static function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Clear any scheduled events
        wp_clear_scheduled_hook('ai_writing_tools_cleanup');
    }
}
