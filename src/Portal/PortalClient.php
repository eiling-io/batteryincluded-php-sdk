<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Client\ApiClient;
use BatteryIncludedSdk\Client\HttpClientInterface;
use BatteryIncludedSdk\Exception\InvalidDocumentException;
use BatteryIncludedSdk\Portal\Dto\UserDto;
use BatteryIncludedSdk\Service\Response;

/**
 * Client of the portal api (https://api.batteryincluded.io/swagger/portal), which configures a collection: schema,
 * filters, relevance, synonyms, ... It is a separate api next to the one of ApiClient: it does not accept the api key
 * of the collection but the token of a portal user.
 */
class PortalClient
{
    public const BASE_URL = 'https://api.batteryincluded.io/portal/v1/';

    private const JSON_FLAGS = JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    private ?string $token = null;

    public function __construct(
        private HttpClientInterface $httpClient,
        private string $collection,
        private string $baseUrl = self::BASE_URL,
    ) {
    }

    /**
     * Logs in with the credentials of a portal user and keeps the token for all following requests. The api rejects
     * the password of users who log in with a passkey, use a dedicated user for the integration.
     */
    public function login(string $email, string $password): Response
    {
        // a stale token must not be sent with the credentials
        $this->token = null;

        $response = $this->post('auth/login', ['email' => $email, 'password' => $password]);
        $token = $response->getBody()['token'] ?? null;
        $this->token = is_string($token) && $token !== '' ? $token : null;

        if (!$response->isSuccessful() && $password !== '') {
            // the api no longer echoes the request body in a validation error; masking stays as a safeguard, because the
            // error message usually ends up in logs
            return new Response($this->maskSecret($response->getRawResponse(), $password), $response->getStatusCode());
        }

        return $response;
    }

    /**
     * The secret is searched in every level of escaping, an error message may carry json as string in json.
     */
    private function maskSecret(string $text, string $secret): string
    {
        $variants = $level = [$secret];
        for ($depth = 0; $depth < 2; ++$depth) {
            $escaped = [];
            foreach ($level as $variant) {
                // with and without escaped slashes and unicode, the api may use either
                $escaped[] = mb_substr((string) json_encode($variant), 1, -1);
                $escaped[] = mb_substr((string) json_encode($variant, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 1, -1);
            }
            $variants = [...$variants, ...$escaped];
            $level = $escaped;
        }
        // the longest variant first, a shorter one could be part of it
        usort($variants, static fn (string $a, string $b): int => mb_strlen($b) <=> mb_strlen($a));

        return str_replace($variants, '***', $text);
    }

    /**
     * Token of an earlier login(), it is valid for 8 hours and cannot be refreshed (the `refresh_token` of the login is
     * a legacy field), log in again afterwards. Lets a shop cache the token instead of logging in on
     * every request.
     */
    public function setToken(?string $token): static
    {
        $this->token = $token;

        return $this;
    }

    public function getToken(): ?string
    {
        return $this->token;
    }

    public function getCollection(): string
    {
        return $this->collection;
    }

    /**
     * The authenticated user with roles and customers.
     *
     * @return PortalResponse<UserDto>
     */
    public function getUser(): PortalResponse
    {
        $response = $this->get('auth/user');

        return new PortalResponse($response->getRawResponse(), $response->getStatusCode(), UserDto::class, 'user');
    }

    /**
     * Path of an endpoint of the collection, e.g. `collections/customer.my-shop/synonyms/tv`.
     */
    public function collectionPath(string $path, string|int|null $id = null): string
    {
        return 'collections/' . rawurlencode($this->collection) . '/' . $path
            . ($id === null ? '' : '/' . rawurlencode((string) $id));
    }

    public function get(string $path, array $query = []): Response
    {
        return $this->request('GET', $path, null, $query);
    }

    /**
     * @param array|object|null $body an empty json object has to be passed as object, an empty array is sent as `[]`
     *
     * @throws InvalidDocumentException
     */
    public function post(string $path, array|object|null $body = null, array $query = []): Response
    {
        return $this->request('POST', $path, $body, $query);
    }

    /**
     * @throws InvalidDocumentException
     */
    public function put(string $path, array|object|null $body = null): Response
    {
        return $this->request('PUT', $path, $body);
    }

    /**
     * @throws InvalidDocumentException
     */
    public function patch(string $path, array|object|null $body = null): Response
    {
        return $this->request('PATCH', $path, $body);
    }

    /**
     * @throws InvalidDocumentException
     */
    public function delete(string $path, array|object|null $body = null): Response
    {
        return $this->request('DELETE', $path, $body);
    }

    private function request(string $method, string $path, array|object|null $body = null, array $query = []): Response
    {
        $url = $this->baseUrl . $path;
        if ($query !== []) {
            $url .= '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986);
        }

        $headers = [
            'Accept: application/json',
            // requests of the portal api are made by the integration, there is no visitor whose user agent could be sent
            'User-Agent: ' . ApiClient::getSdkIdentifier(),
            'X-BI-SDK: ' . ApiClient::getSdkIdentifier(),
        ];
        if ($this->token !== null) {
            $headers[] = 'Authorization: Bearer ' . preg_replace('/[\x00-\x20\x7F]+/', '', $this->token);
        }

        $data = '';
        if ($body !== null) {
            // only requests with a body announce json, an empty json body would be rejected
            $headers[] = 'Content-Type: application/json';
            try {
                $data = json_encode($body, self::JSON_FLAGS);
            } catch (\JsonException $exception) {
                throw new InvalidDocumentException(sprintf('Body of %s %s cannot be encoded: %s', $method, $path, $exception->getMessage()), 0, $exception);
            }
        }

        return $this->httpClient->send($url, $method, $headers, $data);
    }
}
