<?php

namespace SaykoAI\Companion\Services;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class TemplateLoaderService
{
    public function init(): void
    {
        add_filter('template_include', [$this, 'maybeLoadChatTemplate']);
        add_action('wp_head', [$this, 'outputChatPageData']);
        add_action('template_redirect', [$this, 'restrictChatVisibility']);
    }

    /**
     * Load plugin single template for saykoai_chat if theme doesn't provide one
     */
    public function maybeLoadChatTemplate(string $template): string
    {
        if (!is_singular('saykoai_chat')) {
            return $template;
        }

        // If theme provides single-saykoai_chat.php, let WP use it
        $themeTemplate = locate_template(['single-saykoai_chat.php']);
        if ($themeTemplate) {
            return $themeTemplate;
        }

        // Fallback to plugin template
        $pluginTemplate = dirname(__DIR__, 1) . '/templates/single-saykoai_chat.php';
        if (file_exists($pluginTemplate)) {
            return $pluginTemplate;
        }

        return $template;
    }

    /**
     * Output inline JS data for single chat pages so frontend can render and persist history
     */
    public function outputChatPageData(): void
    {
        if (!is_singular('saykoai_chat')) {
            return;
        }

        $postId = get_the_ID();
        if (!$postId) {
            return;
        }

        $chatId = (string) get_post_meta($postId, 'chat_id', true);
        $messages = [];

        $post = get_post($postId);
        $isOwner = is_user_logged_in() && $post && ((int) $post->post_author === get_current_user_id());
        if ($isOwner) {
            $messagesJson = (string) get_post_meta($postId, 'messages', true);
            $decoded = json_decode($messagesJson, true);
            
            // Critical fix: Handle JSON decode failures and preserve content
            if (is_array($decoded)) {
                $messages = $decoded;
            } else if ($messagesJson !== '' && $messagesJson !== '[]' && $messagesJson !== 'null') {
                // JSON decode failed but we have data - try to recover
                // error_log("SaykoAI: Failed to decode messages JSON in TemplateLoaderService for post {$postId}. JSON length: " . strlen($messagesJson));
                
                // Try to fix common JSON corruption issues
                $fixedJson = $messagesJson;
                $fixedJson = preg_replace('/,\s*$/', '', $fixedJson); // Remove trailing comma
                $fixedJson = preg_replace('/,\s*\]/', ']', $fixedJson); // Fix trailing comma before ]
                $fixedJson = preg_replace('/,\s*\}/', '}', $fixedJson); // Fix trailing comma before }
                
                $decoded = json_decode($fixedJson, true);
                if (is_array($decoded)) {
                    $messages = $decoded;
                    // error_log("SaykoAI: Successfully recovered messages JSON in TemplateLoaderService for post {$postId}.");
                } else {
                    $messages = [];
                    // error_log("SaykoAI: JSON recovery failed in TemplateLoaderService for post {$postId}.");
                }
            } else {
                $messages = [];
            }
        } else {
            $messages = [];
        }

        // Build chat data structure for frontend scripts (saykoai-frontend + block view scripts).
        $chatData = [
            'postId' => $postId,
            'chatId' => $chatId,
            'messages' => $messages,
            'viewerIsOwner' => $isOwner,
        ];

        // Pass data to the main frontend script so it can expose window.saykoaiChat.
        if (wp_script_is('saykoai-frontend', 'enqueued') || wp_script_is('saykoai-frontend', 'registered')) {
            wp_localize_script('saykoai-frontend', 'saykoaiChat', $chatData);
        }
    }

    /**
     * Enforce per-user visibility for chats: 404 if not owner (except admins with edit_post)
     */
    public function restrictChatVisibility(): void
    {
        if (!is_singular('saykoai_chat')) {
            return;
        }

        $postId = get_the_ID();
        if (!$postId) {
            return;
        }

        $post = get_post($postId);
        $isOwner = is_user_logged_in() && $post && ((int) $post->post_author === get_current_user_id());
        $canEdit = current_user_can('edit_post', $postId);

        if (!$isOwner && !$canEdit) {
            status_header(404);
            nocache_headers();
            include get_404_template();
            exit;
        }
    }
}