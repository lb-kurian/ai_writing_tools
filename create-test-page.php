<?php
// Create Test Page Script
// This script will create a test page with the AI Writing Tools shortcode

// Load WordPress
require_once('wp-config.php');

// Check if test page already exists
$existing_page = get_page_by_title('AI Writing Tools Demo');

if (!$existing_page) {
    // Create a new page
    $page_data = array(
        'post_title'    => 'AI Writing Tools Demo',
        'post_content'  => '[ai_writing_tools]',
        'post_status'   => 'publish',
        'post_type'     => 'page',
        'post_name'     => 'ai-writing-tools-demo'
    );
    
    $page_id = wp_insert_post($page_data);
    
    if ($page_id) {
        echo "✅ Test page created successfully!\n";
        echo "📄 Page ID: $page_id\n";
        echo "🔗 URL: http://localhost:8081/ai-writing-tools-demo/\n";
    } else {
        echo "❌ Failed to create test page\n";
    }
} else {
    echo "✅ Test page already exists!\n";
    echo "🔗 URL: http://localhost:8081/ai-writing-tools-demo/\n";
}

// Create individual tool test page
$individual_page = get_page_by_title('Strategic Plan Generator Demo');

if (!$individual_page) {
    $individual_page_data = array(
        'post_title'    => 'Strategic Plan Generator Demo',
        'post_content'  => '[ai_writing_tool tool="strategic-plan-generator"]',
        'post_status'   => 'publish',
        'post_type'     => 'page',
        'post_name'     => 'strategic-plan-generator-demo'
    );
    
    $individual_page_id = wp_insert_post($individual_page_data);
    
    if ($individual_page_id) {
        echo "✅ Individual tool page created successfully!\n";
        echo "📄 Page ID: $individual_page_id\n";
        echo "🔗 URL: http://localhost:8081/strategic-plan-generator-demo/\n";
    } else {
        echo "❌ Failed to create individual tool page\n";
    }
} else {
    echo "✅ Individual tool page already exists!\n";
    echo "🔗 URL: http://localhost:8081/strategic-plan-generator-demo/\n";
}

echo "\n🎉 Test pages created! You can now visit:\n";
echo "1. All Tools: http://localhost:8081/ai-writing-tools-demo/\n";
echo "2. Single Tool: http://localhost:8081/strategic-plan-generator-demo/\n";
echo "3. Homepage: http://localhost:8081/\n";
?>
