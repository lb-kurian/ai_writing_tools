# AI Writing Tools - WordPress Plugin

A comprehensive WordPress plugin that provides 23+ AI-powered writing tools, inspired by Writingmate.ai. This plugin offers a modern, responsive interface for various content creation and business writing tasks.

## 🚀 Features

- **23+ AI Tools**: From business planning to content creation
- **Modern UI/UX**: Clean, responsive design matching Writingmate.ai
- **Category Filtering**: Easy navigation through tool categories
- **Individual Tool Pages**: Dedicated pages for each tool with detailed descriptions
- **Shortcode Support**: Easy integration with any WordPress page/post
- **Docker Ready**: Complete local development environment

## 🛠️ Tools Included

### Business Tools
- Strategic Plan Generator
- Business Plan Generator
- SWOT Analysis Generator
- Financial Statement Generator
- Mission Statement Generator
- Vision Statement Generator

### Content Creation
- Blog Post Generator
- Article Writer
- Content Rewriter
- Email Writer
- Social Media Post Generator

### SEO & Marketing
- SEO Meta Description Generator
- Keyword Research Assistant
- Marketing Copy Generator
- Ad Copy Generator

### Academic & Professional
- Resume Builder
- Cover Letter Generator
- Academic Paper Writer
- Research Summary Generator

### Creative & Fun
- Story Generator
- Poem Generator
- Creative Writing Prompts
- Image Description Generator

## 📦 Installation

### Local Development (Docker)

1. **Clone the repository**
   ```bash
   git clone <your-repo-url>
   cd ai-writing-tools-plugin
   ```

2. **Start the Docker environment**
   ```bash
   docker-compose up -d
   ```

3. **Access WordPress**
   - URL: http://localhost:8081
   - Admin: http://localhost:8081/wp-admin
   - Default credentials: admin/admin

4. **Activate the plugin**
   - Go to WordPress Admin → Plugins
   - Activate "AI Writing Tools"

### Manual Installation

1. Upload the plugin folder to `/wp-content/plugins/`
2. Activate the plugin through the WordPress admin
3. Configure API settings in the plugin admin panel

## 🎯 Usage

### Shortcodes

**Display all tools:**
```
[ai_writing_tools]
```

**Display individual tool:**
```
[ai_writing_tool tool="strategic-plan-generator"]
```

### Available Tool Slugs

- `strategic-plan-generator`
- `business-plan-generator`
- `swot-analysis-generator`
- `financial-statement-generator`
- `mission-statement-generator`
- `vision-statement-generator`
- `blog-post-generator`
- `article-writer`
- `content-rewriter`
- `email-writer`
- `social-media-post-generator`
- `seo-meta-description-generator`
- `keyword-research-assistant`
- `marketing-copy-generator`
- `ad-copy-generator`
- `resume-builder`
- `cover-letter-generator`
- `academic-paper-writer`
- `research-summary-generator`
- `story-generator`
- `poem-generator`
- `creative-writing-prompts`
- `image-description-generator`

### URL Structure

- Main tools page: `/ai-tools/`
- Individual tool pages: `/tool-slug/` (e.g., `/strategic-plan-generator/`)

## 🏗️ Project Structure

```
ai-writing-tools-plugin/
├── ai-writing-tools.php          # Main plugin file
├── docker-compose.yml            # Docker configuration
├── assets/                       # Frontend assets
│   ├── css/
│   │   ├── admin-styles.css
│   │   └── frontend-styles.css
│   └── js/
│       ├── admin-scripts.js
│       └── frontend-scripts.js
├── includes/                     # Plugin core files
│   ├── Admin/                    # Admin interface
│   ├── API/                      # API services
│   ├── Core/                     # Core functionality
│   ├── Database/                 # Database management
│   └── Frontend/                 # Frontend interface
└── README.md                     # This file
```

## 🔧 Configuration

### API Settings

The plugin requires API configuration for AI services. Configure in WordPress Admin → AI Writing Tools → Settings.

### Customization

- **Styling**: Modify `assets/css/frontend-styles.css`
- **Tools**: Add/remove tools in `includes/Frontend/FrontendManager.php`
- **Categories**: Update categories in the same file
- **Routing**: Modify `includes/Frontend/RoutingManager.php`

## 🧪 Testing

### Local Testing

1. **Start the environment:**
   ```bash
   docker-compose up -d
   ```

2. **Test main tools page:**
   ```bash
   curl http://localhost:8081/ai-tools/
   ```

3. **Test individual tool:**
   ```bash
   curl http://localhost:8081/strategic-plan-generator/
   ```

4. **Test shortcodes:**
   - Create a test page with `[ai_writing_tools]`
   - Create a test page with `[ai_writing_tool tool="strategic-plan-generator"]`

### Browser Testing

- Main tools page: http://localhost:8081/ai-tools/
- Individual tools: http://localhost:8081/[tool-slug]/
- WordPress admin: http://localhost:8081/wp-admin

## 🚀 Deployment

### Production Deployment

1. **Prepare the plugin:**
   ```bash
   # Remove development files
   rm -rf .git
   rm docker-compose.yml
   rm page-ai-tools.php
   ```

2. **Upload to WordPress:**
   - Zip the plugin folder
   - Upload via WordPress Admin → Plugins → Add New → Upload Plugin
   - Or upload to `/wp-content/plugins/` via FTP

3. **Configure production settings:**
   - Update API endpoints
   - Configure security settings
   - Set up proper caching

### Docker Production

```bash
# Build production image
docker build -t ai-writing-tools .

# Run in production
docker run -d -p 80:80 ai-writing-tools
```

## 🔒 Security

- Input validation and sanitization
- CSRF protection
- Rate limiting
- Secure API communication
- WordPress security best practices

## 📝 Changelog

### Version 1.0.0
- Initial release
- 23 AI writing tools
- Modern UI/UX design
- Shortcode support
- Docker development environment

## 🤝 Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## 📄 License

This project is licensed under the GPL v2 or later.

## 🆘 Support

For support and questions:
- Create an issue on GitHub
- Check the documentation
- Review WordPress plugin guidelines

## 🙏 Acknowledgments

- Inspired by Writingmate.ai
- Built with WordPress best practices
- Modern web technologies and design patterns
# ai_wtring_tool
