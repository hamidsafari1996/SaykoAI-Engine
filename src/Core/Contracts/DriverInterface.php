<?php

namespace SaykoAI\Companion\Core\Contracts;

/**
 * Driver Interface
 * 
 * Contract for all template drivers
 */
interface DriverInterface
{
    /**
     * Render the template
     *
     * @param array $data Template data
     * @return string Rendered output
     */
    public function render(array $data = []): string;

    /**
     * Get driver name
     *
     * @return string
     */
    public function getName(): string;

    /**
     * Check if driver supports the given context
     *
     * @param string $context Context identifier
     * @return bool
     */
    public function supports(string $context): bool;
}
