<?php
/**
 * Description of HttpClient.php
 * @copyright Copyright (c) DOTSPLATFORM, LLC
 * @author    Oleksandr Polosmak <o.polosmak@dotsplatform.com>
 */

namespace Dotsplatform\Blacklist;

use Dotsplatform\Blacklist\Exceptions\BlacklistException;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;

abstract class HttpClient
{
    private const INTERNAL_GATEWAY_TOKEN_HEADER = 'X-Internal-Gateway-Token';

    /*
     * Without a timeout Guzzle waits for the blacklist service forever: a hung connection or gateway would hold the
     * caller's request or job until its Lambda limit. Defaults are used when the consumer's config has no value
     * (a published config/blacklist-api-sdk.php from an older SDK version does not have these keys). Same values as
     * verification's SharedConnectionBlacklistHttpClient.
     */
    private const DEFAULT_CONNECT_TIMEOUT_SECONDS = 2.0;

    private const DEFAULT_TIMEOUT_SECONDS = 5.0;

    protected string $serviceHost;

    protected string $gatewayToken;
    protected GuzzleClient $client;


    public function __construct(
    ) {
        $this->serviceHost = config('blacklist-api-sdk.blacklist-server.host');
        $this->gatewayToken = $this->resolveGatewayToken();
    }

    private function resolveGatewayToken(): string
    {
        $token = config('blacklist-api-sdk.blacklist-server.token');
        if (!is_string($token)) {
            return '';
        }

        return $token;
    }

    protected function makeClient(): GuzzleClient
    {
        if (!isset($this->client)) {
            $this->client = new GuzzleClient(
                [
                    'base_uri' => $this->serviceHost,
                    'connect_timeout' => $this->getConnectTimeoutSeconds(),
                    'timeout' => $this->getTimeoutSeconds(),
                    'headers' => [
                        'Accept' => 'application/json',
                        self::INTERNAL_GATEWAY_TOKEN_HEADER => $this->gatewayToken,
                    ]
                ]
            );
        }

        return $this->client;
    }

    private function getConnectTimeoutSeconds(): float
    {
        return $this->getSecondsConfig(
            'blacklist-api-sdk.blacklist-server.connect_timeout_seconds',
            self::DEFAULT_CONNECT_TIMEOUT_SECONDS,
        );
    }

    private function getTimeoutSeconds(): float
    {
        return $this->getSecondsConfig(
            'blacklist-api-sdk.blacklist-server.timeout_seconds',
            self::DEFAULT_TIMEOUT_SECONDS,
        );
    }

    /**
     * Zero means "no timeout" for Guzzle, so a missing, empty or non-positive value falls back to the default.
     */
    private function getSecondsConfig(string $key, float $defaultSeconds): float
    {
        $configuredSeconds = config($key);
        if (!is_numeric($configuredSeconds)) {
            return $defaultSeconds;
        }

        $seconds = (float) $configuredSeconds;
        if ($seconds <= 0) {
            return $defaultSeconds;
        }

        return $seconds;
    }

    protected function get(string $uri, array $params = []): array
    {
        $client = $this->makeClient();
        $response = $client->get($uri, $params);
        $statusCode = $response->getStatusCode();
        if ($statusCode === 404) {
            return [];
        }
        return $this->decodeResponse($response);
    }

    /**
     * @param string $uri
     * @param array|null $body
     * @param array $params
     * @return array
     * @throws BlacklistException
     * @throws GuzzleException
     */
    protected function post(string $uri, ?array $body = null, array $params = []): array
    {
        $client = $this->makeClient();
        $params = $this->prepareRequestBody($body, $params);

        try {
            $response = $client->post($uri, $params);
        } catch (ClientException $e) {
            $response = $e->getResponse();
        }
        $this->parseResponseStatus($response);
        return $this->decodeResponse($response);
    }

    /**
     * @param string $uri
     * @param array|null $body
     * @param array $params
     * @return array
     * @throws BlacklistException
     * @throws GuzzleException
     */
    protected function put(string $uri, ?array $body = null, array $params = []): array
    {
        $client = $this->makeClient();
        $params = $this->prepareRequestBody($body, $params);

        try {
            $response = $client->put($uri, $params);
        } catch (ClientException $e) {
            $response = $e->getResponse();
        }

        $this->parseResponseStatus($response);
        return $this->decodeResponse($response);
    }

    /**
     * @param string $uri
     * @param array $params
     * @return array
     * @throws BlacklistException
     * @throws GuzzleException
     */
    protected function delete(string $uri, array $params = []): array
    {
        $client = $this->makeClient();

        try {
            $response = $client->delete($uri, $params);
        } catch (ClientException $e) {
            $response = $e->getResponse();
        }

        $this->parseResponseStatus($response);
        return $this->decodeResponse($response);
    }

    /**
     * @param ResponseInterface $response
     * @return void
     * @throws BlacklistException
     */
    protected function parseResponseStatus(ResponseInterface $response): void
    {
        if ($response->getStatusCode() < 400) {
            return;
        }
        throw new BlacklistException(
            'Blacklist Request failed with status code',
            $response->getStatusCode(),
        );
    }

    private function prepareRequestBody(?array $body, array $params): array
    {
        if (!is_null($body)) {
            if (!empty($params['multipart'])) {
                $params['multipart'] = $body;
            } else {
                if (!empty($params['json'])) {
                    $params['json'] = $body;
                } else {
                    $params['form_params'] = $body;
                }
            }
        }
        return $params;
    }

    private function decodeResponse(ResponseInterface $response): array
    {
        $responseBody = (string)$response->getBody();
        $data = json_decode($responseBody, true);
        if (!is_array($data)) {
            return [];
        }
        return $data;
    }
}
