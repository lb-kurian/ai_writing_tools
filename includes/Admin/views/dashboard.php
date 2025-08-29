<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="ai-writing-tools-admin">
    <div class="awt-header">
        <h1><?php _e('AI Writing Tools Dashboard', 'ai-writing-tools'); ?></h1>
        <p><?php _e('Monitor your AI writing tools usage and performance', 'ai-writing-tools'); ?></p>
    </div>

    <div class="awt-stats-grid">
        <div class="awt-stat-card">
            <span class="awt-stat-number" data-stat="total_usage"><?php echo esc_html($stats['total_usage']); ?></span>
            <span class="awt-stat-label"><?php _e('Total Usage (30 days)', 'ai-writing-tools'); ?></span>
        </div>
        
        <div class="awt-stat-card">
            <span class="awt-stat-number" data-stat="total_tokens"><?php echo esc_html(number_format($stats['total_tokens'])); ?></span>
            <span class="awt-stat-label"><?php _e('Tokens Used', 'ai-writing-tools'); ?></span>
        </div>
        
        <div class="awt-stat-card">
            <span class="awt-stat-number" data-stat="active_users"><?php echo esc_html($stats['active_users']); ?></span>
            <span class="awt-stat-label"><?php _e('Active Users (7 days)', 'ai-writing-tools'); ?></span>
        </div>
        
        <div class="awt-stat-card">
            <span class="awt-stat-number" data-stat="total_templates"><?php echo esc_html($stats['total_templates']); ?></span>
            <span class="awt-stat-label"><?php _e('Total Templates', 'ai-writing-tools'); ?></span>
        </div>
        
        <div class="awt-stat-card">
            <span class="awt-stat-number" data-stat="avg_processing_time"><?php echo esc_html($stats['avg_processing_time']); ?>s</span>
            <span class="awt-stat-label"><?php _e('Avg Processing Time', 'ai-writing-tools'); ?></span>
        </div>
    </div>

    <div class="awt-grid">
        <div class="awt-card">
            <h3><?php _e('Recent Usage', 'ai-writing-tools'); ?></h3>
            <?php if (!empty($recent_usage)): ?>
                <div class="awt-usage-list">
                    <?php foreach ($recent_usage as $usage): ?>
                        <div class="awt-usage-item">
                            <strong><?php echo esc_html($usage->tool_name); ?></strong>
                            <span><?php echo esc_html($usage->usage_count); ?> uses</span>
                            <span><?php echo esc_html(number_format($usage->total_tokens)); ?> tokens</span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p><?php _e('No usage data available for the last 7 days.', 'ai-writing-tools'); ?></p>
            <?php endif; ?>
        </div>

        <div class="awt-card">
            <h3><?php _e('Popular Tools', 'ai-writing-tools'); ?></h3>
            <?php if (!empty($popular_tools)): ?>
                <div class="awt-tools-list">
                    <?php foreach ($popular_tools as $tool): ?>
                        <div class="awt-tool-item">
                            <strong><?php echo esc_html($tool->tool_name); ?></strong>
                            <div class="awt-tool-stats">
                                <span><?php echo esc_html($tool->usage_count); ?> uses</span>
                                <span><?php echo esc_html($tool->unique_users); ?> users</span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p><?php _e('No popular tools data available.', 'ai-writing-tools'); ?></p>
            <?php endif; ?>
        </div>

        <div class="awt-card">
            <h3><?php _e('Usage Chart', 'ai-writing-tools'); ?></h3>
            <canvas id="awt-usage-chart" width="400" height="200"></canvas>
        </div>

        <div class="awt-card">
            <h3><?php _e('Quick Actions', 'ai-writing-tools'); ?></h3>
            <div class="awt-quick-actions">
                <a href="<?php echo admin_url('admin.php?page=ai-writing-tools-settings'); ?>" class="awt-button">
                    <?php _e('Settings', 'ai-writing-tools'); ?>
                </a>
                <a href="<?php echo admin_url('admin.php?page=ai-writing-tools-tools'); ?>" class="awt-button awt-button-secondary">
                    <?php _e('Manage Tools', 'ai-writing-tools'); ?>
                </a>
                <button id="awt-refresh-stats" class="awt-button awt-button-secondary">
                    <?php _e('Refresh Stats', 'ai-writing-tools'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<style>
.awt-usage-list, .awt-tools-list {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}

.awt-usage-item, .awt-tool-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 0.75rem;
    background: var(--awt-muted);
    border-radius: calc(var(--awt-radius) - 2px);
    border: 1px solid var(--awt-border);
}

.awt-tool-stats {
    display: flex;
    gap: 1rem;
    font-size: 0.875rem;
    color: var(--awt-muted-foreground);
}

.awt-quick-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 0.75rem;
}

.awt-quick-actions .awt-button {
    flex: 1;
    min-width: 120px;
    text-align: center;
}
</style>
