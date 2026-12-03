<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\ApiKeyDto;
use BatteryIncludedSdk\Service\Response;

/**
 * Scoped api keys: keys that are limited to filters and variables, e.g. one key per sales channel.
 */
class ApiKeyService extends AbstractPortalService
{
    /**
     * @return PortalResponse<ApiKeyDto>
     */
    public function getApiKeys(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('api-keys')), ApiKeyDto::class);
    }

    /**
     * @return PortalResponse<ApiKeyDto>
     */
    public function getApiKey(string $id): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('api-keys', $id)), ApiKeyDto::class);
    }

    /**
     * E.g. `(new ApiKeyDto('B2B'))->addVariable('locale', 'de')`, the response holds the key.
     *
     * @return PortalResponse<ApiKeyDto>
     */
    public function createApiKey(array|ApiKeyDto $apiKey): PortalResponse
    {
        $response = $this->portalClient->post($this->path('api-keys'), $this->payload($apiKey, ApiKeyDto::class, 'key'));

        return $this->typed($response, ApiKeyDto::class);
    }

    /**
     * @return PortalResponse<ApiKeyDto>
     */
    public function updateApiKey(string $id, array|ApiKeyDto $apiKey): PortalResponse
    {
        $response = $this->portalClient->put($this->path('api-keys', $id), $this->payload($apiKey, ApiKeyDto::class, 'key'));

        return $this->typed($response, ApiKeyDto::class);
    }

    public function deleteApiKey(string $id): Response
    {
        return $this->portalClient->delete($this->path('api-keys', $id));
    }

    /**
     * Replaces the secret of the key, the old one stops working.
     *
     * @return PortalResponse<ApiKeyDto>
     */
    public function rotateApiKey(string $id): PortalResponse
    {
        $response = $this->portalClient->post($this->path('api-keys/' . rawurlencode($id) . '/rotate'));

        return $this->typed($response, ApiKeyDto::class);
    }
}
