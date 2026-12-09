<?php
/**
 * Description of TestConfig.php
 * @copyright Copyright (c) DOTSPLATFORM, LLC
 * @author    Yehor Herasymchuk <yehor@dotsplatform.com>
 */

namespace Dotsplatform\Blacklist\Tests\Support;

class TestConfig
{
    /** @var array<string, mixed> */
    private static array $values = [];

    public static function set(string $key, mixed $value): void
    {
        self::$values[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        if (!array_key_exists($key, self::$values)) {
            return $default;
        }

        return self::$values[$key];
    }

    public static function reset(): void
    {
        self::$values = [];
    }
}
