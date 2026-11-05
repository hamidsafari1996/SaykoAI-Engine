<?php

namespace SaykoAI\Companion\Drivers;

/**
 * Sidebar Driver
 */
class SidebarDriver extends AbstractTemplateDriver
{
    public function getName(): string
    {
        return 'sidebar';
    }

    public function supports(string $context): bool
    {
        return $context === 'sidebar';
    }
}
