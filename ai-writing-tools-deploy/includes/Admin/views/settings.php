<?php
if (!defined('ABSPATH')) {
    exit;
}

$available_models = [
    'google/gemini-2.5-pro-exp-03-25:free' => 'Gemini 2.5 Pro (Free)',
    'deepseek/deepseek-r1-distill-llama-70b:free' => 'DeepSeek R1 Distill (Free)',
    'qwen/qwen2.5-vl-72b-instruct:free' => 'Qwen 2.5 VL (Free)',
    'cognitivecomputations/dolphin3.0-mistral-24b:free' => 'Dolphin 3.0 Mistral (Free)'
];

$available_roles = [
    'administrator' => __('Administrator', 'ai-writing-tools'),
    'editor' => __('Editor', 'ai-writing-tools'),
    'author' => __('Author', 'ai-writing-tools'),
    'contributor' => __('Contributor', 'ai-writing-tools'),
    'subscriber' => __('Subscriber', 'ai-writing-tools')
];
?>

<div class="ai-writing-tools-admin">
    <div class="awt-header">
        <h1><?php _e('AI Writing Tools Settings', 'ai-writing-tools'); ?></h1>
        <p><?php _e('Configure your AI writing tools plugin settings', 'ai-writing-tools'); ?></p>
    </div>

    <form id="awt-settings-form" class="awt-card">
        <h3><?php _e('API Configuration', 'ai-writing-tools'); ?></h3>
        
        <div class="awt-form-group">
            <label for="awt_api_key" class="awt-label">
                <?php _e('OpenRouter API Key', 'ai-writing-tools'); ?>
                <span style="color: #dc2626;">*</span>
            </label>
            <input 
                type="password" 
                id="awt_api_key" 
                name="ai_writing_tools_api_key" 
                value="<?php echo esc_attr($api_key); ?>" 
                class="awt-input"
                placeholder="<?php _e('Enter your OpenRouter API key', 'ai-writing-tools'); ?>"
                required
            >
            <p class="description">
                <?php printf(
                    __('Get your API key from %s', 'ai-writing-tools'),
                    '<a href="https://openrouter.ai/keys" target="_blank">OpenRouter.ai</a>'
                ); ?>
            </p>
        </div>

        <div class="awt-form-group">
            <label for="awt_default_model" class="awt-label">
                <?php _e('Default Model', 'ai-writing-tools'); ?>
            </label>
            <select id="awt_default_model" name="ai_writing_tools_default_model" class="awt-input awt-select">
                <?php foreach ($available_models as $model_id => $model_name): ?>
                    <option value="<?php echo esc_attr($model_id); ?>" <?php selected($default_model, $model_id); ?>>
                        <?php echo esc_html($model_name); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="awt-grid" style="grid-template-columns: 1fr 1fr;">
            <div class="awt-form-group">
                <label for="awt_max_tokens" class="awt-label">
                    <?php _e('Max Tokens', 'ai-writing-tools'); ?>
                </label>
                <input 
                    type="number" 
                    id="awt_max_tokens" 
                    name="ai_writing_tools_max_tokens" 
                    value="<?php echo esc_attr($max_tokens); ?>" 
                    class="awt-input"
                    min="100"
                    max="8000"
                    step="100"
                >
            </div>

            <div class="awt-form-group">
                <label for="awt_temperature" class="awt-label">
                    <?php _e('Temperature', 'ai-writing-tools'); ?>
                </label>
                <input 
                    type="number" 
                    id="awt_temperature" 
                    name="ai_writing_tools_temperature" 
                    value="<?php echo esc_attr($temperature); ?>" 
                    class="awt-input"
                    min="0"
                    max="2"
                    step="0.1"
                >
            </div>
        </div>

        <div class="awt-form-group">
            <label for="awt_rate_limit" class="awt-label">
                <?php _e('Rate Limit (requests per hour)', 'ai-writing-tools'); ?>
            </label>
            <input 
                type="number" 
                id="awt_rate_limit" 
                name="ai_writing_tools_rate_limit" 
                value="<?php echo esc_attr($rate_limit); ?>" 
                class="awt-input"
                min="10"
                max="1000"
            >
        </div>

        <h3><?php _e('User Access', 'ai-writing-tools'); ?></h3>
        
        <div class="awt-form-group">
            <label class="awt-label">
                <?php _e('Allowed User Roles', 'ai-writing-tools'); ?>
            </label>
            <div class="awt-checkbox-group">
                <?php foreach ($available_roles as $role_key => $role_name): ?>
                    <label class="awt-checkbox-label">
                        <input 
                            type="checkbox" 
                            name="ai_writing_tools_user_roles[]" 
                            value="<?php echo esc_attr($role_key); ?>"
                            <?php checked(in_array($role_key, $user_roles)); ?>
                        >
                        <?php echo esc_html($role_name); ?>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="awt-form-actions">
            <button type="submit" class="awt-button">
                <?php _e('Save Settings', 'ai-writing-tools'); ?>
            </button>
            <button type="button" id="awt-test-api" class="awt-button awt-button-secondary">
                <?php _e('Test API Connection', 'ai-writing-tools'); ?>
            </button>
        </div>
    </form>
</div>

<style>
.awt-checkbox-group {
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
    margin-top: 0.5rem;
}

.awt-checkbox-label {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-weight: normal;
    cursor: pointer;
}

.awt-checkbox-label input[type="checkbox"] {
    width: auto;
    margin: 0;
}

.awt-form-actions {
    display: flex;
    gap: 1rem;
    margin-top: 2rem;
    padding-top: 2rem;
    border-top: 1px solid var(--awt-border);
}

.description {
    font-size: 0.875rem;
    color: var(--awt-muted-foreground);
    margin-top: 0.25rem;
}

.description a {
    color: var(--awt-accent);
    text-decoration: none;
}

.description a:hover {
    text-decoration: underline;
}
</style>
