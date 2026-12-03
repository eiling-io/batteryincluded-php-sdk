<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Health check of the collection setup.
 */
class ChecklistDto extends AbstractPortalDto
{
    public function hasSchema(): ?bool
    {
        return $this->readBool('schema');
    }

    public function getFields(): ?int
    {
        return $this->readInt('fields');
    }

    public function getDocuments(): ?int
    {
        return $this->readInt('documents');
    }

    public function getFacetFields(): ?int
    {
        return $this->readInt('facetFields');
    }

    public function getSearchFields(): ?int
    {
        return $this->readInt('searchFields');
    }
}
