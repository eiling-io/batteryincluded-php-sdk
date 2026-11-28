<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Grouping of the hits (variants). The api expects all four values, so read the configuration before changing it.
 */
class GroupingConfigDto extends AbstractPortalDto
{
    public function getGroupBy(): ?string
    {
        return $this->readString('groupBy');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setGroupBy(?string $groupBy): static
    {
        return $this->write('groupBy', $groupBy, true);
    }

    public function getSortBy(): ?string
    {
        return $this->readString('sortBy');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setSortBy(?string $sortBy): static
    {
        return $this->write('sortBy', $sortBy, true);
    }

    public function getSortOrder(): ?string
    {
        return $this->readString('sortOrder');
    }

    public function setSortOrder(?string $sortOrder): static
    {
        return $this->write('sortOrder', $sortOrder);
    }

    public function isSortSearchAlso(): ?bool
    {
        return $this->readBool('sortSearchAlso');
    }

    public function setSortSearchAlso(?bool $sortSearchAlso): static
    {
        return $this->write('sortSearchAlso', $sortSearchAlso);
    }
}
