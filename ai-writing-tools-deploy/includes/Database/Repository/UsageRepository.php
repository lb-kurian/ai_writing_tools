<?php
namespace AIWritingTools\Database\Repository;

use AIWritingTools\Database\DatabaseManager;

/**
 * Usage Repository - Handles usage-related database operations
 * Follows Repository Pattern for better separation of concerns
 */
class UsageRepository {
    
    private $db_manager;
    
    public function __construct(DatabaseManager $db_manager) {
        $this->db_manager = $db_manager;
    }
    
    public function log_tool_usage($user_id, $tool_name, $input_data, $output_data, $metadata = []) {
        $tokens_used = $metadata['tokens_used'] ?? 0;
        $model_used = $metadata['model_used'] ?? '';
        $processing_time = $metadata['processing_time'] ?? 0;
        $cost = $metadata['cost'] ?? 0;
        
        return $this->db_manager->log_usage(
            $user_id,
            $tool_name,
            $input_data,
            $output_data,
            $tokens_used,
            $model_used,
            $processing_time,
            $cost
        );
    }
    
    public function get_user_usage_summary($user_id, $days = 30) {
        return $this->db_manager->get_usage_stats($user_id, $days);
    }
    
    public function get_global_usage_summary($days = 30) {
        return $this->db_manager->get_usage_stats(null, $days);
    }
    
    public function get_popular_tools($limit = 10, $days = 30) {
        return $this->db_manager->get_top_tools($limit, $days);
    }
    
    public function get_usage_trends($days = 30) {
        return $this->db_manager->get_detailed_analytics(null, $days);
    }
}
