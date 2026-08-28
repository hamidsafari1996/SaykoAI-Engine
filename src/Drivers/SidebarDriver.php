<?php

namespace SaykoAI\Companion\Drivers;

use SaykoAI\Companion\Core\Contracts\DriverInterface;

/**
 * Sidebar Driver
 * 
 * Handles sidebar template rendering
 */
class SidebarDriver implements DriverInterface
{
    /**
     * Render sidebar template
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
        return 'sidebar';
    }

    /**
     * Check if driver supports the given context
     *
     * @param string $context Context identifier
     * @return bool
     */
    public function supports(string $context): bool
    {
        return $context === 'sidebar';
    }
}
