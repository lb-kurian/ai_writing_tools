<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="ai-writing-tools-admin">
    <div class="awt-header">
        <h1><?php _e('Tools Management', 'ai-writing-tools'); ?></h1>
        <p><?php _e('Enable or disable individual AI writing tools', 'ai-writing-tools'); ?></p>
    </div>

    <div class="awt-tools-grid">
        <?php foreach ($available_tools as $tool_slug => $tool_data): ?>
            <div class="awt-card awt-tool-card">
                <div class="awt-tool-header">
                    <h3><?php echo esc_html($tool_data['name']); ?></h3>
                    <label class="awt-toggle">
                        <input 
                            type="checkbox" 
                            class="awt-toggle-tool" 
                            data-tool="<?php echo esc_attr($tool_slug); ?>"
                            <?php checked(in_array($tool_slug, $enabled_tools)); ?>
                        >
                        <span class="awt-toggle-slider"></span>
                    </label>
                </div>
                
                <p><?php echo esc_html($tool_data['description']); ?></p>
                
                <div class="awt-tool-meta">
                    <span class="awt-tool-category awt-category-<?php echo esc_attr($tool_data['category']); ?>">
                        <?php echo esc_html(ucfirst($tool_data['category'])); ?>
                    </span>
                    <span class="awt-tool-status">
                        <?php echo in_array($tool_slug, $enabled_tools) ? 
                            '<span class="awt-status-enabled">' . __('Enabled', 'ai-writing-tools') . '</span>' : 
                            '<span class="awt-status-disabled">' . __('Disabled', 'ai-writing-tools') . '</span>'; ?>
                    </span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
.awt-tools-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
}

.awt-tool-card {
    position: relative;
}

.awt-tool-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
}

.awt-tool-header h3 {
    margin: 0;
    font-size: 1.25rem;
}

.awt-toggle {
    position: relative;
    display: inline-block;
    width: 50px;
    height: 24px;
}

.awt-toggle input {
    opacity: 0;
    width: 0;
    height: 0;
}

.awt-toggle-slider {
    position: absolute;
    cursor: pointer;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-color: #ccc;
    transition: .4s;
    border-radius: 24px;
}

.awt-toggle-slider:before {
    position: absolute;
    content: "";
    height: 18px;
    width: 18px;
    left: 3px;
    bottom: 3px;
    background-color: white;
    transition: .4s;
    border-radius: 50%;
}

.awt-toggle input:checked + .awt-toggle-slider {
    background-color: var(--awt-accent);
}

.awt-toggle input:checked + .awt-toggle-slider:before {
    transform: translateX(26px);
}

.awt-tool-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 1rem;
    padding-top: 1rem;
    border-top: 1px solid var(--awt-border);
}

.awt-tool-category {
    padding: 0.25rem 0.75rem;
    border-radius: calc(var(--awt-radius) - 2px);
    font-size: 0.75rem;
    font-weight: 500;
    text-transform: uppercase;
}

.awt-category-content { background: #dbeafe; color: #1e40af; }
.awt-category-business { background: #dcfce7; color: #166534; }
.awt-category-social { background: #fef3c7; color: #d97706; }
.awt-category-ecommerce { background: #fce7f3; color: #be185d; }
.awt-category-seo { background: #e0e7ff; color: #4338ca; }
.awt-category-editing { background: #f3e8ff; color: #7c3aed; }

.awt-status-enabled {
    color: #166534;
    font-weight: 500;
}

.awt-status-disabled {
    color: #dc2626;
    font-weight: 500;
}
</style>
