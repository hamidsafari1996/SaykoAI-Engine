<?php

namespace SaykoAI\Companion\Drivers;

/**
 * Single post / page Driver
 */
class SingleDriver extends AbstractTemplateDriver
{
    public function getName(): string
    {
        return 'single_post';
    }

    public function supports(string $context): bool
    {
        return in_array($context, ['single', 'single_post', 'page'], true);
    }

    /**
     * @return string[]
     */
    protected function getMetaTypes(): array
    {
        return ['single_post', 'single'];
    }
}
