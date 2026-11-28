<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\CollectionDto;
use BatteryIncludedSdk\Portal\Dto\CustomerDto;

/**
 * Customers and collections the portal user has access to. Independent of the collection of the PortalClient.
 */
class CustomerService extends AbstractPortalService
{
    /**
     * @return PortalResponse<CustomerDto>
     */
    public function getCustomers(): PortalResponse
    {
        return $this->typed($this->portalClient->get('customers/'), CustomerDto::class);
    }

    /**
     * @return PortalResponse<CustomerDto>
     */
    public function getCustomer(string $customer): PortalResponse
    {
        return $this->typed($this->portalClient->get('customers/' . rawurlencode($customer)), CustomerDto::class);
    }

    /**
     * The collections with their api keys.
     *
     * @return PortalResponse<CollectionDto>
     */
    public function getCollections(string $customer): PortalResponse
    {
        return $this->typed($this->portalClient->get('customers/' . rawurlencode($customer) . '/collections'), CollectionDto::class);
    }
}
