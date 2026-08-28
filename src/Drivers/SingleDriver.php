<?php

namespace SaykoAI\Companion\Drivers;

use SaykoAI\Companion\Core\Contracts\DriverInterface;

/**
 * Single Driver
 * 
 * Handles single post/page template rendering
 */
class SingleDriver implements DriverInterface
{
    /**
     * Render single template
     *
     * @param array $data Template data
     * @return string Rendered output
     */
    public function render(array $data = []): string
    {
        // Implementation will be added
        return '';
    }

    /**
     * Get driver name
     *
     * @return string
     */
    public function getName(): string
    {
        return 'single';
    }

    /**
     * Check if driver supports the given context
     *
     * @param string $context Context identifier
     * @return bool
     */
    public function supports(string $context): bool
    {
        return $context === 'single' || $context === 'page';
    }
}
