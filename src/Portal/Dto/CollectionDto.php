<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * A collection of a customer with its api keys.
 */
class CollectionDto extends AbstractPortalDto
{
    public function getName(): ?string
    {
        return $this->readString('name');
    }

    public function getNumDocuments(): ?int
    {
        return $this->readInt('num_documents');
    }

    public function getTraffic(): ?string
    {
        return $this->readString('traffic');
    }

    public function getPublicApiKey(): ?string
    {
        return $this->readString('api.public');
    }

    public function getPrivateApiKey(): ?string
    {
        return $this->readString('api.private');
    }

    /**
     * @return string[]
     */
    public function getIntegrations(): array
    {
        return $this->readStrings('integrations');
    }
}
