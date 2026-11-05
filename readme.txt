=== SaykoAI Companion ===
Contributors: hamidsafari1996
Tags: template-engine, custom-post-type, ajax-chat, ai-integration
Requires at least: 6.5
Tested up to: 7.1
Stable tag: 1.0.0
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advanced template engine and chat system for WordPress with custom post types, AJAX handling, and AI integration.

== Description ==

SaykoAI Companion is a WordPress plugin that provides an advanced template system, custom post types (like saykoai_chat and saykoai_template), real-time AJAX chat management, and integration with AI prompts and models. Ideal for AI chat sites, prompt-to-text workflows, and dynamic layouts with the SaykoAI theme.

Key features:
- Custom post types for chats and templates
- Secure AJAX handlers for chat creation, messaging, and management
- Template post type and drivers that load header, footer, sidebar, layout, and single templates stored as Gutenberg content
- The SaykoAI theme places those templates in the matching theme locations
- Meta fields and Customizer integration for layout customization
- Private per-user chat visibility and history persistence
- Optional starter sites catalog from saykoai.site, loaded only after admin consent. Demo plugins are installed from WordPress.org.

== Installation ==

1. Upload the `saykoai-companion` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Configure settings in SaykoAI Companion → Settings in your WordPress dashboard (API keys, layouts, etc.)
4. Open SaykoAI Companion in the dashboard to manage templates and starter sites

== Frequently Asked Questions ==

= How do I configure AI API keys? =

Go to SaykoAI Companion → Settings in your WordPress dashboard and enter your API details.

= Are chats private? =

Yes, chats are tied to the logged-in user and only visible to the owner (admins can edit).

= Does it work with any theme? =

No. SaykoAI Companion is built for the SaykoAI theme and adds its enhancements only when that theme is installed and active.

= Where is the source code? =

Unminified admin JavaScript and CSS live in `resources/admin/`. The compiled files in `assets/admin/` are built with Vite (`npm run build`). Source and build tools are also at https://github.com/hamidsafari1996/saykoai-companion

= How do starter sites work? =

Opening Starter Sites does not contact a remote server until you agree to load the catalog from saykoai.site. Importing a demo downloads content from that service. Required plugins are installed from WordPress.org only.

== Changelog ==

= 1.0.0 =
* Initial stable release
* Custom post types: saykoai_chat and saykoai_template
* AJAX handlers for chat creation, messaging, deletion, and stats
* Template loader with fallback single template
* Secure nonce verification and input sanitization
* Driver system for headers, footers, sidebars, and layouts

== Upgrade Notice ==

= 1.0.0 =
First stable version. No special upgrade steps needed.