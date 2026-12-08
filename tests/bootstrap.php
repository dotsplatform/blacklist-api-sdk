<?php
/**
 * Description of bootstrap.php
 *
 * The SDK reads its settings with Laravel's config() helper, which comes from the framework, not from
 * illuminate/support. Tests run without the framework, so config() reads the values a test put into TestConfig.
 *
 * @copyright Copyright (c) DOTSPLATFORM, LLC
 * @author    Yehor Herasymchuk <yehor@dotsplatform.com>
 */

use Dotsplatform\Blacklist\Tests\Support\TestConfig;

require __DIR__ . '/../vendor/autoload.php';

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return TestConfig::get($key, $default);
    }
}
