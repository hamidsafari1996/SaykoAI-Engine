<?php

namespace SaykoAI\Companion\Core;

use SaykoAI\Companion\Core\Contracts\DriverInterface;

/**
 * Template Engine
 * 
 * Core template rendering engine (WordPress-agnostic)
 */
class TemplateEngine
{
    /**
     * Driver resolver
     *
     * @var DriverResolver
     */
    protected DriverResolver $resolver;

    /**
     * Constructor
     *
     * @param DriverResolver $resolver
     */
    public function __construct(DriverResolver $resolver)
    {
        $this->resolver = $resolver;
    }

    /**
     * Render template using driver
     *
     * @param string $driverName Driver name
     * @param array $data Template data
     * @return string Rendered output
     */
    public function render(string $driverName, array $data = []): string
    {
        $driver = $this->resolver->get($driverName);

        if (!$driver) {
            return '';
        }

        return $driver->render($data);
    }

    /**
     * Render template by context
     *
     * @param string $context Context identifier
     * @param array $data Template data
     * @return string Rendered output
     */
    public function renderByContext(string $context, array $data = []): string
    {
        $driver = $this->resolver->resolve($context);

        if (!$driver) {
            return '';
        }

        return $driver->render($data);
    }

    /**
     * Get driver resolver
     *
     * @return DriverResolver
     */
    public function getResolver(): DriverResolver
    {
        return $this->resolver;
    }
}
