<?php

namespace SaykoAI\Companion\Drivers;

/**
 * Layout Driver
 */
class LayoutDriver extends AbstractTemplateDriver
{
    public function getName(): string
    {
        return 'layout';
    }

    public function supports(string $context): bool
    {
        return $context === 'layout';
    }
}
