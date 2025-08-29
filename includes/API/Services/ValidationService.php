<?php
namespace AIWritingTools\API\Services;

/**
 * Validation Service - Handles input validation and sanitization
 */
class ValidationService {
    
    private $max_input_length = 10000;
    private $min_input_length = 10;
    private $blocked_patterns = [];
    
    public function __construct() {
        $this->init_security_patterns();
    }
    
    private function init_security_patterns() {
        $this->blocked_patterns = [
            // SQL Injection patterns
            '/(\bUNION\b|\bSELECT\b|\bINSERT\b|\bUPDATE\b|\bDELETE\b|\bDROP\b)/i',
            '/(\bOR\s+1\s*=\s*1\b|\bAND\s+1\s*=\s*1\b)/i',
            '/(\'\s*OR\s*\'\s*=\s*\'|\"\s*OR\s*\"\s*=\s*\")/i',
            
            // XSS patterns
            '/<script[^>]*>.*?<\/script>/is',
            '/javascript\s*:/i',
            '/on\w+\s*=/i',
            '/<iframe[^>]*>.*?<\/iframe>/is',
            
            // Command injection patterns
            '/(\|\s*|\&\&\s*|\;\s*)(cat|ls|pwd|whoami|id|uname|wget|curl|nc|netcat)/i',
            '/(\$$$|\`)[^)]*($$|\`)/i',
            
            // Path traversal
            '/\.\.\/|\.\.\\\/i',
            '/\/etc\/passwd|\/etc\/shadow/i',
            
            // Spam/malicious content
            '/\b(viagra|cialis|casino|lottery|winner|congratulations)\b/i',
            '/\b(click here|free money|make money fast|work from home)\b/i',
            
            // Hate speech and inappropriate content
            '/\b(hate|violence|harm|kill|murder|terrorist|bomb)\b/i',
            '/\b(nazi|hitler|genocide|racist|sexist)\b/i'
        ];
    }
    
    public function validate_input($tool, $input) {
        
        // Check for null or empty input
        if (empty($input) || !is_string($input)) {
            return new \WP_Error('invalid_input', __('Input cannot be empty', 'ai-writing-tools'));
        }
        
        // Basic length validation
        if (strlen($input) < $this->min_input_length) {
            return new \WP_Error('input_too_short', sprintf(
                __('Input must be at least %d characters long', 'ai-writing-tools'),
                $this->min_input_length
            ));
        }
        
        if (strlen($input) > $this->max_input_length) {
            return new \WP_Error('input_too_long', sprintf(
                __('Input must be less than %d characters long', 'ai-writing-tools'),
                $this->max_input_length
            ));
        }
        
        // Security validation
        $security_check = $this->validate_security($input);
        if (is_wp_error($security_check)) {
            return $security_check;
        }
        
        // Content filtering
        if ($this->contains_inappropriate_content($input)) {
            return new \WP_Error('inappropriate_content', __('Input contains inappropriate content', 'ai-writing-tools'));
        }
        
        // Tool-specific validation
        $tool_validation = $this->validate_tool_specific($tool, $input);
        if (is_wp_error($tool_validation)) {
            return $tool_validation;
        }
        
        return true;
    }
    
    public function validate_security($input) {
        // Check against blocked patterns
        foreach ($this->blocked_patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                error_log('AI Writing Tools: Blocked malicious input pattern detected: ' . $pattern);
                return new \WP_Error('security_violation', __('Input contains potentially harmful content', 'ai-writing-tools'));
            }
        }
        
        // Check for excessive special characters (potential obfuscation)
        $special_char_count = preg_match_all('/[^a-zA-Z0-9\s\.\,\!\?\-$$$$\[\]\{\}]/', $input);
        $total_chars = strlen($input);
        
        if ($total_chars > 0 && ($special_char_count / $total_chars) > 0.3) {
            return new \WP_Error('suspicious_content', __('Input contains too many special characters', 'ai-writing-tools'));
        }
        
        // Check for repeated patterns (potential spam)
        if (preg_match('/(.{10,})\1{3,}/', $input)) {
            return new \WP_Error('spam_pattern', __('Input contains repetitive spam patterns', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    public function sanitize_tool_input($tool, $data) {
        $sanitized = [];
        
        foreach ($data as $key => $value) {
            // Validate key names
            if (!$this->is_valid_field_name($key)) {
                continue; // Skip invalid field names
            }
            
            if (is_string($value)) {
                $sanitized[$key] = $this->sanitize_text_input($value);
            } elseif (is_array($value)) {
                $sanitized[$key] = array_map([$this, 'sanitize_text_input'], $value);
            } elseif (is_numeric($value)) {
                $sanitized[$key] = $this->sanitize_numeric_input($value);
            } else {
                // Skip non-string, non-array, non-numeric values
                continue;
            }
        }
        
        return $sanitized;
    }
    
    private function is_valid_field_name($field_name) {
        // Only allow alphanumeric characters, underscores, and hyphens
        return preg_match('/^[a-zA-Z0-9_-]+$/', $field_name);
    }
    
    private function sanitize_numeric_input($value) {
        if (is_int($value) || is_float($value)) {
            return $value;
        }
        
        // Convert string numbers to appropriate type
        if (is_numeric($value)) {
            return strpos($value, '.') !== false ? (float)$value : (int)$value;
        }
        
        return 0; // Default fallback
    }
    
    public function validate_model($model) {
        $allowed_models = [
            'google/gemini-2.5-pro-exp-03-25:free',
            'deepseek/deepseek-r1-distill-llama-70b:free',
            'qwen/qwen2.5-vl-72b-instruct:free',
            'cognitivecomputations/dolphin3.0-mistral-24b:free'
        ];
        
        if (!in_array($model, $allowed_models, true)) {
            return new \WP_Error('invalid_model', __('Invalid model specified', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    public function validate_parameters($temperature, $max_tokens) {
        if (!is_numeric($temperature) || $temperature < 0 || $temperature > 2) {
            return new \WP_Error('invalid_temperature', __('Temperature must be between 0 and 2', 'ai-writing-tools'));
        }
        
        if (!is_numeric($max_tokens) || $max_tokens < 1 || $max_tokens > 8000) {
            return new \WP_Error('invalid_max_tokens', __('Max tokens must be between 1 and 8000', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    private function contains_inappropriate_content($input) {
        // Check against blocked patterns (already includes inappropriate content)
        foreach ($this->blocked_patterns as $pattern) {
            if (preg_match($pattern, $input)) {
                return true;
            }
        }
        
        // Additional content checks
        $inappropriate_words = [
            'spam', 'scam', 'fraud', 'phishing', 'malware', 'virus',
            'hack', 'crack', 'piracy', 'illegal', 'drugs', 'weapons'
        ];
        
        $input_lower = strtolower($input);
        foreach ($inappropriate_words as $word) {
            if (strpos($input_lower, $word) !== false) {
                return true;
            }
        }
        
        return false;
    }
    
    private function validate_tool_specific($tool, $input) {
        switch ($tool) {
            case 'email-writer':
                return $this->validate_email_input($input);
            case 'seo-meta-tags':
                return $this->validate_seo_input($input);
            case 'social-media-captions':
                return $this->validate_social_media_input($input);
            case 'blog-post-generator':
                return $this->validate_blog_input($input);
            case 'product-descriptions':
                return $this->validate_product_input($input);
            default:
                return true;
        }
    }
    
    private function validate_email_input($input) {
        // Check for email-specific requirements
        if (strpos($input, '@') !== false && !filter_var($input, FILTER_VALIDATE_EMAIL)) {
            // Contains @ but not a valid email format in context
            return new \WP_Error('invalid_email_context', __('Please provide valid email context', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    private function validate_seo_input($input) {
        // SEO content should have reasonable length for optimization
        if (strlen($input) < 50) {
            return new \WP_Error('seo_input_too_short', __('SEO content should be more descriptive (at least 50 characters)', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    private function validate_social_media_input($input) {
        // Social media content validation
        if (strlen($input) > 2000) {
            return new \WP_Error('social_input_too_long', __('Social media content should be more concise', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    private function validate_blog_input($input) {
        if (strlen($input) < 20) {
            return new \WP_Error('blog_input_too_short', __('Blog topic should be more descriptive (at least 20 characters)', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    private function validate_product_input($input) {
        if (strlen($input) < 15) {
            return new \WP_Error('product_input_too_short', __('Product description should be more detailed (at least 15 characters)', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    private function sanitize_text_input($text) {
        // Remove potentially harmful content
        $text = wp_strip_all_tags($text);
        $text = sanitize_textarea_field($text);
        
        // Remove control characters
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $text);
        
        // Remove excessive whitespace
        $text = preg_replace('/\s+/', ' ', $text);
        $text = trim($text);
        
        // Remove null bytes
        $text = str_replace(chr(0), '', $text);
        
        return $text;
    }
    
    public function validate_rate_limit($user_id, $tool) {
        $rate_limit_key = 'awt_rate_limit_' . $user_id . '_' . $tool;
        $current_count = get_transient($rate_limit_key);
        
        $max_requests_per_hour = apply_filters('awt_max_requests_per_hour', 50, $tool);
        
        if ($current_count === false) {
            set_transient($rate_limit_key, 1, HOUR_IN_SECONDS);
            return true;
        }
        
        if ($current_count >= $max_requests_per_hour) {
            return new \WP_Error('rate_limit_exceeded', sprintf(
                __('Rate limit exceeded. Maximum %d requests per hour allowed.', 'ai-writing-tools'),
                $max_requests_per_hour
            ));
        }
        
        set_transient($rate_limit_key, $current_count + 1, HOUR_IN_SECONDS);
        return true;
    }
    
    public function validate_user_permissions($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        if (!$user_id) {
            return new \WP_Error('user_not_logged_in', __('You must be logged in to use AI writing tools', 'ai-writing-tools'));
        }
        
        $user = get_user_by('id', $user_id);
        if (!$user) {
            return new \WP_Error('invalid_user', __('Invalid user', 'ai-writing-tools'));
        }
        
        $allowed_roles = get_option('ai_writing_tools_user_roles', ['administrator', 'editor', 'author']);
        $user_roles = $user->roles;
        
        if (empty(array_intersect($user_roles, $allowed_roles))) {
            return new \WP_Error('insufficient_permissions', __('You do not have permission to use AI writing tools', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    public function validate_nonce($nonce, $action = 'ai_writing_tools_nonce') {
        if (!wp_verify_nonce($nonce, $action)) {
            return new \WP_Error('invalid_nonce', __('Security check failed. Please refresh the page and try again.', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    public function validate_csrf_token($token) {
        $stored_token = get_user_meta(get_current_user_id(), 'awt_csrf_token', true);
        
        if (empty($stored_token) || !hash_equals($stored_token, $token)) {
            return new \WP_Error('csrf_token_mismatch', __('CSRF token validation failed', 'ai-writing-tools'));
        }
        
        return true;
    }
    
    public function generate_csrf_token($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }
        
        $token = wp_generate_password(32, false);
        update_user_meta($user_id, 'awt_csrf_token', $token);
        
        return $token;
    }
}
