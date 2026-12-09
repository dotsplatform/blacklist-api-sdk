<?php
/**
 * Description of TestableHttpClient.php
 * @copyright Copyright (c) DOTSPLATFORM, LLC
 * @author    Yehor Herasymchuk <yehor@dotsplatform.com>
 */

namespace Dotsplatform\Blacklist\Tests\Support;

use Dotsplatform\Blacklist\HttpClient;
use GuzzleHttp\Client as GuzzleClient;

/**
 * Opens the protected methods of the SDK base client to the tests.
 */
class TestableHttpClient extends HttpClient
{
    public function exposeClient(): GuzzleClient
    {
        return $this->makeClient();
    }

    public function exposeGet(string $uri): array
    {
        return $this->get($uri);
    }
}
