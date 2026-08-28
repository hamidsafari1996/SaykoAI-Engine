<?php

namespace SaykoAI\Companion\Drivers;

use SaykoAI\Companion\Core\Contracts\DriverInterface;

/**
 * Header Driver
 * 
 * Handles header template rendering
 */
class HeaderDriver implements DriverInterface
{
    /**
     * Render header template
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
        return 'header';
    }

    /**
     * Check if driver supports the given context
     *
     * @param string $context Context identifier
     * @return bool
     */
    public function supports(string $context): bool
    {
        return $context === 'header';
    }
}
