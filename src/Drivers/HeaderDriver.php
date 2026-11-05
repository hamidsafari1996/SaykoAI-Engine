<?php

namespace SaykoAI\Companion\Drivers;

/**
 * Header Driver
 */
class HeaderDriver extends AbstractTemplateDriver
{
    public function getName(): string
    {
        return 'header';
    }

    public function supports(string $context): bool
    {
        return $context === 'header';
    }
}
