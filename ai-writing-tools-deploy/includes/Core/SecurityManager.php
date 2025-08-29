<?php
namespace AIWritingTools\Core;

/**
 * Security Manager - Centralized security handling
 */
class SecurityManager {
    
    private $validation_service;
    private $failed_attempts = [];
    
    public function __construct() {
        $this->validation_service = new \AIWritingTools\API\Services\ValidationService();
        $this->init_security_hooks();
    }
    
    private function init_security_hooks() {
        // Add security headers
        add_action('wp_head', [$this, 'add_security_headers']);
        add_action('admin_head', [$this, 'add_security_headers']);
        
        // Monitor failed attempts
        add_action('wp_login_failed', [$this, 'log_failed_attempt']);
        
        // Clean up expired data
        add_action('awt_cleanup_security_data', [$this, 'cleanup_security_data']);
        
        // Schedule cleanup if not already scheduled
        if (!wp_next_scheduled('awt_cleanup_security_data')) {
            wp_schedule_event(time(), 'daily', 'awt_cleanup_security_data');
        }
    }
    
    public function add_security_headers() {
        if (!headers_sent()) {
            header('X-Content-Type-Options: nosniff');
            header('X-Frame-Options: SAMEORIGIN');
            header('X-XSS-Protection: 1; mode=block');
            header('Referrer-Policy: strict-origin-when-cross-origin');
        }
    }
    
    public function validate_request($request_data) {
        // Validate nonce
        if (!isset($request_data['nonce'])) {
            return new \WP_Error('missing_nonce', __('Security nonce is missing', 'ai-writing-tools'));
        }
        
        $nonce_validation = $this->validation_service->validate_nonce($request_data['nonce']);
        if (is_wp_error($nonce_validation)) {
            return $nonce_validation;
        }
        
        // Validate user permissions
        $permission_validation = $this->validation_service->validate_user_permissions();
        if (is_wp_error($permission_validation)) {
            return $permission_validation;
        }
        
        // Check rate limiting
        $user_id = get_current_user_id();
        $tool = $request_data['tool'] ?? 'general';
        
        $rate_limit_validation = $this->validation_service->validate_rate_limit($user_id, $tool);
        if (is_wp_error($rate_limit_validation)) {
            $this->log_rate_limit_violation($user_id, $tool);
            return $rate_limit_validation;
        }
        
        // Check for suspicious activity
        if ($this->is_suspicious_activity($user_id)) {
            return new \WP_Error('suspicious_activity', __('Suspicious activity detected. Please try again later.', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    public function sanitize_request_data($data) {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            switch ($key) {
                case 'tool':
                    $sanitized[$key] = sanitize_key($value);
                    break;
                case 'nonce':
                    $sanitized[$key] = sanitize_text_field($value);
                    break;
                case 'action':
                    $sanitized[$key] = sanitize_key($value);
                    break;
                default:
                    if (is_string($value)) {
                        $sanitized[$key] = sanitize_textarea_field($value);
                    } elseif (is_array($value)) {
                        $sanitized[$key] = array_map('sanitize_textarea_field', $value);
                    } else {
                        $sanitized[$key] = $value;
                    }
                    break;
            }
        }
        
        return $sanitized;
    }
    
    public function log_security_event($event_type, $details = []) {
        $log_entry = [
            'timestamp' => current_time('mysql'),
            'user_id' => get_current_user_id(),
            'ip_address' => $this->get_client_ip(),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
            'event_type' => $event_type,
            'details' => $details
        ];
        
        // Store in database or log file
        error_log('AI Writing Tools Security Event: ' . json_encode($log_entry));
        
        // Store in database for analysis
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_writing_tools_security_logs';
        
        $wpdb->insert(
            $table_name,
            [
                'timestamp' => $log_entry['timestamp'],
                'user_id' => $log_entry['user_id'],
                'ip_address' => $log_entry['ip_address'],
                'user_agent' => $log_entry['user_agent'],
                'event_type' => $event_type,
                'details' => json_encode($details)
            ],
            ['%s', '%d', '%s', '%s', '%s', '%s']
        );
    }
    
    public function log_failed_attempt($username) {
        $ip = $this->get_client_ip();
        $key = 'awt_failed_attempts_' . md5($ip);
        
        $attempts = get_transient($key) ?: 0;
        $attempts++;
        
        set_transient($key, $attempts, HOUR_IN_SECONDS);
        
        $this->log_security_event('failed_login_attempt', [
            'username' => $username,
            'ip_address' => $ip,
            'attempts' => $attempts
        ]);
        
        // Block IP after too many failed attempts
        if ($attempts >= 5) {
            $this->block_ip($ip, 'Too many failed login attempts');
        }
    }
    
    public function log_rate_limit_violation($user_id, $tool) {
        $this->log_security_event('rate_limit_violation', [
            'user_id' => $user_id,
            'tool' => $tool,
            'ip_address' => $this->get_client_ip()
        ]);
    }
    
    private function is_suspicious_activity($user_id) {
        // Check for rapid requests
        $rapid_requests_key = 'awt_rapid_requests_' . $user_id;
        $request_count = get_transient($rapid_requests_key) ?: 0;
        
        if ($request_count > 20) { // More than 20 requests in 5 minutes
            return true;
        }
        
        set_transient($rapid_requests_key, $request_count + 1, 5 * MINUTE_IN_SECONDS);
        
        // Check for blocked IP
        $ip = $this->get_client_ip();
        $blocked_ips = get_option('awt_blocked_ips', []);
        
        if (in_array($ip, $blocked_ips)) {
            return true;
        }
        
        return false;
    }
    
    private function block_ip($ip, $reason) {
        $blocked_ips = get_option('awt_blocked_ips', []);
        
        if (!in_array($ip, $blocked_ips)) {
            $blocked_ips[] = $ip;
            update_option('awt_blocked_ips', $blocked_ips);
            
            $this->log_security_event('ip_blocked', [
                'ip_address' => $ip,
                'reason' => $reason
            ]);
        }
    }
    
    public function get_client_ip() {
        $ip_keys = ['HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_FORWARDED', 'HTTP_X_CLUSTER_CLIENT_IP', 'HTTP_FORWARDED_FOR', 'HTTP_FORWARDED', 'REMOTE_ADDR'];
        
        foreach ($ip_keys as $key) {
            if (array_key_exists($key, $_SERVER) === true) {
                foreach (explode(',', $_SERVER[$key]) as $ip) {
                    $ip = trim($ip);
                    if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false) {
                        return $ip;
                    }
                }
            }
        }
        
        return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    }
    
    public function cleanup_security_data() {
        global $wpdb;
        
        // Clean up old security logs (keep only last 30 days)
        $table_name = $wpdb->prefix . 'ai_writing_tools_security_logs';
        $wpdb->query($wpdb->prepare(
            "DELETE FROM {$table_name} WHERE timestamp < %s",
            date('Y-m-d H:i:s', strtotime('-30 days'))
        ));
        
        // Clean up old rate limit data
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_awt_rate_limit_%' AND option_value = ''");
        
        // Clean up old failed attempt data
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_awt_failed_attempts_%' AND option_value = ''");
    }
    
    public function get_validation_service() {
        return $this->validation_service;
    }
}
