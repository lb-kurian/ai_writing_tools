<?php
namespace AIWritingTools\Core;

use AIWritingTools\Admin\AdminManager;
use AIWritingTools\Frontend\FrontendManager;
use AIWritingTools\API\APIManager;
use AIWritingTools\Database\DatabaseManager;
use AIWritingTools\Frontend\RoutingManager;
use AIWritingTools\Core\SecurityManager;

/**
 * Main Plugin Class - Follows Single Responsibility Principle
 */
class Plugin {
    
    private $admin_manager;
    private $frontend_manager;
    private $api_manager;
    private $database_manager;
    private $routing_manager;
    private $security_manager;
    
    public function init() {
        $this->load_dependencies();
        $this->init_hooks();
    }
    
    private function load_dependencies() {
        // Initialize managers following Dependency Injection
        $this->database_manager = new DatabaseManager();
        $this->security_manager = new SecurityManager();
        $this->api_manager = new APIManager();
        $this->admin_manager = new AdminManager($this->api_manager);
        $this->frontend_manager = new FrontendManager($this->api_manager);
        $this->routing_manager = new RoutingManager($this->frontend_manager);
    }
    
    private function init_hooks() {
        add_action('init', [$this, 'load_textdomain']);
        add_action('wp_enqueue_scripts', [$this->frontend_manager, 'enqueue_scripts']);
        add_action('admin_enqueue_scripts', [$this->admin_manager, 'enqueue_scripts']);
        add_action('wp_ajax_ai_writing_tools', [$this->api_manager, 'handle_ajax_request']);
        add_action('wp_ajax_nopriv_ai_writing_tools', [$this->api_manager, 'handle_ajax_request']);
        add_action('rest_api_init', [$this->api_manager, 'register_rest_routes']);
        add_action('init', [$this->routing_manager, 'init_routes']);
        
        add_action('init', [$this, 'init_security']);
    }
    
    public function init_security() {
        // Block requests from blocked IPs
        $blocked_ips = get_option('awt_blocked_ips', []);
        $client_ip = $this->security_manager->get_client_ip();
        
        if (in_array($client_ip, $blocked_ips)) {
            wp_die(__('Access denied', 'ai-writing-tools'), 403);
        }
        
        // Add security headers
        $this->security_manager->add_security_headers();
    }
    
    public function load_textdomain() {
        load_plugin_textdomain(
            'ai-writing-tools',
            false,
            dirname(plugin_basename(AI_WRITING_TOOLS_PLUGIN_FILE)) . '/languages'
        );
    }
    
    public function get_security_manager() {
        return $this->security_manager;
    }
}
