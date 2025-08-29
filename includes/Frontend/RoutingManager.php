<?php
namespace AIWritingTools\Frontend;

/**
 * Routing Manager - Handles individual tool routes
 */
class RoutingManager {
    
    private $frontend_manager;
    private $tool_routes = [];
    
    public function __construct(FrontendManager $frontend_manager) {
        $this->frontend_manager = $frontend_manager;
        $this->setup_tool_routes();
    }
    
    public function init_routes() {
        add_action('init', [$this, 'add_rewrite_rules']);
        add_filter('query_vars', [$this, 'add_query_vars']);
        add_action('template_redirect', [$this, 'handle_tool_routes']);
        add_action('wp_loaded', [$this, 'flush_rewrite_rules_maybe']);
    }
    
    private function setup_tool_routes() {
        $this->tool_routes = [
            'strategic-plan-generator' => [
                'slug' => 'strategic-plan-generator',
                'title' => 'Strategic Plan Generator',
                'description' => 'Generate detailed strategic plans with Vision, Mission, SWOT, and Goals'
            ],
            'research-paper-title-generator' => [
                'slug' => 'research-paper-title-generator',
                'title' => 'Research Paper Title Generator',
                'description' => 'Create compelling academic paper titles'
            ],
            'flux-prompt-generator' => [
                'slug' => 'flux-prompt-generator',
                'title' => 'Flux Prompt Generator',
                'description' => 'Create optimized prompts for Flux AI image generation'
            ],
            'resignation-letter-generator' => [
                'slug' => 'resignation-letter-generator',
                'title' => 'Resignation Letter Generator',
                'description' => 'Write professional resignation letters'
            ],
            'financial-statement-generator' => [
                'slug' => 'financial-statement-generator',
                'title' => 'Financial Statement Generator',
                'description' => 'Generate professional financial statements instantly'
            ],
            'mission-statement-generator' => [
                'slug' => 'mission-statement-generator',
                'title' => 'Mission Statement Generator',
                'description' => 'Create powerful business mission statements'
            ],
            'ai-research-paper-summarizer' => [
                'slug' => 'ai-research-paper-summarizer',
                'title' => 'AI Research Paper Summarizer',
                'description' => 'Summarize research papers in different formats'
            ],
            'c-code-generator' => [
                'slug' => 'c-code-generator',
                'title' => 'C/C#/C++ Code Generator',
                'description' => 'Write and explain code for C languages'
            ],
            'css-ai-generator' => [
                'slug' => 'css-ai-generator',
                'title' => 'CSS AI Generator',
                'description' => 'Write CSS code like a pro'
            ],
            'ai-notes-generator' => [
                'slug' => 'ai-notes-generator',
                'title' => 'AI Notes Generator',
                'description' => 'Organize and structure your notes with AI'
            ],
            'ai-product-description-generator' => [
                'slug' => 'ai-product-description-generator',
                'title' => 'AI Product Description Generator',
                'description' => 'Write compelling product descriptions'
            ],
            'youtube-description-generator' => [
                'slug' => 'youtube-description-generator',
                'title' => 'YouTube Description Generator',
                'description' => 'Create engaging YouTube video descriptions'
            ],
            'youtube-hashtag-generator' => [
                'slug' => 'youtube-hashtag-generator',
                'title' => 'YouTube Hashtag Generator',
                'description' => 'Create viral trendy tags for YT shorts and videos'
            ],
            'chatgpt-prompt-generator' => [
                'slug' => 'chatgpt-prompt-generator',
                'title' => 'ChatGPT Prompt Generator',
                'description' => 'Generate effective prompts for AI models'
            ],
            'seo-title-generator' => [
                'slug' => 'seo-title-generator',
                'title' => 'SEO Title Generator',
                'description' => 'Create SEO-optimized page titles'
            ],
            'ai-text-generator' => [
                'slug' => 'ai-text-generator',
                'title' => 'AI Text Generator',
                'description' => 'Easily create unique text content'
            ],
            'ai-pdf-summarizer' => [
                'slug' => 'ai-pdf-summarizer',
                'title' => 'AI PDF Summarizer',
                'description' => 'Accurately summarize PDF documents'
            ],
            'dalle-prompt-generator' => [
                'slug' => 'dalle-prompt-generator',
                'title' => 'Dalle Prompt Generator',
                'description' => 'Create detailed prompts for Dalle'
            ],
            'email-writer' => [
                'slug' => 'email-writer',
                'title' => 'Email Writer',
                'description' => 'Write professional emails for any purpose'
            ],
            'social-media-captions' => [
                'slug' => 'social-media-captions',
                'title' => 'Social Media Captions',
                'description' => 'Generate engaging social media content'
            ],
            'product-descriptions' => [
                'slug' => 'product-descriptions',
                'title' => 'Product Descriptions',
                'description' => 'Write compelling product descriptions for e-commerce'
            ],
            'seo-meta-tags' => [
                'slug' => 'seo-meta-tags',
                'title' => 'SEO Meta Tags',
                'description' => 'Generate SEO-optimized meta tags'
            ],
            'blog-post-generator' => [
                'slug' => 'blog-post-generator',
                'title' => 'Blog Post Generator',
                'description' => 'Create engaging blog content'
            ]
        ];
    }
    
    public function add_rewrite_rules() {
        $base_slug = get_option('ai_writing_tools_base_slug', 'ai-tools');
        
        foreach ($this->tool_routes as $tool_key => $tool_data) {
            add_rewrite_rule(
                '^' . $base_slug . '/' . $tool_data['slug'] . '/?$',
                'index.php?ai_writing_tool=' . $tool_key,
                'top'
            );
        }
        
        // Add base route for all tools
        add_rewrite_rule(
            '^' . $base_slug . '/?$',
            'index.php?ai_writing_tools_page=all',
            'top'
        );
    }
    
    public function add_query_vars($vars) {
        $vars[] = 'ai_writing_tool';
        $vars[] = 'ai_writing_tools_page';
        return $vars;
    }
    
    public function handle_tool_routes() {
        $tool_slug = get_query_var('ai_writing_tool');
        $tools_page = get_query_var('ai_writing_tools_page');
        
        if ($tool_slug && array_key_exists($tool_slug, $this->tool_routes)) {
            $this->render_single_tool_page($tool_slug);
            exit;
        }
        
        if ($tools_page === 'all') {
            $this->render_all_tools_page();
            exit;
        }
    }
    
    private function render_single_tool_page($tool_slug) {
        $tool_data = $this->tool_routes[$tool_slug];
        
        // Set up WordPress environment
        global $wp_query;
        $wp_query->is_404 = false;
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        
        // Enqueue scripts and styles
        $this->frontend_manager->enqueue_scripts();
        
        // Get header
        get_header();
        
        // Render tool page
        $this->render_tool_page_content($tool_slug, $tool_data);
        
        // Get footer
        get_footer();
    }
    
    private function render_all_tools_page() {
        // Set up WordPress environment
        global $wp_query;
        $wp_query->is_404 = false;
        $wp_query->is_page = true;
        $wp_query->is_singular = true;
        
        // Enqueue scripts and styles
        $this->frontend_manager->enqueue_scripts();
        
        // Get header
        get_header();
        
        // Render all tools page
        echo '<div class="awt-page-wrapper">';
        echo $this->frontend_manager->render_tools_interface();
        echo '</div>';
        
        // Get footer
        get_footer();
    }
    
    private function render_tool_page_content($tool_slug, $tool_data) {
        // Get available tools from frontend manager
        $reflection = new \ReflectionClass($this->frontend_manager);
        $method = $reflection->getMethod('get_available_tools');
        $method->setAccessible(true);
        $available_tools = $method->invoke($this->frontend_manager);
        
        if (!isset($available_tools[$tool_slug])) {
            wp_die(__('Tool not found', 'ai-writing-tools'), 404);
        }
        
        $tool_info = $available_tools[$tool_slug];
        
        // Set page title
        add_filter('wp_title', function($title) use ($tool_data) {
            return $tool_data['title'] . ' | ' . get_bloginfo('name');
        });
        
        add_filter('document_title_parts', function($title_parts) use ($tool_data) {
            $title_parts['title'] = $tool_data['title'];
            return $title_parts;
        });
        
        // Add SEO meta tags
        add_action('wp_head', function() use ($tool_data, $tool_info) {
            echo '<meta name="description" content="' . esc_attr($tool_data['description']) . '">' . "\n";
            echo '<meta property="og:title" content="' . esc_attr($tool_data['title']) . '">' . "\n";
            echo '<meta property="og:description" content="' . esc_attr($tool_data['description']) . '">' . "\n";
            echo '<meta property="og:type" content="website">' . "\n";
            echo '<meta name="twitter:card" content="summary">' . "\n";
            echo '<meta name="twitter:title" content="' . esc_attr($tool_data['title']) . '">' . "\n";
            echo '<meta name="twitter:description" content="' . esc_attr($tool_data['description']) . '">' . "\n";
        });
        
        // Render the tool interface
        include AI_WRITING_TOOLS_PLUGIN_DIR . 'includes/Frontend/views/single-tool.php';
    }
    
    public function flush_rewrite_rules_maybe() {
        if (get_option('ai_writing_tools_flush_rewrite_rules')) {
            flush_rewrite_rules();
            delete_option('ai_writing_tools_flush_rewrite_rules');
        }
    }
    
    public function get_tool_url($tool_slug) {
        if (!array_key_exists($tool_slug, $this->tool_routes)) {
            return false;
        }
        
        $base_slug = get_option('ai_writing_tools_base_slug', 'ai-tools');
        $tool_data = $this->tool_routes[$tool_slug];
        
        return home_url($base_slug . '/' . $tool_data['slug'] . '/');
    }
    
    public function get_all_tools_url() {
        $base_slug = get_option('ai_writing_tools_base_slug', 'ai-tools');
        return home_url($base_slug . '/');
    }
    
    public function get_tool_routes() {
        return $this->tool_routes;
    }
}
