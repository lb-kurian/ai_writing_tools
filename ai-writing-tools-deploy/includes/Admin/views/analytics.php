<?php
if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="ai-writing-tools-admin">
    <div class="awt-header">
        <h1><?php _e('Analytics & Reports', 'ai-writing-tools'); ?></h1>
        <p><?php _e('Detailed analytics and usage reports for your AI writing tools', 'ai-writing-tools'); ?></p>
    </div>

    <div class="awt-grid">
        <div class="awt-card">
            <h3><?php _e('Top Performing Tools', 'ai-writing-tools'); ?></h3>
            <?php if (!empty($top_tools)): ?>
                <div class="awt-analytics-list">
                    <?php foreach ($top_tools as $index => $tool): ?>
                        <div class="awt-analytics-item">
                            <div class="awt-rank">#<?php echo $index + 1; ?></div>
                            <div class="awt-tool-info">
                                <strong><?php echo esc_html($tool->tool_name); ?></strong>
                                <div class="awt-tool-metrics">
                                    <span><?php echo esc_html($tool->usage_count); ?> uses</span>
                                    <span><?php echo esc_html($tool->unique_users); ?> users</span>
                                    <span><?php echo esc_html(number_format($tool->total_tokens)); ?> tokens</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p><?php _e('No analytics data available yet.', 'ai-writing-tools'); ?></p>
            <?php endif; ?>
        </div>

        <div class="awt-card">
            <h3><?php _e('Usage Trends (30 Days)', 'ai-writing-tools'); ?></h3>
            <canvas id="awt-trends-chart" width="400" height="300"></canvas>
        </div>

        <div class="awt-card">
            <h3><?php _e('Detailed Analytics', 'ai-writing-tools'); ?></h3>
            <?php if (!empty($analytics_data)): ?>
                <div class="awt-table-container">
                    <table class="awt-analytics-table">
                        <thead>
                            <tr>
                                <th><?php _e('Tool', 'ai-writing-tools'); ?></th>
                                <th><?php _e('Date', 'ai-writing-tools'); ?></th>
                                <th><?php _e('Uses', 'ai-writing-tools'); ?></th>
                                <th><?php _e('Tokens', 'ai-writing-tools'); ?></th>
                                <th><?php _e('Avg Time', 'ai-writing-tools'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach (array_slice($analytics_data, 0, 20) as $data): ?>
                                <tr>
                                    <td><?php echo esc_html($data->tool_name); ?></td>
                                    <td><?php echo esc_html(date('M j, Y', strtotime($data->usage_date))); ?></td>
                                    <td><?php echo esc_html($data->usage_count); ?></td>
                                    <td><?php echo esc_html(number_format($data->total_tokens)); ?></td>
                                    <td><?php echo esc_html(round($data->avg_time, 2)); ?>s</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p><?php _e('No detailed analytics available yet.', 'ai-writing-tools'); ?></p>
            <?php endif; ?>
        </div>
    </div>
</div>

<style>
.awt-analytics-list {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.awt-analytics-item {
    display: flex;
    align-items: center;
    gap: 1rem;
    padding: 1rem;
    background: var(--awt-muted);
    border-radius: calc(var(--awt-radius) - 2px);
    border: 1px solid var(--awt-border);
}

.awt-rank {
    font-size: 1.5rem;
    font-weight: 700;
    color: var(--awt-accent);
    min-width: 40px;
}

.awt-tool-info {
    flex: 1;
}

.awt-tool-metrics {
    display: flex;
    gap: 1rem;
    margin-top: 0.25rem;
    font-size: 0.875rem;
    color: var(--awt-muted-foreground);
}

.awt-table-container {
    overflow-x: auto;
    margin-top: 1rem;
}

.awt-analytics-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 0.875rem;
}

.awt-analytics-table th,
.awt-analytics-table td {
    padding: 0.75rem;
    text-align: left;
    border-bottom: 1px solid var(--awt-border);
}

.awt-analytics-table th {
    background: var(--awt-muted);
    font-weight: 600;
    color: var(--awt-foreground);
}

.awt-analytics-table tr:hover {
    background: var(--awt-muted);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    if (typeof Chart !== 'undefined') {
        const ctx = document.getElementById('awt-trends-chart');
        if (ctx) {
            // Sample data - replace with actual PHP data
            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?php echo json_encode(array_slice(array_column($usage_trends, 'usage_date'), 0, 10)); ?>,
                    datasets: [{
                        label: 'Daily Usage',
                        data: <?php echo json_encode(array_slice(array_column($usage_trends, 'usage_count'), 0, 10)); ?>,
                        borderColor: '#6366f1',
                        backgroundColor: 'rgba(99, 102, 241, 0.1)',
                        tension: 0.4
                    }]
                },
                options: {
                    responsive: true,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        }
    }
});
</script>
