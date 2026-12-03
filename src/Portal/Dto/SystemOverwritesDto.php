<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Low level search parameters. Only employees of BatteryIncluded may update them.
 */
class SystemOverwritesDto extends AbstractPortalDto
{
    protected const MAPS = ['browse'];

    /**
     * @return array<string, mixed>
     */
    public function getBrowse(): array
    {
        return $this->readArray('browse');
    }

    /**
     * @param array<string, mixed> $browse
     */
    public function setBrowse(array $browse): static
    {
        return $this->write('browse', $browse);
    }

    public function getBrowseOption(string $name): mixed
    {
        return $this->read('browse.' . $name);
    }

    /**
     * `null` resets the option to the default of the system.
     */
    public function setBrowseOption(string $name, bool|int|float|string|null $value): static
    {
        return $this->write('browse.' . $name, $value, true);
    }
}
