<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Client;

use BatteryIncludedSdk\Service\Response;
use Composer\InstalledVersions;

class ApiClient
{
    public const PACKAGE = 'batteryincluded/batteryincluded-php-sdk';

    private ?string $userAgent = null;

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $baseUrl,
        private string $collection,
        private string $apiKey,
    ) {
    }

    /**
     * User agent of the visitor for all following requests. Needed where `$_SERVER['HTTP_USER_AGENT']` is missing or
     * stale (PSR-7 applications, Swoole, RoadRunner, FrankenPHP workers), `null` returns to the detection.
     */
    public function setUserAgent(?string $userAgent): static
    {
        $this->userAgent = $userAgent;

        return $this;
    }

    public function getJson(string $urlPart): Response
    {
        $url = $this->baseUrl . $this->collection . $urlPart;

        return $this->httpClient->send($url, 'GET', $this->getHeaders('json'), '');
    }

    public function postJson(string $urlPart, string $data): Response
    {
        $url = $this->baseUrl . $this->collection . $urlPart;

        return $this->httpClient->send($url, 'POST', $this->getHeaders('json'), $data);
    }

    public function postNDJson(string $urlPart, string $data): Response
    {
        $url = $this->baseUrl . $this->collection . $urlPart;

        return $this->httpClient->send($url, 'POST', $this->getHeaders('x-ndjson'), $data);
    }

    public function patchNDJson(string $urlPart, string $data): Response
    {
        $url = $this->baseUrl . $this->collection . $urlPart;

        return $this->httpClient->send($url, 'PATCH', $this->getHeaders('x-ndjson'), $data);
    }

    public function deleteJson(string $urlPart, string $data): Response
    {
        $url = $this->baseUrl . $this->collection . $urlPart;

        return $this->httpClient->send($url, 'DELETE', $this->getHeaders('json'), $data);
    }

    /**
     * Version of the installed SDK, `dev` outside of composer.
     */
    public static function getVersion(): string
    {
        try {
            if (class_exists(InstalledVersions::class) && InstalledVersions::isInstalled(self::PACKAGE)) {
                return InstalledVersions::getPrettyVersion(self::PACKAGE) ?? 'dev';
            }
        } catch (\OutOfBoundsException) {
        }

        return 'dev';
    }

    private function getHeaders(string $contentType): array
    {
        return [
            'Content-Type: application/' . $contentType,
            'X-BI-API-KEY: ' . $this->apiKey,
            'User-Agent: ' . $this->getUserAgent(),
            // lets BatteryIncluded tell which SDK versions are still in use, the user agent may be the visitor's
            'X-BI-SDK: ' . self::getSdkIdentifier(),
        ];
    }

    /**
     * User agent of the visitor, BatteryIncluded evaluates it in its analytics: the one set with setUserAgent(), then
     * the one of the current web request, the SDK and PHP version without both (cli, cronjobs).
     */
    private function getUserAgent(): string
    {
        foreach ([$this->userAgent, $_SERVER['HTTP_USER_AGENT'] ?? null] as $userAgent) {
            if (!is_string($userAgent)) {
                continue;
            }

            // the value comes from the visitor: control characters would break out of the header line
            $userAgent = (string) preg_replace('/[\x00-\x1F\x7F]+/', '', $userAgent);

            if (preg_match('/\S/', $userAgent) === 1) {
                return $userAgent;
            }
        }

        return self::getSdkIdentifier();
    }

    /**
     * `batteryincluded-php-sdk/<version> php/<version>`
     */
    public static function getSdkIdentifier(): string
    {
        return 'batteryincluded-php-sdk/' . self::getVersion() . ' php/' . PHP_VERSION;
    }
}
