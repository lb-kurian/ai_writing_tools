<?php
namespace AIWritingTools\Database;

/**
 * Database Manager - Handles all database operations
 */
class DatabaseManager {
    
    private $wpdb;
    private $table_prefix;
    
    public function __construct() {
        global $wpdb;
        $this->wpdb = $wpdb;
        $this->table_prefix = $wpdb->prefix . 'ai_writing_tools_';
    }
    
    public function create_tables() {
        $this->create_usage_logs_table();
        $this->create_tool_settings_table();
        $this->create_user_preferences_table();
        $this->create_templates_table();
        $this->create_api_keys_table();
    }
    
    private function create_usage_logs_table() {
        $table_name = $this->table_prefix . 'usage_logs';
        
        $charset_collate = $this->wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            tool_name varchar(100) NOT NULL,
            input_text longtext NOT NULL,
            output_text longtext NOT NULL,
            tokens_used int(11) NOT NULL,
            model_used varchar(100) NOT NULL,
            processing_time float DEFAULT 0,
            cost float DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY tool_name (tool_name),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    private function create_tool_settings_table() {
        $table_name = $this->table_prefix . 'tool_settings';
        
        $charset_collate = $this->wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            tool_name varchar(100) NOT NULL,
            setting_key varchar(100) NOT NULL,
            setting_value longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY tool_setting (tool_name, setting_key)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    private function create_user_preferences_table() {
        $table_name = $this->table_prefix . 'user_preferences';
        
        $charset_collate = $this->wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            preference_key varchar(100) NOT NULL,
            preference_value longtext NOT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY user_preference (user_id, preference_key),
            KEY user_id (user_id)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    private function create_templates_table() {
        $table_name = $this->table_prefix . 'templates';
        
        $charset_collate = $this->wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            template_name varchar(255) NOT NULL,
            tool_name varchar(100) NOT NULL,
            template_content longtext NOT NULL,
            is_public tinyint(1) DEFAULT 0,
            usage_count int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id),
            KEY tool_name (tool_name),
            KEY is_public (is_public)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    private function create_api_keys_table() {
        $table_name = $this->table_prefix . 'api_keys';
        
        $charset_collate = $this->wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE $table_name (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            key_name varchar(100) NOT NULL,
            encrypted_key longtext NOT NULL,
            provider varchar(50) NOT NULL,
            is_active tinyint(1) DEFAULT 1,
            usage_limit int(11) DEFAULT 0,
            usage_count int(11) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY key_name (key_name),
            KEY provider (provider),
            KEY is_active (is_active)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    
    public function log_usage($user_id, $tool_name, $input_text, $output_text, $tokens_used, $model_used, $processing_time = 0, $cost = 0) {
        $table_name = $this->table_prefix . 'usage_logs';
        
        return $this->wpdb->insert(
            $table_name,
            [
                'user_id' => $user_id,
                'tool_name' => $tool_name,
                'input_text' => $input_text,
                'output_text' => $output_text,
                'tokens_used' => $tokens_used,
                'model_used' => $model_used,
                'processing_time' => $processing_time,
                'cost' => $cost
            ],
            ['%d', '%s', '%s', '%s', '%d', '%s', '%f', '%f']
        );
    }
    
    public function get_usage_stats($user_id = null, $days = 30) {
        $table_name = $this->table_prefix . 'usage_logs';
        
        $where_clause = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)";
        $params = [$days];
        
        if ($user_id) {
            $where_clause .= " AND user_id = %d";
            $params[] = $user_id;
        }
        
        $sql = $this->wpdb->prepare(
            "SELECT tool_name, COUNT(*) as usage_count, SUM(tokens_used) as total_tokens 
             FROM $table_name 
             $where_clause 
             GROUP BY tool_name 
             ORDER BY usage_count DESC",
            ...$params
        );
        
        return $this->wpdb->get_results($sql);
    }
    
    public function get_user_preference($user_id, $key, $default = null) {
        $table_name = $this->table_prefix . 'user_preferences';
        
        $result = $this->wpdb->get_var($this->wpdb->prepare(
            "SELECT preference_value FROM $table_name WHERE user_id = %d AND preference_key = %s",
            $user_id, $key
        ));
        
        return $result ? maybe_unserialize($result) : $default;
    }
    
    public function set_user_preference($user_id, $key, $value) {
        $table_name = $this->table_prefix . 'user_preferences';
        
        return $this->wpdb->replace(
            $table_name,
            [
                'user_id' => $user_id,
                'preference_key' => $key,
                'preference_value' => maybe_serialize($value)
            ],
            ['%d', '%s', '%s']
        );
    }
    
    public function save_template($user_id, $template_name, $tool_name, $content, $is_public = false) {
        $table_name = $this->table_prefix . 'templates';
        
        return $this->wpdb->insert(
            $table_name,
            [
                'user_id' => $user_id,
                'template_name' => $template_name,
                'tool_name' => $tool_name,
                'template_content' => $content,
                'is_public' => $is_public ? 1 : 0
            ],
            ['%d', '%s', '%s', '%s', '%d']
        );
    }
    
    public function get_user_templates($user_id, $tool_name = null) {
        $table_name = $this->table_prefix . 'templates';
        
        $where_clause = "WHERE user_id = %d";
        $params = [$user_id];
        
        if ($tool_name) {
            $where_clause .= " AND tool_name = %s";
            $params[] = $tool_name;
        }
        
        $sql = $this->wpdb->prepare(
            "SELECT * FROM $table_name $where_clause ORDER BY created_at DESC",
            ...$params
        );
        
        return $this->wpdb->get_results($sql);
    }
    
    public function get_public_templates($tool_name = null, $limit = 20) {
        $table_name = $this->table_prefix . 'templates';
        
        $where_clause = "WHERE is_public = 1";
        $params = [];
        
        if ($tool_name) {
            $where_clause .= " AND tool_name = %s";
            $params[] = $tool_name;
        }
        
        $sql = "SELECT * FROM $table_name $where_clause ORDER BY usage_count DESC, created_at DESC LIMIT %d";
        $params[] = $limit;
        
        return $this->wpdb->get_results($this->wpdb->prepare($sql, ...$params));
    }
    
    public function store_api_key($key_name, $encrypted_key, $provider, $usage_limit = 0) {
        $table_name = $this->table_prefix . 'api_keys';
        
        return $this->wpdb->replace(
            $table_name,
            [
                'key_name' => $key_name,
                'encrypted_key' => $encrypted_key,
                'provider' => $provider,
                'usage_limit' => $usage_limit,
                'is_active' => 1
            ],
            ['%s', '%s', '%s', '%d', '%d']
        );
    }
    
    public function get_api_key($key_name) {
        $table_name = $this->table_prefix . 'api_keys';
        
        return $this->wpdb->get_row($this->wpdb->prepare(
            "SELECT * FROM $table_name WHERE key_name = %s AND is_active = 1",
            $key_name
        ));
    }
    
    public function increment_api_usage($key_name) {
        $table_name = $this->table_prefix . 'api_keys';
        
        return $this->wpdb->query($this->wpdb->prepare(
            "UPDATE $table_name SET usage_count = usage_count + 1 WHERE key_name = %s",
            $key_name
        ));
    }
    
    public function get_detailed_analytics($user_id = null, $days = 30) {
        $table_name = $this->table_prefix . 'usage_logs';
        
        $where_clause = "WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)";
        $params = [$days];
        
        if ($user_id) {
            $where_clause .= " AND user_id = %d";
            $params[] = $user_id;
        }
        
        $sql = $this->wpdb->prepare(
            "SELECT 
                tool_name,
                COUNT(*) as usage_count,
                SUM(tokens_used) as total_tokens,
                AVG(tokens_used) as avg_tokens,
                SUM(processing_time) as total_time,
                AVG(processing_time) as avg_time,
                SUM(cost) as total_cost,
                DATE(created_at) as usage_date
             FROM $table_name 
             $where_clause 
             GROUP BY tool_name, DATE(created_at)
             ORDER BY usage_date DESC, usage_count DESC",
            ...$params
        );
        
        return $this->wpdb->get_results($sql);
    }
    
    public function get_top_tools($limit = 10, $days = 30) {
        $table_name = $this->table_prefix . 'usage_logs';
        
        $sql = $this->wpdb->prepare(
            "SELECT 
                tool_name,
                COUNT(*) as usage_count,
                COUNT(DISTINCT user_id) as unique_users,
                SUM(tokens_used) as total_tokens
             FROM $table_name 
             WHERE created_at >= DATE_SUB(NOW(), INTERVAL %d DAY)
             GROUP BY tool_name 
             ORDER BY usage_count DESC 
             LIMIT %d",
            $days, $limit
        );
        
        return $this->wpdb->get_results($sql);
    }
    
    public function cleanup_old_logs($days = 90) {
        $table_name = $this->table_prefix . 'usage_logs';
        
        return $this->wpdb->query($this->wpdb->prepare(
            "DELETE FROM $table_name WHERE created_at < DATE_SUB(NOW(), INTERVAL %d DAY)",
            $days
        ));
    }
    
    public function optimize_tables() {
        $tables = [
            $this->table_prefix . 'usage_logs',
            $this->table_prefix . 'tool_settings',
            $this->table_prefix . 'user_preferences',
            $this->table_prefix . 'templates',
            $this->table_prefix . 'api_keys'
        ];
        
        foreach ($tables as $table) {
            $this->wpdb->query("OPTIMIZE TABLE $table");
        }
        
        return true;
    }
}
