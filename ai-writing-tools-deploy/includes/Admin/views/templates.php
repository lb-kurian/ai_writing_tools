<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="ai-writing-tools-admin">
    <div class="awt-header">
        <h1><?php _e('Template Management', 'ai-writing-tools'); ?></h1>
        <p><?php _e('Manage public templates and user-generated content', 'ai-writing-tools'); ?></p>
    </div>

    <div class="awt-card">
        <div class="awt-templates-header">
            <h3><?php _e('Public Templates', 'ai-writing-tools'); ?></h3>
            <div class="awt-templates-actions">
                <select id="awt-filter-tool" class="awt-input awt-select">
                    <option value=""><?php _e('All Tools', 'ai-writing-tools'); ?></option>
                    <option value="blog-post-generator"><?php _e('Blog Post Generator', 'ai-writing-tools'); ?></option>
                    <option value="email-writer"><?php _e('Email Writer', 'ai-writing-tools'); ?></option>
                    <option value="social-media-captions"><?php _e('Social Media Captions', 'ai-writing-tools'); ?></option>
                </select>
            </div>
        </div>

        <?php if (!empty($public_templates)): ?>
            <div class="awt-templates-grid">
                <?php foreach ($public_templates as $template): ?>
                    <div class="awt-template-card" data-tool="<?php echo esc_attr($template->tool_name); ?>">
                        <div class="awt-template-header">
                            <h4><?php echo esc_html($template->template_name); ?></h4>
                            <div class="awt-template-actions">
                                <button class="awt-button-icon awt-edit-template" data-id="<?php echo esc_attr($template->id); ?>" title="<?php _e('Edit', 'ai-writing-tools'); ?>">
                                    ✏️
                                </button>
                                <button class="awt-button-icon awt-delete-template" data-id="<?php echo esc_attr($template->id); ?>" title="<?php _e('Delete', 'ai-writing-tools'); ?>">
                                    🗑️
                                </button>
                            </div>
                        </div>
                        
                        <div class="awt-template-content">
                            <?php echo esc_html(wp_trim_words($template->template_content, 20)); ?>
                        </div>
                        
                        <div class="awt-template-meta">
                            <span class="awt-template-tool"><?php echo esc_html($template->tool_name); ?></span>
                            <span class="awt-template-usage"><?php echo esc_html($template->usage_count); ?> uses</span>
                            <span class="awt-template-date"><?php echo esc_html(date('M j, Y', strtotime($template->created_at))); ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="awt-empty-state">
                <h4><?php _e('No Public Templates', 'ai-writing-tools'); ?></h4>
                <p><?php _e('No public templates have been created yet. Templates will appear here when users make them public.', 'ai-writing-tools'); ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<style>
.awt-templates-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid var(--awt-border);
}

.awt-templates-actions {
    display: flex;
    gap: 1rem;
    align-items: center;
}

.awt-templates-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 1.5rem;
}

.awt-template-card {
    background: var(--awt-muted);
    border: 1px solid var(--awt-border);
    border-radius: var(--awt-radius);
    padding: 1.5rem;
    transition: all 0.2s ease;
}

.awt-template-card:hover {
    border-color: var(--awt-accent);
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.1);
}

.awt-template-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 1rem;
}

.awt-template-header h4 {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 600;
    color: var(--awt-foreground);
}

.awt-template-actions {
    display: flex;
    gap: 0.5rem;
}

.awt-button-icon {
    background: none;
    border: 1px solid var(--awt-border);
    border-radius: calc(var(--awt-radius) - 2px);
    padding: 0.5rem;
    cursor: pointer;
    transition: all 0.2s ease;
    font-size: 0.875rem;
}

.awt-button-icon:hover {
    background: var(--awt-accent);
    border-color: var(--awt-accent);
}

.awt-template-content {
    color: var(--awt-muted-foreground);
    line-height: 1.5;
    margin-bottom: 1rem;
    font-size: 0.9rem;
}

.awt-template-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.75rem;
    color: var(--awt-muted-foreground);
    padding-top: 1rem;
    border-top: 1px solid var(--awt-border);
}

.awt-template-tool {
    background: var(--awt-accent);
    color: var(--awt-accent-foreground);
    padding: 0.25rem 0.5rem;
    border-radius: calc(var(--awt-radius) - 4px);
    font-weight: 500;
}

.awt-empty-state {
    text-align: center;
    padding: 3rem;
    color: var(--awt-muted-foreground);
}

.awt-empty-state h4 {
    color: var(--awt-foreground);
    margin-bottom: 0.5rem;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Filter templates by tool
    const filterSelect = document.getElementById('awt-filter-tool');
    if (filterSelect) {
        filterSelect.addEventListener('change', function() {
            const selectedTool = this.value;
            const templateCards = document.querySelectorAll('.awt-template-card');
            
            templateCards.forEach(card => {
                const cardTool = card.getAttribute('data-tool');
                if (!selectedTool || cardTool === selectedTool) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        });
    }
    
    // Delete template functionality
    document.addEventListener('click', function(e) {
        if (e.target.classList.contains('awt-delete-template')) {
            const templateId = e.target.getAttribute('data-id');
            
            if (confirm('<?php _e('Are you sure you want to delete this template?', 'ai-writing-tools'); ?>')) {
                // AJAX call to delete template
                jQuery.post(ajaxurl, {
                    action: 'awt_delete_template',
                    nonce: awtAdmin.nonce,
                    template_id: templateId
                }, function(response) {
                    if (response.success) {
                        e.target.closest('.awt-template-card').remove();
                    } else {
                        alert(response.data.message);
                    }
                });
            }
        }
    });
});
</script>
