<?php

namespace SaykoAI\Companion\Chat;

/**
 * Chat Service
 * 
 * Business logic for chat operations
 */
class ChatService
{
    /**
     * Chat repository
     *
     * @var ChatRepository
     */
    protected ChatRepository $repository;

    /**
     * Constructor
     *
     * @param ChatRepository $repository
     */
    public function __construct(ChatRepository $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Get chat by ID
     *
     * @param int $chat_id Chat ID
     * @return \WP_Post|null
     */
    public function getChat(int $chat_id): ?\WP_Post
    {
        return $this->repository->find($chat_id);
    }

    /**
     * Get chat by external chat ID and user ID
     *
     * @param string $chatExternalId External chat ID
     * @param int $userId User ID
     * @return int|null Post ID or null if not found
     */
    public function getChatByExternalId(string $chatExternalId, int $userId): ?int
    {
        return $this->repository->findByChatId($chatExternalId, $userId);
    }

    /**
     * Get all chats
     *
     * @param array $args Query arguments
     * @return array
     */
    public function getAllChats(array $args = []): array
    {
        return $this->repository->all($args);
    }

    /**
     * Get user chats with pagination
     *
     * @param int $userId User ID
     * @param int $limit Number of chats to retrieve
     * @param int $offset Offset for pagination
     * @return array Array of serialized chat data
     */
    public function getUserChats(int $userId, int $limit = 20, int $offset = 0): array
    {
        $posts = $this->repository->getUserChats($userId, $limit, $offset);
        return array_map(fn($post) => $this->serializeChat($post->ID), $posts);
    }

    /**
     * Create new chat
     *
     * @param int $userId User ID
     * @param string $chatId External chat ID
     * @param string $title Chat title
     * @param string $blockId Block ID
     * @param string $model Model name
     * @return int|false Post ID on success, false on failure
     */
    public function createChat(int $userId, string $chatId, string $title = '', string $blockId = '', string $model = '')
    {
        if ($chatId === '') {
            return false;
        }

        // IDEMPOTENCY GUARD: if a chat with this external chat_id already exists
        // for this user, return the existing post instead of creating a duplicate.
        // Without this check, a duplicate/retried "create chat" call (e.g. a
        // race on the frontend, a page refresh mid-creation, or a retried AJAX
        // request) creates a second saykoai_chat post with the same chat_id.
        // Later message-append lookups (getChatByExternalId) can then
        // non-deterministically resolve to either post, so messages may end up
        // being saved to a post the user never actually views - producing a
        // chat that "exists" (the one they see) but appears to have no content.
        $existingPostId = $this->repository->findByChatId($chatId, $userId);
        if ($existingPostId) {
            return $existingPostId;
        }

        $postArr = [
            'post_type' => 'saykoai_chat',
            'post_status' => 'publish',
            'post_title' => $title ?: 'New Chat',
            'post_author' => $userId,
            'post_content' => ''
        ];

        // If a title is provided up-front, also set a matching slug (post_name)
        if ($title !== '') {
            $baseSlug = sanitize_title($title);
            $postArr['post_name'] = $baseSlug;
        }

        $postId = $this->repository->create($postArr);

        if (is_wp_error($postId)) {
            return false;
        }

        $this->repository->updateMeta($postId, 'chat_id', $chatId);
        $this->repository->updateMeta($postId, 'block_id', $blockId);
        $this->repository->updateMeta($postId, 'model', $model);
        $this->repository->updateMeta($postId, 'messages', wp_json_encode([]));

        // Ensure slug is unique (only if a title was provided)
        if ($title !== '') {
            $post = get_post($postId);
            if ($post) {
                $unique = wp_unique_post_slug((string) $post->post_name, $postId, (string) $post->post_status, (string) $post->post_type, (int) $post->post_parent);
                if ($unique && $unique !== $post->post_name) {
                    wp_update_post(['ID' => $postId, 'post_name' => $unique]);
                }
            }
        }

        return $postId;
    }

    /**
     * Update chat title
     *
     * @param int $postId Post ID
     * @param string $title New title
     * @return bool
     */
    public function updateChatTitle(int $postId, string $title): bool
    {
        $update = [
            'post_title' => $title
        ];

        // Keep slug in sync with title changes
        if ($title !== '') {
            $post = get_post($postId);
            if ($post && $post->post_type === 'saykoai_chat' && post_type_exists('saykoai_chat')) {
                $baseSlug = sanitize_title($title);
                if ($baseSlug !== '') {
                    $unique = wp_unique_post_slug($baseSlug, $postId, (string) $post->post_status, (string) $post->post_type, (int) $post->post_parent);
                    if ($unique) {
                        $update['post_name'] = $unique;
                    }
                }
            }
        }

        $result = $this->repository->update($postId, $update);

        // If wp_update_post didn't update the slug (edge case), update directly
        if (!is_wp_error($result) && isset($update['post_name'])) {
            $post = get_post($postId);
            
            if ($post && (string) $post->post_name !== $update['post_name']) {
                $update_result = wp_update_post([
                    'ID'        => (int) $postId,
                    'post_name' => $update['post_name'],
                ], true);
                
                if (!is_wp_error($update_result)) {
                    clean_post_cache($postId);
                }
            }
        }

        return !is_wp_error($result);
    }

    /**
     * Add message to chat
     *
     * @param int $postId Post ID
     * @param string $role Message role (user/assistant)
     * @param string $content Message content
     * @param string $model Model name
     * @return bool
     */
    public function addMessage(int $postId, string $role, string $content, string $model = ''): bool
    {
        $messagesJson = (string) $this->repository->getMeta($postId, 'messages');
        $messages = json_decode($messagesJson, true);
        
        // Critical fix: Only default to empty array if the meta was truly empty/not set
        if (!is_array($messages)) {
            if ($messagesJson !== '' && $messagesJson !== '[]' && $messagesJson !== 'null') {
                // JSON decode failed but we had data
                $messages = [];
            } else {
                $messages = [];
            }
        }
        
        // Append new message (never overwrite)
        $messages[] = [
            'role' => $role,
            'content' => $content,
            'model' => $model,
            'timestamp' => time()
        ];
        
        // Use consistent JSON encoding flags
        $encoded = wp_json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        
        // Safety check: ensure encoding succeeded before saving
        if ($encoded === false) {
            return false;
        }
        
        // IMPORTANT: wp_slash() the encoded JSON before saving.
        // json_encode() always escapes newlines/tabs/etc. as \n, \t, etc.
        // (JSON_UNESCAPED_UNICODE only affects multi-byte characters, not
        // control-character escapes like \n - those are mandatory in JSON).
        // update_post_meta() runs the value through wp_unslash() before
        // storing it, which strips those backslashes, turning "\n" into the
        // literal text "n". Pre-slashing with wp_slash() cancels that out:
        // wp_unslash() removes exactly the one layer of backslashes we added,
        // leaving the intended JSON (with working \n escapes) intact in the
        // database.
        return $this->repository->updateMeta($postId, 'messages', wp_slash($encoded)) !== false;
    }

    /**
     * Append messages to chat (for streaming/prompt responses)
     *
     * @param int $postId Post ID
     * @param string $prompt User prompt
     * @param string $response AI response
     * @param string $model Model name
     * @return bool
     */
    public function appendMessages(int $postId, string $prompt, string $response, string $model): bool
    {
        $messagesJson = (string) $this->repository->getMeta($postId, 'messages');
        $messages = json_decode($messagesJson, true);
        if (!is_array($messages)) {
            $messages = [];
        }

        // Append user prompt
        $messages[] = [
            'role' => 'user',
            'content' => $prompt,
            'model' => $model,
            'timestamp' => time()
        ];

        // Append AI response
        if ($response !== '') {
            $messages[] = [
                'role' => 'assistant',
                'content' => $response,
                'model' => $model,
                'timestamp' => time()
            ];
        }

        // IMPORTANT: must use JSON_UNESCAPED_UNICODE (and JSON_UNESCAPED_SLASHES
        // to match addMessage()'s encoding elsewhere in this class).
        // Without JSON_UNESCAPED_UNICODE, json_encode() escapes every non-ASCII
        // character (Persian text, em dashes, typographic quotes, etc.) as a
        // \uXXXX sequence. WordPress's update_post_meta()/update_metadata()
        // runs the value through wp_unslash() before storing it, which strips
        // the backslash from those \uXXXX sequences - corrupting the stored
        // JSON (e.g. "\u2014" silently becomes the literal text "u2014").
        // This was previously missing here, which is why messages saved via
        // appendMessages() (the main save path) could come back garbled while
        // messages saved via addMessage() (which already had this flag) were
        // fine.
        //
        // wp_slash() is also required, separately from JSON_UNESCAPED_UNICODE:
        // json_encode() always escapes control characters like newlines as
        // \n (there's no flag to avoid this - it's mandatory in JSON), and
        // the same wp_unslash() call above strips THOSE backslashes too,
        // turning "\n" into the literal text "n" (e.g. multi-paragraph
        // responses losing their line breaks and gluing words together as
        // "...risks.nnI can help..."). Pre-slashing with wp_slash() adds one
        // extra layer of backslashes so that after wp_unslash() removes one
        // layer, the JSON's real \n /\u escapes survive intact.
        $encoded = wp_json_encode($messages, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $result = $this->repository->updateMeta($postId, 'messages', wp_slash($encoded));

        // Update title if empty
        $currentTitle = get_the_title($postId);
        if ($currentTitle === 'New Chat' || $currentTitle === '') {
            $newTitle = mb_substr(wp_strip_all_tags($prompt), 0, 60);
            if ($newTitle !== '') {
                $this->repository->update($postId, ['post_title' => $newTitle]);
            }
        }

        return $result !== false;
    }

    /**
     * Delete chat
     *
     * @param int $chat_id Chat ID
     * @return bool
     */
    public function deleteChat(int $chat_id): bool
    {
        return $this->repository->delete($chat_id);
    }

    /**
     * Get chat statistics for user
     *
     * @param int $userId User ID
     * @return array Statistics array
     */
    public function getChatStats(int $userId): array
    {
        $total = $this->repository->getUserChatCount($userId);
        $recent = $this->repository->getUserChatCount($userId, [['after' => '1 week ago']]);
        $monthly = $this->repository->getUserChatCount($userId, [['after' => '1 month ago']]);

        return [
            'total_chats' => intval($total),
            'recent_chats' => intval($recent),
            'monthly_chats' => intval($monthly)
        ];
    }

    /**
     * Serialize chat post to array
     *
     * @param int $postId Post ID
     * @return array Serialized chat data
     */
    public function serializeChat(int $postId): array
    {
        $post = get_post($postId);
        if (!$post) {
            return [];
        }

        return [
            'id' => $postId,
            'chat_id' => (string) $this->repository->getMeta($postId, 'chat_id'),
            'title' => get_the_title($postId),
            'messages' => json_decode((string) $this->repository->getMeta($postId, 'messages'), true) ?: [],
            'model' => (string) $this->repository->getMeta($postId, 'model'),
            'block_id' => (string) $this->repository->getMeta($postId, 'block_id'),
            'updated_at' => $post->post_modified,
            'permalink' => get_permalink($postId),
        ];
    }
}