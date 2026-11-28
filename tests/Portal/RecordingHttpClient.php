<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Portal;

use BatteryIncludedSdk\Client\HttpClientInterface;
use BatteryIncludedSdk\Service\Response;

/**
 * Records the requests of a PortalClient instead of sending them, the portal api needs the login of a portal user.
 */
class RecordingHttpClient implements HttpClientInterface
{
    /**
     * @var array<int, array{url: string, method: string, header: string[], data: string}>
     */
    public array $requests = [];

    public function __construct(private string $responseRaw = '{}', private int $statusCode = 200)
    {
    }

    public function send(string $url, string $method, array $header, string $data): Response
    {
        $this->requests[] = ['url' => $url, 'method' => $method, 'header' => $header, 'data' => $data];

        return new Response($this->responseRaw, $this->statusCode);
    }

    /**
     * @return array{url: string, method: string, header: string[], data: string}
     */
    public function last(): array
    {
        $request = end($this->requests);
        if ($request === false) {
            throw new \LogicException('No request was sent');
        }

        return $request;
    }
}
