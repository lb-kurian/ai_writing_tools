<?php
namespace AIWritingTools\API\Services;

/**
 * Rate Limit Service - Handles API rate limiting
 */
class RateLimitService {
    
    private $cache_group = 'ai_writing_tools_rate_limit';
    
    public function check_rate_limit($user_id) {
        $rate_limit = get_option('ai_writing_tools_rate_limit', 100);
        $current_usage = $this->get_current_usage($user_id);
        
        return $current_usage < $rate_limit;
    }
    
    public function increment_usage($user_id) {
        $cache_key = $this->get_cache_key($user_id);
        $current_usage = wp_cache_get($cache_key, $this->cache_group);
        
        if ($current_usage === false) {
            $current_usage = 0;
        }
        
        $new_usage = $current_usage + 1;
        
        // Cache for 1 hour
        wp_cache_set($cache_key, $new_usage, $this->cache_group, HOUR_IN_SECONDS);
        
        return $new_usage;
    }
    
    public function get_rate_limit_status($user_id) {
        $rate_limit = get_option('ai_writing_tools_rate_limit', 100);
        $current_usage = $this->get_current_usage($user_id);
        
        return [
            'limit' => $rate_limit,
            'used' => $current_usage,
            'remaining' => max(0, $rate_limit - $current_usage),
            'reset_time' => $this->get_reset_time()
        ];
    }
    
    public function reset_user_limit($user_id) {
        $cache_key = $this->get_cache_key($user_id);
        wp_cache_delete($cache_key, $this->cache_group);
    }
    
    private function get_current_usage($user_id) {
        $cache_key = $this->get_cache_key($user_id);
        $usage = wp_cache_get($cache_key, $this->cache_group);
        
        return $usage !== false ? intval($usage) : 0;
    }
    
    private function get_cache_key($user_id) {
        $hour = date('Y-m-d-H');
        return "user_{$user_id}_{$hour}";
    }
    
    private function get_reset_time() {
        $next_hour = strtotime('+1 hour', strtotime(date('Y-m-d H:00:00')));
        return $next_hour;
    }
}
