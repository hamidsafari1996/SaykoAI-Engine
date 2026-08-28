<?php

namespace SaykoAI\Companion\Chat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Chat Template Loader
 * 
 * Handles template loading and visibility restrictions for chat pages
 */
class ChatTemplateLoader
{
    /**
     * Post type slug
     */
    const POST_TYPE = 'saykoai_chat';

    /**
     * Initialize template loader
     *
     * @return void
     */
    public function init(): void
    {
        add_filter('template_include', [$this, 'maybeLoadChatTemplate']);
        add_action('wp_head', [$this, 'outputChatPageData']);
        add_action('template_redirect', [$this, 'restrictChatVisibility']);
    }

    /**
     * Load plugin single template for saykoai_chat if theme doesn't provide one
     *
     * @param string $template Template path
     * @return string Template path
     */
    public function maybeLoadChatTemplate(string $template): string
    {
        if (!is_singular(self::POST_TYPE)) {
            return $template;
        }

        // If theme provides single-saykoai_chat.php, let WP use it
        $themeTemplate = locate_template(['single-saykoai_chat.php']);
        if ($themeTemplate) {
            return $themeTemplate;
        }

        // Fallback to plugin template
        $pluginTemplate = SAYKOAI_COMPANION_PLUGIN_DIR . 'src/templates/single-saykoai_chat.php';
        if (file_exists($pluginTemplate)) {
            return $pluginTemplate;
        }

        return $template;
    }

    /**
     * Output inline JS data for single chat pages so frontend can render and persist history
     *
     * @return void
     */
    public function outputChatPageData(): void
    {
        if (!is_singular(self::POST_TYPE)) {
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
            if (is_array($decoded)) {
                $messages = $decoded;
            }
        }

        $chatData = [
            'postId' => $postId,
            'chatId' => $chatId,
            'messages' => $messages,
            'viewerIsOwner' => $isOwner,
        ];

        if (wp_script_is('saykoai-frontend', 'enqueued') || wp_script_is('saykoai-frontend', 'registered')) {
            wp_localize_script('saykoai-frontend', 'saykoaiChat', $chatData);
        }
    }

    /**
     * Enforce per-user visibility for chats: 404 if not owner (except admins with edit_post)
     *
     * @return void
     */
    public function restrictChatVisibility(): void
    {
        if (!is_singular(self::POST_TYPE)) {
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

