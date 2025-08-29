#!/bin/bash

# AI Writing Tools Plugin - Deployment Script
# This script prepares the plugin for production deployment

echo "🚀 AI Writing Tools Plugin - Deployment Script"
echo "=============================================="

# Create deployment directory
DEPLOY_DIR="ai-writing-tools-deploy"
echo "📁 Creating deployment directory: $DEPLOY_DIR"
rm -rf $DEPLOY_DIR
mkdir $DEPLOY_DIR

# Copy plugin files (excluding development files)
echo "📋 Copying plugin files..."
cp -r ai-writing-tools.php $DEPLOY_DIR/
cp -r assets $DEPLOY_DIR/
cp -r includes $DEPLOY_DIR/
cp README.md $DEPLOY_DIR/

# Remove development files from deployment
echo "🧹 Cleaning development files..."
cd $DEPLOY_DIR
rm -f docker-compose.yml
rm -f page-ai-tools.php
rm -f deploy.sh
rm -f .gitignore

# Create production zip file
echo "📦 Creating production zip file..."
zip -r ../ai-writing-tools-v1.0.0.zip .

echo "✅ Deployment package created: ai-writing-tools-v1.0.0.zip"
echo ""
echo "📋 Next steps:"
echo "1. Upload ai-writing-tools-v1.0.0.zip to your WordPress site"
echo "2. Go to WordPress Admin → Plugins → Add New → Upload Plugin"
echo "3. Activate the plugin"
echo "4. Configure API settings in the plugin admin panel"
echo ""
echo "🌐 Test URLs after deployment:"
echo "- Main tools page: yoursite.com/ai-tools/"
echo "- Individual tool: yoursite.com/strategic-plan-generator/"
echo "- Shortcode: [ai_writing_tools] or [ai_writing_tool tool=\"strategic-plan-generator\"]"
