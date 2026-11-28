<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\OverrideDto;
use BatteryIncludedSdk\Service\Response;

/**
 * Manual overrides of a query: pin, hide or replace results.
 */
class OverrideService extends AbstractPortalService
{
    /**
     * @return PortalResponse<OverrideDto>
     */
    public function getOverrides(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('overrides')), OverrideDto::class);
    }

    /**
     * @return PortalResponse<OverrideDto>
     */
    public function getOverride(string $id): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('overrides', $id)), OverrideDto::class);
    }

    /**
     * Creates or updates an override, e.g. `(new OverrideDto('tv', 'tv', OverrideDto::MATCH_EXACT))->addInclude('PRODUCT-1', 1)`.
     *
     * @return PortalResponse<OverrideDto>
     */
    public function saveOverride(string $id, array|OverrideDto $override): PortalResponse
    {
        $response = $this->portalClient->put($this->path('overrides', $id), $this->payload($override, OverrideDto::class, 'id'));

        return $this->typed($response, OverrideDto::class);
    }

    public function deleteOverride(string $id): Response
    {
        return $this->portalClient->delete($this->path('overrides', $id));
    }
}
