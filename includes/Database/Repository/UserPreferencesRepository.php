<?php
namespace AIWritingTools\Database\Repository;

use AIWritingTools\Database\DatabaseManager;

/**
 * User Preferences Repository - Handles user preference operations
 */
class UserPreferencesRepository {
    
    private $db_manager;
    
    public function __construct(DatabaseManager $db_manager) {
        $this->db_manager = $db_manager;
    }
    
    public function get_preference($user_id, $key, $default = null) {
        return $this->db_manager->get_user_preference($user_id, $key, $default);
    }
    
    public function set_preference($user_id, $key, $value) {
        return $this->db_manager->set_user_preference($user_id, $key, $value);
    }
    
    public function get_all_preferences($user_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_writing_tools_user_preferences';
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT preference_key, preference_value FROM $table_name WHERE user_id = %d",
            $user_id
        ));
        
        $preferences = [];
        foreach ($results as $row) {
            $preferences[$row->preference_key] = maybe_unserialize($row->preference_value);
        }
        
        return $preferences;
    }
    
    public function set_multiple_preferences($user_id, $preferences) {
        $success_count = 0;
        
        foreach ($preferences as $key => $value) {
            if ($this->set_preference($user_id, $key, $value)) {
                $success_count++;
            }
        }
        
        return $success_count;
    }
    
    public function delete_preference($user_id, $key) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_writing_tools_user_preferences';
        
        return $wpdb->delete(
            $table_name,
            [
                'user_id' => $user_id,
                'preference_key' => $key
            ],
            ['%d', '%s']
        );
    }
    
    public function get_default_tool_settings($user_id) {
        $defaults = [
            'preferred_model' => 'google/gemini-2.5-pro-exp-03-25:free',
            'max_tokens' => 2000,
            'temperature' => 0.7,
            'language' => 'en',
            'tone' => 'professional',
            'save_history' => true,
            'auto_save_templates' => false
        ];
        
        $user_preferences = $this->get_all_preferences($user_id);
        
        return array_merge($defaults, $user_preferences);
    }
}
