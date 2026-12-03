<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Entry triggered by a query, filter or variable, optionally limited to a period. Base of redirects, promotions, teasers, codes and overrules, which differ in `data`.
 */
class ExtensionDto extends AbstractPortalDto
{
    protected const MAPS = ['trigger.filter'];

    public function getId(): ?string
    {
        return $this->readString('id');
    }

    public function getModified(): ?int
    {
        return $this->readInt('modified');
    }

    public function getActiveFrom(): ?int
    {
        return $this->readInt('active.from');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setActiveFrom(?int $activeFrom): static
    {
        return $this->write('active.from', $activeFrom, true);
    }

    public function getActiveTill(): ?int
    {
        return $this->readInt('active.till');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setActiveTill(?int $activeTill): static
    {
        return $this->write('active.till', $activeTill, true);
    }

    /**
     * @return string[]
     */
    public function getQueries(): array
    {
        return $this->readStrings('trigger.query');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     * @param string[]|null $queries
     */
    public function setQueries(?array $queries): static
    {
        return $this->write('trigger.query', $queries === null ? null : array_values($queries), true);
    }

    /**
     * @return array<string, mixed>
     */
    public function getTriggerFilter(): array
    {
        return $this->readArray('trigger.filter');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     * @param array<string, mixed>|null $triggerFilter
     */
    public function setTriggerFilter(?array $triggerFilter): static
    {
        return $this->write('trigger.filter', $triggerFilter, true);
    }

    public function getTriggerVariables(): array
    {
        return $this->readArray('trigger.variables');
    }

    public function setTriggerVariables(array $triggerVariables): static
    {
        return $this->write('trigger.variables', $triggerVariables);
    }

    public function getName(): ?string
    {
        return $this->readString('data.name');
    }

    public function setName(?string $name): static
    {
        return $this->write('data.name', $name);
    }

    public function getData(): array
    {
        return $this->readArray('data');
    }

    public function setData(array $data): static
    {
        return $this->write('data', $data);
    }

    /**
     * `active` needs both ends and `trigger` its query, even if they are not limited.
     */
    public function toArray(): array
    {
        $data = parent::toArray();
        if (isset($data['active']) && is_array($data['active'])) {
            $data['active'] += ['from' => null, 'till' => null];
        }
        if (isset($data['trigger']) && is_array($data['trigger'])) {
            $data['trigger'] += ['query' => null];
        }

        return $data;
    }
}
