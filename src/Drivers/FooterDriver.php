<?php

namespace SaykoAI\Companion\Drivers;

/**
 * Footer Driver
 */
class FooterDriver extends AbstractTemplateDriver
{
    public function getName(): string
    {
        return 'footer';
    }

    public function supports(string $context): bool
    {
        return $context === 'footer';
    }
}
