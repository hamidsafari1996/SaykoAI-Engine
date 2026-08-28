<?php

namespace SaykoAI\Companion\Chat;

/**
 * Chat Repository
 * 
 * Data access layer for chat operations
 */
class ChatRepository
{
    /**
     * Post type slug
     */
    const POST_TYPE = 'saykoai_chat';

    /**
     * Get chat by ID
     *
     * @param int $chat_id Chat ID
     * @return \WP_Post|null
     */
    public function find(int $chat_id): ?\WP_Post
    {
        $post = get_post($chat_id);

        if (!$post || $post->post_type !== self::POST_TYPE) {
            return null;
        }

        return $post;
    }

    /**
     * Find chat post ID by external chat_id and user ID
     *
     * @param string $chatExternalId External chat ID
     * @param int $userId User ID
     * @return int|null Post ID or null if not found
     */
    public function findByChatId(string $chatExternalId, int $userId): ?int
    {
        $q = new \WP_Query([
            'post_type'      => self::POST_TYPE,
            'author'         => $userId,
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [ // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- Lookup by chat_id meta, posts_per_page=1
                'relation' => 'AND',
                [
                    'key'     => 'chat_id',
                    'value'   => $chatExternalId,
                    'compare' => '='
                ]
            ],
            'no_found_rows'  => true,
            'update_post_meta_cache' => false,
            'update_post_term_cache' => false
        ]);
        
        if (!empty($q->posts)) {
            return intval($q->posts[0]);
        }
        
        return null;
    }

    /**
     * Get all chats
     *
     * @param array $args Query arguments
     * @return array
     */
    public function all(array $args = []): array
    {
        $defaults = [
            'post_type' => self::POST_TYPE,
            'posts_per_page' => -1,
            'post_status' => 'publish',
        ];

        $args = wp_parse_args($args, $defaults);

        return get_posts($args);
    }

    /**
     * Get user chats with pagination
     *
     * @param int $userId User ID
     * @param int $limit Number of chats to retrieve
     * @param int $offset Offset for pagination
     * @return array Array of WP_Post objects
     */
    public function getUserChats(int $userId, int $limit = 20, int $offset = 0): array
    {
        $q = new \WP_Query([
            'post_type' => self::POST_TYPE,
            'author' => $userId,
            'posts_per_page' => $limit,
            'offset' => $offset,
            'orderby' => 'modified',
            'order' => 'DESC',
            'no_found_rows' => true
        ]);

        return $q->posts;
    }

    /**
     * Get chat count for user
     *
     * @param int $userId User ID
     * @param array $dateQuery Optional date query for filtering
     * @return int Number of chats
     */
    public function getUserChatCount(int $userId, array $dateQuery = []): int
    {
        $args = [
            'post_type' => self::POST_TYPE,
            'author' => $userId,
            'posts_per_page' => 1,
            'fields' => 'ids'
        ];

        if (!empty($dateQuery)) {
            $args['date_query'] = $dateQuery;
        }

        $q = new \WP_Query($args);
        return $q->found_posts;
    }

    /**
     * Create new chat
     *
     * @param array $data Chat data
     * @return int|false Post ID on success, false on failure
     */
    public function create(array $data)
    {
        $defaults = [
            'post_type' => self::POST_TYPE,
            'post_status' => 'publish',
            'post_title' => '',
            'post_content' => '',
        ];

        $data = wp_parse_args($data, $defaults);

        return wp_insert_post($data, true);
    }

    /**
     * Update chat
     *
     * @param int $chat_id Chat ID
     * @param array $data Chat data
     * @return int|false Post ID on success, false on failure
     */
    public function update(int $chat_id, array $data)
    {
        $data['ID'] = $chat_id;
        return wp_update_post($data, true);
    }

    /**
     * Delete chat (trash)
     *
     * @param int $chat_id Chat ID
     * @return bool
     */
    public function delete(int $chat_id): bool
    {
        return wp_trash_post($chat_id) !== false;
    }

    /**
     * Get chat meta
     *
     * @param int $postId Post ID
     * @param string $key Meta key
     * @param bool $single Whether to return single value
     * @return mixed
     */
    public function getMeta(int $postId, string $key, bool $single = true)
    {
        return get_post_meta($postId, $key, $single);
    }

    /**
     * Update chat meta
     *
     * @param int $postId Post ID
     * @param string $key Meta key
     * @param mixed $value Meta value
     * @return bool|int
     */
    public function updateMeta(int $postId, string $key, $value)
    {
        return update_post_meta($postId, $key, $value);
    }
}
