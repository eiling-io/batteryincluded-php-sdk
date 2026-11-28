<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Changes the result of the triggering requests: query, filter, sort, boosted, included and excluded documents.
 */
class OverruleDto extends ExtensionDto
{
    protected const MAPS = ['data.filter', 'trigger.filter'];

    public function __construct(string $name)
    {
        $this->data['data'] = ['name' => $name];
    }

    public function getMode(): ?string
    {
        return $this->readString('data.mode');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setMode(?string $mode): static
    {
        return $this->write('data.mode', $mode, true);
    }

    public function getQ(): ?string
    {
        return $this->readString('data.q');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setQ(?string $q): static
    {
        return $this->write('data.q', $q, true);
    }

    public function getExcludes(): array
    {
        return $this->readArray('data.excludes');
    }

    public function setExcludes(array $excludes): static
    {
        return $this->write('data.excludes', $excludes);
    }

    public function getIncludes(): array
    {
        return $this->readArray('data.includes');
    }

    public function setIncludes(array $includes): static
    {
        return $this->write('data.includes', $includes);
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilter(): array
    {
        return $this->readArray('data.filter');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     * @param array<string, mixed>|null $filter
     */
    public function setFilter(?array $filter): static
    {
        return $this->write('data.filter', $filter, true);
    }

    public function getBoost(): array
    {
        return $this->readArray('data.boost');
    }

    public function setBoost(array $boost): static
    {
        return $this->write('data.boost', $boost);
    }

    public function getSort(): ?string
    {
        return $this->readString('data.sort');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setSort(?string $sort): static
    {
        return $this->write('data.sort', $sort, true);
    }

    public function getGroup(): ?string
    {
        return $this->readString('data.group');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setGroup(?string $group): static
    {
        return $this->write('data.group', $group, true);
    }

    public function isStopProcessing(): ?bool
    {
        return $this->readBool('data.stop_processing');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setStopProcessing(?bool $stopProcessing): static
    {
        return $this->write('data.stop_processing', $stopProcessing, true);
    }
}
