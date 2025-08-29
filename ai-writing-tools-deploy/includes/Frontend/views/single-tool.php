<?php
if (!defined('ABSPATH')) {
    exit;
}

$tool_data = $available_tools[$tool_slug] ?? null;
if (!$tool_data) {
    wp_die('Tool not found');
}
?>

<div class="ai-writing-tools-single">
    <!-- Hero Section -->
    <div class="awt-single-hero">
        <div class="awt-single-hero-content">
            <h1 class="awt-single-title"><?php echo esc_html($tool_data['name']); ?></h1>
            <p class="awt-single-description">
                <?php echo esc_html($tool_data['description']); ?>
            </p>
        </div>
    </div>

    <!-- How It Works Section -->
    <div class="awt-how-it-works">
        <div class="awt-section-header">
            <h2 class="awt-section-title">How the Tool Works</h2>
        </div>
        
        <div class="awt-steps-grid">
            <div class="awt-step">
                <div class="awt-step-number">1</div>
                <h3 class="awt-step-title">Enter details, vision & mission statements</h3>
                <p class="awt-step-description">Start by providing your company information and core business objectives.</p>
            </div>
            
            <div class="awt-step">
                <div class="awt-step-number">2</div>
                <h3 class="awt-step-title">Complete SWOT analysis and strategic goals</h3>
                <p class="awt-step-description">Define your strengths, weaknesses, opportunities, and threats.</p>
            </div>
            
            <div class="awt-step">
                <div class="awt-step-number">3</div>
                <h3 class="awt-step-title">Generate your strategic blueprint</h3>
                <p class="awt-step-description">Get a comprehensive strategic plan tailored to your business needs.</p>
            </div>
        </div>
    </div>

    <!-- Tool Form Section -->
    <div class="awt-tool-form-section">
        <div class="awt-form-container">
            <form class="awt-tool-form" id="awt-tool-form">
                <div class="awt-form-grid">
                    <!-- Company Information -->
                    <div class="awt-form-group">
                        <label for="company_name">Company/Project Name</label>
                        <input type="text" id="company_name" name="company_name" placeholder="e.g., Acme Robotics" required>
                    </div>
                    
                    <div class="awt-form-group">
                        <label for="industry">Industry/Market</label>
                        <select id="industry" name="industry" required>
                            <option value="">Select Industry</option>
                            <option value="technology">Technology</option>
                            <option value="healthcare">Healthcare</option>
                            <option value="finance">Finance</option>
                            <option value="education">Education</option>
                            <option value="retail">Retail</option>
                            <option value="manufacturing">Manufacturing</option>
                            <option value="automation">Automation & AI</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    
                    <!-- Vision & Mission -->
                    <div class="awt-form-group awt-full-width">
                        <label for="vision">Vision Statement</label>
                        <textarea id="vision" name="vision" rows="3" placeholder="Where do you want the organization to be in 5 years?" required></textarea>
                    </div>
                    
                    <div class="awt-form-group awt-full-width">
                        <label for="mission">Mission Statement</label>
                        <textarea id="mission" name="mission" rows="3" placeholder="What's your core purpose right now?" required></textarea>
                    </div>
                    
                    <!-- Strategic Goals -->
                    <div class="awt-form-group awt-full-width">
                        <label for="strategic_goals">Strategic Goals</label>
                        <textarea id="strategic_goals" name="strategic_goals" rows="3" placeholder="e.g., Increase market share, Enhance product reliability" required></textarea>
                    </div>
                    
                    <!-- SWOT Analysis -->
                    <div class="awt-form-group">
                        <label for="strengths">Strengths</label>
                        <textarea id="strengths" name="strengths" rows="3" placeholder="e.g., Strong brand recognition and in-house R&D capabilities" required></textarea>
                    </div>
                    
                    <div class="awt-form-group">
                        <label for="weaknesses">Weaknesses</label>
                        <textarea id="weaknesses" name="weaknesses" rows="3" placeholder="e.g., High operational costs and limited distribution channels" required></textarea>
                    </div>
                    
                    <div class="awt-form-group">
                        <label for="opportunities">Opportunities</label>
                        <textarea id="opportunities" name="opportunities" rows="3" placeholder="e.g., Emerging markets and new technology adoption" required></textarea>
                    </div>
                    
                    <div class="awt-form-group">
                        <label for="threats">Threats</label>
                        <textarea id="threats" name="threats" rows="3" placeholder="e.g., Regulatory changes and new competitors entering the market" required></textarea>
                    </div>
                    
                    <!-- Plan Type -->
                    <div class="awt-form-group awt-full-width">
                        <label for="plan_type">Plan Type</label>
                        <select id="plan_type" name="plan_type" required>
                            <option value="">Select Plan Type</option>
                            <option value="detailed">Detailed - Comprehensive analysis with extensive sections</option>
                            <option value="concise">Concise - Streamlined version focusing on key elements</option>
                            <option value="one-page">One-Page - Executive summary format</option>
                            <option value="creative">Creative - Innovative presentation style</option>
                        </select>
                    </div>
                </div>
                
                <div class="awt-form-actions">
                    <button type="submit" class="awt-generate-btn">
                        <span class="awt-btn-text">Generate Strategic Plan</span>
                        <span class="awt-btn-loading" style="display: none;">Generating...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Result Section -->
    <div class="awt-result-section" id="awt-result-section" style="display: none;">
        <div class="awt-result-container">
            <div class="awt-result-header">
                <h2 class="awt-result-title">Your Strategic Plan</h2>
                <div class="awt-result-actions">
                    <button class="awt-copy-btn" onclick="copyToClipboard()">Copy</button>
                    <button class="awt-download-btn" onclick="downloadPlan()">Download</button>
                </div>
            </div>
            <div class="awt-result-content" id="awt-result-content"></div>
        </div>
    </div>

    <!-- Overview Section -->
    <div class="awt-overview-section">
        <div class="awt-section-header">
            <h2 class="awt-section-title">Overview</h2>
        </div>
        <div class="awt-overview-content">
            <p>Making a comprehensive strategic plan typically requires weeks of research, analysis, and documentation. This strategic plan generator makes the entire process faster as it turns your business inputs into structured, actionable strategic documents. So whether you're developing a product launch strategy or need a complete business model generation strategy, the tool will do that complex framework automatically and give you a strategic plan that was done by AI, but can be used by humans.</p>
            <p>This strategic plan generator mixes proven planning methodologies with speed and technologies of AI. It lets you create comprehensive strategic documents in minutes rather than weeks. Turn vague business ideas into actionable strategies.</p>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="awt-faq-section">
        <div class="awt-section-header">
            <h2 class="awt-section-title">Frequently Asked Questions</h2>
        </div>
        
        <div class="awt-faq-grid">
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">What is a strategic plan?</h3>
                <p class="awt-faq-answer">A strategic plan is a comprehensive document that outlines an organization's long-term goals, strategies, and action plans to achieve those goals. It serves as a roadmap for decision-making and resource allocation.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">How long does it take to generate a plan?</h3>
                <p class="awt-faq-answer">Our AI-powered tool generates comprehensive strategic plans in just a few minutes, saving you weeks of manual work and research.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">Can I customize the generated plan?</h3>
                <p class="awt-faq-answer">Yes, the generated plan is fully editable. You can modify any section to better fit your specific business needs and requirements.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">What industries does this work for?</h3>
                <p class="awt-faq-answer">This tool works for any industry or business type. Simply select your industry from the dropdown menu for tailored recommendations.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">Is the plan suitable for investors?</h3>
                <p class="awt-faq-answer">Yes, the generated strategic plans are professional and comprehensive enough to be shared with investors, stakeholders, or board members.</p>
            </div>
            
            <div class="awt-faq-item">
                <h3 class="awt-faq-question">How detailed should my SWOT analysis be?</h3>
                <p class="awt-faq-answer">Include 3-5 items per category for best results. Be specific about strengths and weaknesses while considering both immediate and long-term opportunities and threats.</p>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="awt-cta-section">
        <div class="awt-cta-content">
            <h2 class="awt-cta-title">Have you tried Writingmate?</h2>
            <p class="awt-cta-description">
                Access 200+ AI models – all in one platform.
            </p>
            <div class="awt-cta-buttons">
                <a href="#" class="awt-cta-button-primary">Try All-in-One AI For Free</a>
                <a href="#" class="awt-cta-button-secondary">Visit Homepage</a>
            </div>
            <div class="awt-cta-stats">
                <p><strong>2,241 users</strong> joined in the last 7 days</p>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('awt-tool-form');
    const resultSection = document.getElementById('awt-result-section');
    const resultContent = document.getElementById('awt-result-content');
    const generateBtn = document.querySelector('.awt-generate-btn');
    const btnText = document.querySelector('.awt-btn-text');
    const btnLoading = document.querySelector('.awt-btn-loading');
    
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        // Show loading state
        btnText.style.display = 'none';
        btnLoading.style.display = 'inline';
        generateBtn.disabled = true;
        
        // Simulate API call (replace with actual API call)
        setTimeout(function() {
            // Generate sample result
            const formData = new FormData(form);
            const companyName = formData.get('company_name') || 'Your Company';
            
            const sampleResult = `# Strategic Plan for ${companyName}

## Executive Summary
This strategic plan outlines the roadmap for ${companyName} to achieve its vision and mission through focused strategies and actionable initiatives.

## Vision Statement
${formData.get('vision') || 'To be a leading innovator in our industry'}

## Mission Statement
${formData.get('mission') || 'To deliver exceptional value to our customers'}

## Strategic Goals
${formData.get('strategic_goals') || 'Increase market share and enhance product reliability'}

## SWOT Analysis

### Strengths
${formData.get('strengths') || 'Strong brand recognition and in-house R&D capabilities'}

### Weaknesses
${formData.get('weaknesses') || 'High operational costs and limited distribution channels'}

### Opportunities
${formData.get('opportunities') || 'Emerging markets and new technology adoption'}

### Threats
${formData.get('threats') || 'Regulatory changes and new competitors entering the market'}

## Strategic Initiatives

### Year 1 Priorities
1. Market expansion into new territories
2. Product development and innovation
3. Operational efficiency improvements

### Year 2-3 Goals
1. Market leadership in key segments
2. International expansion
3. Technology platform development

## Implementation Timeline
- Q1: Strategy finalization and team alignment
- Q2: Pilot program launch
- Q3: Full-scale implementation
- Q4: Performance review and optimization

## Success Metrics
- Revenue growth targets
- Market share objectives
- Customer satisfaction scores
- Operational efficiency improvements

This strategic plan provides a comprehensive framework for ${companyName} to achieve sustainable growth and competitive advantage in the marketplace.`;

            // Display result
            resultContent.innerHTML = sampleResult.replace(/\n/g, '<br>');
            resultSection.style.display = 'block';
            
            // Reset button state
            btnText.style.display = 'inline';
            btnLoading.style.display = 'none';
            generateBtn.disabled = false;
            
            // Scroll to result
            resultSection.scrollIntoView({ behavior: 'smooth' });
        }, 2000);
    });
});

function copyToClipboard() {
    const resultContent = document.getElementById('awt-result-content');
    const text = resultContent.innerText;
    
    navigator.clipboard.writeText(text).then(function() {
        const btn = document.querySelector('.awt-copy-btn');
        const originalText = btn.textContent;
        btn.textContent = 'Copied!';
        setTimeout(() => {
            btn.textContent = originalText;
        }, 2000);
    });
}

function downloadPlan() {
    const resultContent = document.getElementById('awt-result-content');
    const text = resultContent.innerText;
    const blob = new Blob([text], { type: 'text/plain' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = 'strategic-plan.txt';
    a.click();
    window.URL.revokeObjectURL(url);
}
</script>
