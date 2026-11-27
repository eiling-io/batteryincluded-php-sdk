<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Client;

use BatteryIncludedSdk\Client\ApiClient;
use BatteryIncludedSdk\Client\CurlHttpClient;
use BatteryIncludedSdk\Client\HttpClientInterface;
use BatteryIncludedSdk\Exception\NetworkException;
use BatteryIncludedSdk\Service\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ApiClient::class)]
#[CoversClass(CurlHttpClient::class)]
#[CoversClass(Response::class)]
class ApiClientTest extends TestCase
{
    public function testPostJson()
    {
        $apiClient = new ApiClient(new CurlHttpClient(), 'https://aaa', 'collection', 'apikey');
        $this->expectException(NetworkException::class);
        $apiClient->postJson('/clear', 'INVALID_ARGUMENT');
    }

    public function testEveryRequestSendsApiKeyAndUserAgent()
    {
        unset($_SERVER['HTTP_USER_AGENT']);

        $header = $this->sendRequest();

        $this->assertContains('X-BI-API-KEY: secret', $header);
        $this->assertContains('User-Agent: ' . $this->sdkUserAgent(), $header);
        $this->assertContains('X-BI-SDK: ' . $this->sdkUserAgent(), $header);
        $this->assertNotSame('', ApiClient::getVersion());
    }

    public function testUserAgentOfTheVisitorIsForwarded()
    {
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari/605.1.15';

        $header = $this->sendRequest();

        $this->assertContains('User-Agent: Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Safari/605.1.15', $header);
        $this->assertNotContains('User-Agent: ' . $this->sdkUserAgent(), $header);
        // the sdk version stays visible next to the user agent of the visitor
        $this->assertContains('X-BI-SDK: ' . $this->sdkUserAgent(), $header);
    }

    public function testUserAgentOfTheVisitorCannotInjectHeaders()
    {
        $_SERVER['HTTP_USER_AGENT'] = "Bot/1.0\r\nX-BI-API-KEY: other";

        $this->assertContains('User-Agent: Bot/1.0X-BI-API-KEY: other', $this->sendRequest());
    }

    public function testEmptyUserAgentOfTheVisitorFallsBackToSdk()
    {
        foreach (['', " \t ", ['array']] as $userAgent) {
            $_SERVER['HTTP_USER_AGENT'] = $userAgent;

            $this->assertContains('User-Agent: ' . $this->sdkUserAgent(), $this->sendRequest());
        }
    }

    public function testUserAgentCanBeSetWithoutServerVariable()
    {
        unset($_SERVER['HTTP_USER_AGENT']);

        $header = $this->sendRequest('Mozilla/5.0 (Worker)');

        $this->assertContains('User-Agent: Mozilla/5.0 (Worker)', $header);
        $this->assertContains('X-BI-SDK: ' . $this->sdkUserAgent(), $header);
    }

    public function testSetUserAgentWinsOverServerVariable()
    {
        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Server)';

        $this->assertContains('User-Agent: Mozilla/5.0 (Explicit)', $this->sendRequest('Mozilla/5.0 (Explicit)'));
        $this->assertContains('User-Agent: Mozilla/5.0 (Explicit)', $this->sendRequest("Mozilla/5.0\r\n (Explicit)"));
        // an empty value is no user agent, the detection takes over
        $this->assertContains('User-Agent: Mozilla/5.0 (Server)', $this->sendRequest(' '));
    }

    public function testSetUserAgentIsFluentAndCanBeReset()
    {
        unset($_SERVER['HTTP_USER_AGENT']);

        $httpClient = new class implements HttpClientInterface {
            public array $header = [];

            public function send(string $url, string $method, array $header, string $data): Response
            {
                $this->header = $header;

                return new Response('{}', 200);
            }
        };
        $apiClient = new ApiClient($httpClient, 'https://api.test/collections/', 'customer.test', 'secret');

        $this->assertSame($apiClient, $apiClient->setUserAgent('Mozilla/5.0 (Worker)'));
        $apiClient->setUserAgent(null)->getJson('/documents/presets');

        $this->assertContains('User-Agent: ' . $this->sdkUserAgent(), $httpClient->header);
    }

    protected function tearDown(): void
    {
        unset($_SERVER['HTTP_USER_AGENT']);
    }

    private function sdkUserAgent(): string
    {
        return 'batteryincluded-php-sdk/' . ApiClient::getVersion() . ' php/' . PHP_VERSION;
    }

    /**
     * @return string[]
     */
    private function sendRequest(?string $userAgent = null): array
    {
        $httpClient = new class implements HttpClientInterface {
            public array $header = [];

            public function send(string $url, string $method, array $header, string $data): Response
            {
                $this->header = $header;

                return new Response('{}', 200);
            }
        };

        (new ApiClient($httpClient, 'https://api.test/collections/', 'customer.test', 'secret'))
            ->setUserAgent($userAgent)
            ->getJson('/documents/presets');

        return $httpClient->header;
    }
}
