<?php

namespace SaykoAI\Companion\Chat;

/**
 * Chat Helper Functions
 * 
 * Provides helper functions for other plugins to interact with the chat system
 */
class ChatHelpers
{
    /**
     * Get chat service instance
     *
     * @return ChatService|null
     */
    public static function getService(): ?ChatService
    {
        static $service = null;
        
        if ($service === null) {
            $repository = new ChatRepository();
            $service = new ChatService($repository);
        }
        
        return $service;
    }

    /**
     * Save prompt and response to chat post
     *
     * @param string $chatExternalId External chat ID
     * @param string $prompt User prompt
     * @param string $response AI response
     * @param string $model Model name
     * @return bool True on success, false on failure
     */
    public static function saveToChatPost(string $chatExternalId, string $prompt, string $response, string $model): bool
    {
        if (!is_user_logged_in() || $chatExternalId === '') {
            return false;
        }

        $service = self::getService();
        if (!$service) {
            return false;
        }

        $userId = get_current_user_id();
        $postId = $service->getChatByExternalId($chatExternalId, $userId);
        
        if (!$postId) {
            return false;
        }

        return $service->appendMessages($postId, $prompt, $response, $model);
    }

    /**
     * Check if chat post type is registered
     *
     * @return bool
     */
    public static function isChatPostTypeRegistered(): bool
    {
        return post_type_exists('saykoai_chat');
    }
}

