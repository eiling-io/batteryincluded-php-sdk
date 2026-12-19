<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Scoped api key, limited to filters and variables.
 */
class ApiKeyDto extends AbstractPortalDto
{
    protected const MAPS = ['config.filters'];

    public function __construct(string $name)
    {
        $this->data['name'] = $name;
    }

    public function getKey(): ?string
    {
        return $this->readString('key');
    }

    public function getName(): ?string
    {
        return $this->readString('name');
    }

    public function setName(?string $name): static
    {
        return $this->write('name', $name);
    }

    public function getExpire(): ?int
    {
        return $this->readInt('expire');
    }

    public function setExpire(?int $expire): static
    {
        return $this->write('expire', $expire);
    }

    /**
     * @return array<string, mixed>
     */
    public function getFilters(): array
    {
        return $this->readArray('config.filters');
    }

    /**
     * @param array<string, mixed> $filters
     */
    public function setFilters(array $filters): static
    {
        return $this->write('config.filters', $filters);
    }

    public function getVariables(): array
    {
        return $this->readArray('config.variables');
    }

    public function setVariables(array $variables): static
    {
        return $this->write('config.variables', $variables);
    }

    /**
     * Limits the key to documents matching the filter.
     *
     * @param int|float|string[] $value
     */
    public function addFilter(string $field, string $comparison, int|float|array $value): static
    {
        return $this->setFilters([...$this->getFilters(), $field => ['comparison' => $comparison, 'value' => $value]]);
    }

    /**
     * Fixes a variable for every request with this key, e.g. `locale`.
     */
    public function addVariable(string $name, string $value): static
    {
        return $this->setVariables([...$this->getVariables(), ['name' => $name, 'value' => $value]]);
    }
}
