<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * A customer the portal user has access to.
 */
class CustomerDto extends AbstractPortalDto
{
    public function getId(): ?string
    {
        return $this->readString('id');
    }

    public function getName(): ?string
    {
        return $this->readString('name');
    }
}
