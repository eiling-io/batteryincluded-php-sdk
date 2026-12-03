<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * The authenticated portal user.
 */
class UserDto extends AbstractPortalDto
{
    public function getName(): ?string
    {
        return $this->readString('name');
    }

    public function getEmail(): ?string
    {
        return $this->readString('email');
    }

    /**
     * @return string[]
     */
    public function getRoles(): array
    {
        return $this->readStrings('roles');
    }

    /**
     * @return string[]
     */
    public function getCustomers(): array
    {
        return $this->readStrings('customers');
    }

    public function isPasskeyRequired(): ?bool
    {
        return $this->readBool('passkey_required');
    }

    public function isPasskeySetupPending(): ?bool
    {
        return $this->readBool('passkey_setup_pending');
    }
}
