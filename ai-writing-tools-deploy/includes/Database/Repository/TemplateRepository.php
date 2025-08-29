<?php
namespace AIWritingTools\Database\Repository;

use AIWritingTools\Database\DatabaseManager;

/**
 * Template Repository - Handles template-related database operations
 */
class TemplateRepository {
    
    private $db_manager;
    
    public function __construct(DatabaseManager $db_manager) {
        $this->db_manager = $db_manager;
    }
    
    public function create_template($user_id, $name, $tool_name, $content, $is_public = false) {
        // Validate template name uniqueness for user
        if ($this->template_exists($user_id, $name, $tool_name)) {
            return new \WP_Error('template_exists', 'A template with this name already exists for this tool.');
        }
        
        $result = $this->db_manager->save_template($user_id, $name, $tool_name, $content, $is_public);
        
        if ($result) {
            return $this->db_manager->wpdb->insert_id;
        }
        
        return new \WP_Error('save_failed', 'Failed to save template.');
    }
    
    public function get_user_templates($user_id, $tool_name = null) {
        return $this->db_manager->get_user_templates($user_id, $tool_name);
    }
    
    public function get_public_templates($tool_name = null, $limit = 20) {
        return $this->db_manager->get_public_templates($tool_name, $limit);
    }
    
    public function get_template_by_id($template_id, $user_id = null) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_writing_tools_templates';
        
        $where_clause = "WHERE id = %d";
        $params = [$template_id];
        
        // If user_id is provided, ensure user owns the template or it's public
        if ($user_id) {
            $where_clause .= " AND (user_id = %d OR is_public = 1)";
            $params[] = $user_id;
        }
        
        $sql = $wpdb->prepare("SELECT * FROM $table_name $where_clause", ...$params);
        
        return $wpdb->get_row($sql);
    }
    
    public function update_template($template_id, $user_id, $data) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_writing_tools_templates';
        
        // Ensure user owns the template
        $template = $this->get_template_by_id($template_id, $user_id);
        if (!$template || $template->user_id != $user_id) {
            return new \WP_Error('unauthorized', 'You do not have permission to update this template.');
        }
        
        $update_data = [];
        $format = [];
        
        if (isset($data['template_name'])) {
            $update_data['template_name'] = $data['template_name'];
            $format[] = '%s';
        }
        
        if (isset($data['template_content'])) {
            $update_data['template_content'] = $data['template_content'];
            $format[] = '%s';
        }
        
        if (isset($data['is_public'])) {
            $update_data['is_public'] = $data['is_public'] ? 1 : 0;
            $format[] = '%d';
        }
        
        if (empty($update_data)) {
            return new \WP_Error('no_data', 'No data provided for update.');
        }
        
        $result = $wpdb->update(
            $table_name,
            $update_data,
            ['id' => $template_id],
            $format,
            ['%d']
        );
        
        return $result !== false;
    }
    
    public function delete_template($template_id, $user_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_writing_tools_templates';
        
        // Ensure user owns the template
        $template = $this->get_template_by_id($template_id, $user_id);
        if (!$template || $template->user_id != $user_id) {
            return new \WP_Error('unauthorized', 'You do not have permission to delete this template.');
        }
        
        $result = $wpdb->delete(
            $table_name,
            ['id' => $template_id],
            ['%d']
        );
        
        return $result !== false;
    }
    
    public function increment_template_usage($template_id) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_writing_tools_templates';
        
        return $wpdb->query($wpdb->prepare(
            "UPDATE $table_name SET usage_count = usage_count + 1 WHERE id = %d",
            $template_id
        ));
    }
    
    private function template_exists($user_id, $name, $tool_name) {
        global $wpdb;
        $table_name = $wpdb->prefix . 'ai_writing_tools_templates';
        
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM $table_name WHERE user_id = %d AND template_name = %s AND tool_name = %s",
            $user_id, $name, $tool_name
        ));
        
        return $count > 0;
    }
}
