=== SaykoAI Companion ===
Contributors: Hamid Safari
Tags: template-engine, gutenberg-blocks, custom-post-type, ajax-chat, ai-integration
Requires at least: 6.5
Tested up to: 7.1
Stable tag: 1.0.1
Requires PHP: 7.4
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Advanced template engine and chat system for WordPress with custom post types, AJAX handling, and AI integration.

== Description ==

SaykoAI Companion is a powerful WordPress plugin that provides an advanced template system, custom post types (like saykoai_chat and saykoai_template), real-time AJAX chat management, and seamless integration with AI prompts and models. Ideal for building interactive AI chat blocks, prompt-to-text/image features, and dynamic layouts.

Key features:
- Custom post types for chats and templates
- Secure AJAX handlers for chat creation, messaging, and management
- Template loading and driver system for headers, footers, sidebars, and singles
- Meta fields and Customizer integration for layout customization
- Private per-user chat visibility and history persistence

== Installation ==

1. Upload the `saykoai-companion` folder to the `/wp-content/plugins/` directory
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Configure settings in SaykoAI Companion → Settings in your WordPress dashboard (API keys, layouts, etc.)
4. Use the provided blocks and shortcodes in your pages/posts

== Frequently Asked Questions ==

= How do I configure AI API keys? =

Go to SaykoAI Companion → Settings in your WordPress dashboard and enter your API details.

= Are chats private? =

Yes, chats are tied to the logged-in user and only visible to the owner (admins can edit).

= Does it work with any theme? =

Yes, it uses fallback templates and settings, so it works with most themes. Full Site Editing themes are fully supported.

== Screenshots ==

1. Chat interface with message history
2. Settings panel for layout and appearance
3. Admin view of chat custom post type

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