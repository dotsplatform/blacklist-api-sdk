<?php
/**
 * Description of HttpClientTimeoutsTest.php
 * @copyright Copyright (c) DOTSPLATFORM, LLC
 * @author    Yehor Herasymchuk <yehor@dotsplatform.com>
 */

namespace Dotsplatform\Blacklist\Tests\Http;

use Dotsplatform\Blacklist\Tests\Support\TestableHttpClient;
use Dotsplatform\Blacklist\Tests\Support\TestConfig;
use GuzzleHttp\Exception\ConnectException;
use PHPUnit\Framework\TestCase;

class HttpClientTimeoutsTest extends TestCase
{
    /** @var resource|null */
    private $silentServer = null;

    protected function setUp(): void
    {
        parent::setUp();
        TestConfig::reset();
        TestConfig::set('blacklist-api-sdk.blacklist-server.host', 'http://127.0.0.1:1/');
        TestConfig::set('blacklist-api-sdk.blacklist-server.token', 'test-token');
    }

    protected function tearDown(): void
    {
        if (is_resource($this->silentServer)) {
            fclose($this->silentServer);
        }
        TestConfig::reset();
        parent::tearDown();
    }

    public function testClientUsesDefaultTimeoutsWhenConfigHasNone(): void
    {
        $guzzleClient = (new TestableHttpClient())->exposeClient();

        $this->assertSame(2.0, $guzzleClient->getConfig('connect_timeout'));
        $this->assertSame(5.0, $guzzleClient->getConfig('timeout'));
    }

    public function testClientUsesConfiguredTimeouts(): void
    {
        TestConfig::set('blacklist-api-sdk.blacklist-server.connect_timeout_seconds', '1.5');
        TestConfig::set('blacklist-api-sdk.blacklist-server.timeout_seconds', 8);

        $guzzleClient = (new TestableHttpClient())->exposeClient();

        $this->assertSame(1.5, $guzzleClient->getConfig('connect_timeout'));
        $this->assertSame(8.0, $guzzleClient->getConfig('timeout'));
    }

    public function testZeroOrEmptyConfigFallsBackToDefaults(): void
    {
        TestConfig::set('blacklist-api-sdk.blacklist-server.connect_timeout_seconds', 0);
        TestConfig::set('blacklist-api-sdk.blacklist-server.timeout_seconds', '');

        $guzzleClient = (new TestableHttpClient())->exposeClient();

        $this->assertSame(2.0, $guzzleClient->getConfig('connect_timeout'));
        $this->assertSame(5.0, $guzzleClient->getConfig('timeout'));
    }

    public function testServerThatNeverAnswersFailsWithConnectExceptionAfterTheTimeout(): void
    {
        TestConfig::set('blacklist-api-sdk.blacklist-server.host', $this->startSilentServer());
        TestConfig::set('blacklist-api-sdk.blacklist-server.timeout_seconds', 0.3);
        $client = new TestableHttpClient();

        $startedAt = microtime(true);
        try {
            $client->exposeGet('/api/account-1/phones/380000000000');
            $this->fail('The call to a server that never answers must time out.');
        } catch (ConnectException) {
            $elapsedSeconds = microtime(true) - $startedAt;
        }

        $this->assertLessThan(2.0, $elapsedSeconds);
    }

    /**
     * A listening socket that is never accepted: the kernel completes the TCP handshake, but no answer ever comes.
     */
    private function startSilentServer(): string
    {
        $silentServer = stream_socket_server('tcp://127.0.0.1:0');
        if ($silentServer === false) {
            $this->fail('Could not open a local test socket.');
        }
        $this->silentServer = $silentServer;

        return 'http://' . stream_socket_get_name($silentServer, false) . '/';
    }
}
