<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Client;

use BatteryIncludedSdk\Client\CurlHttpClient;
use BatteryIncludedSdk\Exception\NetworkException;
use BatteryIncludedSdk\Service\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(CurlHttpClient::class)]
#[CoversClass(Response::class)]
class CurlHttpClientTest extends TestCase
{
    public function testSend()
    {
        $httpClient = new CurlHttpClient();
        $this->expectException(\InvalidArgumentException::class);
        $httpClient->send('/clear', 'INVALID_ARGUMENT', [], '{}');
    }

    public function testUnreachableHostThrowsNetworkException()
    {
        $this->expectException(NetworkException::class);
        $this->expectExceptionMessage('GET http://127.0.0.1:1/ failed');

        (new CurlHttpClient(readTimeout: 1.0, connectTimeout: 1.0))->send('http://127.0.0.1:1/', 'GET', [], '');
    }

    public function testPutIsSupported()
    {
        // the portal api updates most configurations with PUT
        $this->expectException(NetworkException::class);
        $this->expectExceptionMessage('PUT http://127.0.0.1:1/ failed');

        (new CurlHttpClient(connectTimeout: 1.0, writeTimeout: 1.0))->send('http://127.0.0.1:1/', 'PUT', [], '{}');
    }

    public function testTimeoutThrowsNetworkException()
    {
        [$server, $url] = $this->silentServer();
        $start = microtime(true);
        try {
            (new CurlHttpClient(readTimeout: 0.3, connectTimeout: 1.0, writeTimeout: 60.0))->send($url, 'GET', [], '');
            $this->fail('NetworkException expected');
        } catch (NetworkException) {
            $this->assertLessThan(2.0, microtime(true) - $start);
        } finally {
            fclose($server);
        }
    }

    public function testWriteTimeoutAppliesToImports()
    {
        [$server, $url] = $this->silentServer();
        $start = microtime(true);
        try {
            (new CurlHttpClient(readTimeout: 60.0, connectTimeout: 1.0, writeTimeout: 0.3))->send($url, 'POST', [], '{}');
            $this->fail('NetworkException expected');
        } catch (NetworkException) {
            $this->assertLessThan(2.0, microtime(true) - $start);
        } finally {
            fclose($server);
        }
    }

    /**
     * A local socket that accepts connections but never answers, so only the timeout can end the request. An address
     * outside of the machine is no option: some networks answer for every address, also for non-routable ones.
     *
     * @return array{0: resource, 1: string}
     */
    private function silentServer(): array
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errorCode, $errorMessage);
        $this->assertNotFalse($server, (string) $errorMessage);

        return [$server, 'http://' . stream_socket_get_name($server, false) . '/'];
    }
}
