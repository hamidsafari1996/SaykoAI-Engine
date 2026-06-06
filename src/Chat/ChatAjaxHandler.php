<?php

namespace SaykoAI\Engine\Chat;

use SaykoAI\Engine\Support\I18n;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Chat AJAX Handler
 * 
 * Handles AJAX requests for chat operations
 */
class ChatAjaxHandler
{
    /**
     * Chat service
     *
     * @var ChatService
     */
    protected ChatService $service;

    /**
     * Constructor
     *
     * @param ChatService $service
     */
    public function __construct(ChatService $service)
    {
        $this->service = $service;
    }

    /**
     * Register AJAX handlers
     *
     * @return void
     */
    public function register(): void
    {
        add_action('wp_ajax_saykoai_create_chat', [$this, 'handleCreateChat']);
        add_action('wp_ajax_saykoai_get_chat', [$this, 'handleGetChat']);
        add_action('wp_ajax_saykoai_get_user_chats', [$this, 'handleGetUserChats']);
        add_action('wp_ajax_saykoai_update_chat_title', [$this, 'handleUpdateChatTitle']);
        add_action('wp_ajax_saykoai_add_message', [$this, 'handleAddMessage']);
        add_action('wp_ajax_saykoai_delete_chat', [$this, 'handleDeleteChat']);
        add_action('wp_ajax_saykoai_get_chat_stats', [$this, 'handleGetChatStats']);
    }

    /**
     * Require authentication
     *
     * @return void
     */
    private function requireAuth(): void
    {
        if (!is_user_logged_in()) {
            wp_send_json_error(__('User must be logged in', I18n::TEXT_DOMAIN));
            exit;
        }
    }

    /**
     * Handle create chat
     *
     * @return void
     */
    public function handleCreateChat(): void
    {
        check_ajax_referer('saykoai_nonce', 'nonce');
        $this->requireAuth();

        $userId = get_current_user_id();
        $chatId  = sanitize_text_field( wp_unslash( $_POST['chat_id'] ?? '' ) );
        $title   = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );
        $blockId = sanitize_text_field( wp_unslash( $_POST['block_id'] ?? '' ) );
        $model   = sanitize_text_field( wp_unslash( $_POST['model'] ?? '' ) );

        if ($chatId === '') {
            wp_send_json_error(__('Chat ID is required', I18n::TEXT_DOMAIN));
            return;
        }

        $postId = $this->service->createChat($userId, $chatId, $title, $blockId, $model);

        if ($postId === false) {
            wp_send_json_error(__('Failed to create chat', I18n::TEXT_DOMAIN));
            return;
        }

        $chat = $this->service->serializeChat($postId);
        wp_send_json_success(['chat' => $chat]);
    }

    /**
     * Handle get chat
     *
     * @return void
     */
    public function handleGetChat(): void
    {
        check_ajax_referer('saykoai_nonce', 'nonce');
        $this->requireAuth();

        $userId = get_current_user_id();
        $chatExternalId = sanitize_text_field( wp_unslash( $_POST['chat_id'] ?? '' ));

        $postId = $this->service->getChatByExternalId($chatExternalId, $userId);
        if (!$postId) {
            wp_send_json_error(__('Chat not found', I18n::TEXT_DOMAIN));
            return;
        }

        $chat = $this->service->serializeChat($postId);
        wp_send_json_success(['chat' => $chat]);
    }

    /**
     * Handle get user chats
     *
     * @return void
     */
    public function handleGetUserChats(): void
    {
        check_ajax_referer('saykoai_nonce', 'nonce');
        $this->requireAuth();

        $userId = get_current_user_id();
        $limit = max(1, intval($_POST['limit'] ?? 20));
        $offset = max(0, intval($_POST['offset'] ?? 0));

        $chats = $this->service->getUserChats($userId, $limit, $offset);
        wp_send_json_success(['chats' => $chats]);
    }

    /**
     * Handle update chat title
     *
     * @return void
     */
    public function handleUpdateChatTitle(): void
    {
        check_ajax_referer('saykoai_nonce', 'nonce');
        $this->requireAuth();

        $userId = get_current_user_id();
        $chatExternalId = sanitize_text_field( wp_unslash( $_POST['chat_id'] ?? '' ) );
        $title   = sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) );

        $postId = $this->service->getChatByExternalId($chatExternalId, $userId);
        if (!$postId) {
            wp_send_json_error(__('Chat not found', I18n::TEXT_DOMAIN));
            return;
        }

        $result = $this->service->updateChatTitle($postId, $title);
        if (!$result) {
            wp_send_json_error(__('Failed to update chat title', I18n::TEXT_DOMAIN));
            return;
        }

        $chat = $this->service->serializeChat($postId);
        wp_send_json_success(['chat' => $chat]);
    }

    /**
     * Handle add message
     *
     * @return void
     */
    public function handleAddMessage(): void
    {
        check_ajax_referer('saykoai_nonce', 'nonce');
        $this->requireAuth();

        $userId = get_current_user_id();
        $chatExternalId = sanitize_text_field( wp_unslash( $_POST['chat_id'] ?? '' ) );
        $role = sanitize_text_field( wp_unslash( $_POST['role'] ?? '' ) );
        $content = sanitize_textarea_field( wp_unslash( $_POST['content'] ?? '' ) );
        $model = sanitize_text_field( wp_unslash( $_POST['model'] ?? '' ) );

        if ($chatExternalId === '' || $role === '' || $content === '') {
            wp_send_json_error(__('Chat ID, role, and content are required', I18n::TEXT_DOMAIN));
            return;
        }

        $postId = $this->service->getChatByExternalId($chatExternalId, $userId);
        if (!$postId) {
            wp_send_json_error(__('Chat not found', I18n::TEXT_DOMAIN));
            return;
        }

        $result = $this->service->addMessage($postId, $role, $content, $model);
        if (!$result) {
            wp_send_json_error(__('Failed to add message', I18n::TEXT_DOMAIN));
            return;
        }

        $chat = $this->service->serializeChat($postId);
        wp_send_json_success(['chat' => $chat]);
    }

    /**
     * Handle delete chat
     *
     * @return void
     */
    public function handleDeleteChat(): void
    {
        check_ajax_referer('saykoai_nonce', 'nonce');
        $this->requireAuth();

        $userId = get_current_user_id();
        $chatExternalId = sanitize_text_field( wp_unslash( $_POST['chat_id'] ?? '' ) );
        $postId = $this->service->getChatByExternalId($chatExternalId, $userId);
        
        if (!$postId) {
            wp_send_json_error(__('Chat not found', I18n::TEXT_DOMAIN));
            return;
        }

        $result = $this->service->deleteChat($postId);
        if (!$result) {
            wp_send_json_error(__('Failed to delete chat', I18n::TEXT_DOMAIN));
            return;
        }

        wp_send_json_success(['message' => __('Chat deleted successfully', I18n::TEXT_DOMAIN)]);
    }

    /**
     * Handle get chat stats
     *
     * @return void
     */
    public function handleGetChatStats(): void
    {
        check_ajax_referer('saykoai_nonce', 'nonce');
        $this->requireAuth();

        $userId = get_current_user_id();
        $stats = $this->service->getChatStats($userId);
        wp_send_json_success(['stats' => $stats]);
    }
}

