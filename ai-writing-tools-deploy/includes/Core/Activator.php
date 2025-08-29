<?php
namespace AIWritingTools\Core;

use AIWritingTools\Database\DatabaseManager;

/**
 * Plugin Activation Handler
 */
class Activator {
    
    public static function activate() {
        // Create database tables
        $database_manager = new DatabaseManager();
        $database_manager->create_tables();
        
        // Set default options
        self::set_default_options();
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    private static function set_default_options() {
        $default_options = [
            'ai_writing_tools_api_key' => '',
            'ai_writing_tools_default_model' => 'google/gemini-2.5-pro-exp-03-25:free',
            'ai_writing_tools_max_tokens' => 2000,
            'ai_writing_tools_temperature' => 0.7,
        ];
        
        foreach ($default_options as $option => $value) {
            if (!get_option($option)) {
                add_option($option, $value);
            }
        }
    }
}
