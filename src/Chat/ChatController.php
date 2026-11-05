<?php

namespace SaykoAI\Companion\Chat;

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
/**
 * Chat Controller
 * 
 * Handles HTTP requests and responses for chat operations
 */
class ChatController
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
     * Register REST API routes
     *
     * @return void
     */
    public function register(): void
    {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    /**
     * Register REST API routes
     *
     * @return void
     */
    public function register_routes(): void
    {
        register_rest_route('saykoai/v1', '/chats', [
            [
                'methods' => 'GET',
                'callback' => [$this, 'get_chats'],
                'permission_callback' => [$this, 'check_permissions'],
            ],
            [
                'methods' => 'POST',
                'callback' => [$this, 'create_chat'],
                'permission_callback' => [$this, 'check_permissions'],
                'args' => [
                    'chat_id' => [
                        'required' => true,
                        'type' => 'string',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'title' => [
                        'required' => false,
                        'type' => 'string',
                        'default' => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'block_id' => [
                        'required' => false,
                        'type' => 'string',
                        'default' => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                    'model' => [
                        'required' => false,
                        'type' => 'string',
                        'default' => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ],
            ],
        ]);

        register_rest_route('saykoai/v1', '/chats/(?P<id>\d+)', [
            [
                'methods' => 'GET',
                'callback' => [$this, 'get_chat'],
                'permission_callback' => [$this, 'check_permissions'],
            ],
            [
                'methods' => 'PUT',
                'callback' => [$this, 'update_chat'],
                'permission_callback' => [$this, 'check_permissions'],
                'args' => [
                    'id' => [
                        'required' => true,
                        'type' => 'integer',
                        'validate_callback' => function ($param) {
                            return is_numeric($param) && (int) $param > 0;
                        },
                    ],
                    'title' => [
                        'required' => false,
                        'type' => 'string',
                        'default' => '',
                        'sanitize_callback' => 'sanitize_text_field',
                    ],
                ],
            ],
            [
                'methods' => 'DELETE',
                'callback' => [$this, 'delete_chat'],
                'permission_callback' => [$this, 'check_permissions'],
            ],
        ]);
    }

    /**
     * Check permissions
     *
     * @return bool
     */
    public function check_permissions(): bool
    {
        return is_user_logged_in();
    }

    /**
     * Whether the current user may access a chat post.
     *
     * @param int $chat_id Chat post ID.
     * @return bool
     */
    private function user_can_access_chat(int $chat_id): bool
    {
        $post = get_post($chat_id);

        if (!$post || $post->post_type !== 'saykoai_chat') {
            return false;
        }

        if (current_user_can('manage_options')) {
            return true;
        }

        return (int) $post->post_author === get_current_user_id();
    }

    /**
     * Get chats
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response
     */
    public function get_chats(\WP_REST_Request $request): \WP_REST_Response
    {
        if (current_user_can('manage_options')) {
            $chats = $this->service->getAllChats();
        } else {
            $chats = $this->service->getUserChats(get_current_user_id());
        }

        return new \WP_REST_Response($chats, 200);
    }

    /**
     * Get single chat
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response|\WP_Error
     */
    public function get_chat(\WP_REST_Request $request)
    {
        $chat_id = (int) $request->get_param('id');

        if (!$this->user_can_access_chat($chat_id)) {
            return new \WP_Error('forbidden', __('You cannot access this chat.', 'saykoai-companion'), ['status' => 403]);
        }

        $chat = $this->service->getChat($chat_id);

        if (!$chat) {
            return new \WP_Error('not_found', __('Chat not found', 'saykoai-companion'), ['status' => 404]);
        }

        return new \WP_REST_Response($chat, 200);
    }

    /**
     * Create chat
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response|\WP_Error
     */
    public function create_chat(\WP_REST_Request $request)
    {
        $userId = get_current_user_id();
        $chatId = (string) $request->get_param('chat_id');
        $title = (string) $request->get_param('title');
        $blockId = (string) $request->get_param('block_id');
        $model = (string) $request->get_param('model');

        $postId = $this->service->createChat($userId, $chatId, $title, $blockId, $model);

        if (!$postId) {
            return new \WP_Error('creation_failed', __('Failed to create chat', 'saykoai-companion'), ['status' => 400]);
        }

        $chat = $this->service->getChat($postId);
        return new \WP_REST_Response($chat, 201);
    }

    /**
     * Update chat
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response|\WP_Error
     */
    public function update_chat(\WP_REST_Request $request)
    {
        $chat_id = (int) $request->get_param('id');
        $title = (string) $request->get_param('title');

        if (!$this->user_can_access_chat($chat_id)) {
            return new \WP_Error('forbidden', __('You cannot access this chat.', 'saykoai-companion'), ['status' => 403]);
        }

        $result = $this->service->updateChatTitle($chat_id, $title);

        if (!$result) {
            return new \WP_Error('update_failed', __('Failed to update chat', 'saykoai-companion'), ['status' => 400]);
        }

        $chat = $this->service->getChat($chat_id);
        return new \WP_REST_Response($chat, 200);
    }

    /**
     * Delete chat
     *
     * @param \WP_REST_Request $request Request object
     * @return \WP_REST_Response|\WP_Error
     */
    public function delete_chat(\WP_REST_Request $request)
    {
        $chat_id = (int) $request->get_param('id');

        if (!$this->user_can_access_chat($chat_id)) {
            return new \WP_Error('forbidden', __('You cannot access this chat.', 'saykoai-companion'), ['status' => 403]);
        }

        $result = $this->service->deleteChat($chat_id);

        if (!$result) {
            return new \WP_Error('delete_failed', __('Failed to delete chat', 'saykoai-companion'), ['status' => 400]);
        }

        return new \WP_REST_Response(['deleted' => true], 200);
    }
}
