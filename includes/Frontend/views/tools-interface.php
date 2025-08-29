<?php
if (!defined('ABSPATH')) {
    exit;
}

// Categories are already passed from the shortcode function

// Define category icons and colors matching Writingmate
$category_styles = [
    'business' => ['icon' => '💡', 'color' => '#3B82F6'],
    'writing' => ['icon' => '✍️', 'color' => '#10B981'],
    'seo' => ['icon' => '🌐', 'color' => '#F59E0B'],
    'social' => ['icon' => '📱', 'color' => '#8B5CF6'],
    'academic' => ['icon' => '🔬', 'color' => '#EF4444'],
    'email' => ['icon' => '📧', 'color' => '#06B6D4'],
    'coding' => ['icon' => '👨🏼‍💻', 'color' => '#84CC16'],
    'marketing' => ['icon' => '📈', 'color' => '#F97316'],
    'productivity' => ['icon' => '⚡', 'color' => '#EC4899'],
    'job' => ['icon' => '👋', 'color' => '#8B5CF6'],
    'art' => ['icon' => '🎨', 'color' => '#EC4899'],
    'prompts' => ['icon' => '✍🏼', 'color' => '#10B981'],
    'fun' => ['icon' => '🎉', 'color' => '#F59E0B']
];
?>

<div class="ai-writing-tools-frontend">
    <!-- Hero Section -->
    <div class="awt-hero-section">
        <div class="awt-hero-content">
            <h1 class="awt-hero-title">Free AI Tools by Writingmate</h1>
            <p class="awt-hero-subtitle">
                Solve any task for free using quick and efficient AI-powered mini apps. Use Writingmate if you want more.
            </p>
            <div class="awt-hero-cta">
                <a href="#" class="awt-cta-button">Learn more</a>
                <a href="#" class="awt-cta-button-secondary">Try the best AI models at one place</a>
            </div>
        </div>
    </div>

    <!-- App Directory Section -->
    <div class="awt-app-directory-section">
        <div class="awt-section-header">
            <h2 class="awt-section-title">App Directory</h2>
            <p class="awt-section-description">
                Writingmate team has prepared a wide range of free will tools that help you automate marketing, study, and research tasks.
            </p>
        </div>

        <!-- Filter Buttons -->
        <div class="awt-filter-container">
            <button class="awt-filter-btn awt-filter-btn-active" data-category="all">
                All
            </button>
            <?php foreach ($categories as $category_slug => $category_name): ?>
                <button class="awt-filter-btn" data-category="<?php echo esc_attr($category_slug); ?>">
                    <?php echo $category_styles[$category_slug]['icon'] ?? '📝'; ?>
                    <?php echo esc_html($category_name); ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Tools Grid -->
        <div class="awt-tools-grid">
            <?php foreach ($filtered_tools as $tool_slug => $tool_data): ?>
                <div class="awt-tool-card" data-tool="<?php echo esc_attr($tool_slug); ?>" data-category="<?php echo esc_attr($tool_data['category']); ?>">
                    <div class="awt-tool-card-content">
                        <div class="awt-tool-icon">
                            <?php echo $tool_data['icon']; ?>
                        </div>
                        <div class="awt-tool-info">
                            <h3 class="awt-tool-title"><?php echo esc_html($tool_data['name']); ?></h3>
                            <p class="awt-tool-description"><?php echo esc_html($tool_data['description']); ?></p>
                        </div>
                    </div>
                    <div class="awt-tool-actions">
                        <a href="<?php echo esc_url(home_url('/' . $tool_slug . '/')); ?>" class="awt-tool-link">
                            Use Tool
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Load More Button -->
        <div class="awt-load-more-container">
            <button class="awt-load-more-btn" id="awt-load-more">Load More</button>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="awt-faq-section">
        <div class="awt-section-header">
            <h2 class="awt-section-title">FAQ: Frequently Asked Questions</h2>
        </div>
        
        <div class="awt-faq-grid">
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">What are free AI tools?</h3>
                <p class="awt-faq-answer">Free AI tools are web-based applications that use artificial intelligence to help you complete various tasks without any cost. These tools can assist with writing, coding, design, analysis, and more.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">Are the tools free to use?</h3>
                <p class="awt-faq-answer">Yes, all the tools listed here are completely free to use. You don't need to pay anything or provide credit card information to access these AI-powered tools.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">How to use free AI tools?</h3>
                <p class="awt-faq-answer">Simply click on any tool you want to use, fill in the required information or prompts, and the AI will generate the content for you. Most tools are designed to be user-friendly and require minimal input.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">Do I need to log in or provide an email to use the tools?</h3>
                <p class="awt-faq-answer">No, you don't need to create an account or provide any personal information to use these free AI tools. They are designed to be accessible immediately without any registration.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">Do I need ChatGPT account?</h3>
                <p class="awt-faq-answer">No, you don't need a ChatGPT account to use these tools. They are independent applications that use various AI models to provide their functionality.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">Are the tools AI-powered?</h3>
                <p class="awt-faq-answer">Yes, all these tools are powered by advanced AI models that can understand context, generate human-like text, and provide intelligent responses to your inputs.</p>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="awt-cta-section">
        <div class="awt-cta-content">
            <h2 class="awt-cta-title">Start Using AI Smarter</h2>
            <p class="awt-cta-description">
                Join 100,000+ professionals who already save money and speed up their workflow with Writingmate.
            </p>
            <a href="#" class="awt-cta-button-large">Get Started Now</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const filterButtons = document.querySelectorAll('.awt-filter-btn');
    const toolCards = document.querySelectorAll('.awt-tool-card');
    const loadMoreBtn = document.getElementById('awt-load-more');
    
    // Filter functionality
    filterButtons.forEach(button => {
        button.addEventListener('click', function() {
            const category = this.getAttribute('data-category');
            
            // Update active button
            filterButtons.forEach(btn => btn.classList.remove('awt-filter-btn-active'));
            this.classList.add('awt-filter-btn-active');
            
            // Filter tools
            toolCards.forEach(card => {
                const cardCategory = card.getAttribute('data-category');
                if (category === 'all' || cardCategory === category) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    });
    
    // Load more functionality (simplified)
    if (loadMoreBtn) {
        loadMoreBtn.addEventListener('click', function() {
            this.textContent = 'All tools loaded';
            this.disabled = true;
        });
    }
});
</script>
