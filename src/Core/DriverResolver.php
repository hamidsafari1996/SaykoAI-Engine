<?php

namespace SaykoAI\Companion\Core;

use SaykoAI\Companion\Core\Contracts\DriverInterface;

/**
 * Driver Resolver
 * 
 * Resolves and manages template drivers
 */
class DriverResolver
{
    /**
     * Registered drivers
     *
     * @var array<string, DriverInterface>
     */
    protected array $drivers = [];

    /**
     * Register a driver
     *
     * @param DriverInterface $driver
     * @return void
     */
    public function register(DriverInterface $driver): void
    {
        $this->drivers[$driver->getName()] = $driver;
    }

    /**
     * Get driver by name
     *
     * @param string $name Driver name
     * @return DriverInterface|null
     */
    public function get(string $name): ?DriverInterface
    {
        return $this->drivers[$name] ?? null;
    }

    /**
     * Resolve driver for context
     *
     * @param string $context Context identifier
     * @return DriverInterface|null
     */
    public function resolve(string $context): ?DriverInterface
    {
        foreach ($this->drivers as $driver) {
            if ($driver->supports($context)) {
                return $driver;
            }
        }

        return null;
    }

    /**
     * Get all registered drivers
     *
     * @return array<string, DriverInterface>
     */
    public function all(): array
    {
        return $this->drivers;
    }
}
