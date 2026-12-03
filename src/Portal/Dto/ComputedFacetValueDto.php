<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * A value of a computed facet. The condition is a list of source values or a range `['from' => 10, 'till' => 20]`,
 * `from` or `till` is `null` or left out for an open end.
 */
class ComputedFacetValueDto extends AbstractPortalDto
{
    protected const MAPS = ['variables'];

    public function __construct(string $value, array $condition = [])
    {
        $this->data['value'] = $value;
        if ($condition !== []) {
            $this->data['condition'] = $condition;
        }
    }

    public function getValue(): ?string
    {
        return $this->readString('value');
    }

    public function setValue(?string $value): static
    {
        return $this->write('value', $value);
    }

    public function getCondition(): array
    {
        return $this->readArray('condition');
    }

    public function setCondition(array $condition): static
    {
        return $this->write('condition', $condition);
    }

    /**
     * @return array<string, mixed>
     */
    public function getVariables(): array
    {
        return $this->readArray('variables');
    }

    /**
     * @param array<string, mixed> $variables
     */
    public function setVariables(array $variables): static
    {
        return $this->write('variables', $variables);
    }

    public function getMetadata(): mixed
    {
        return $this->read('metadata');
    }

    public function setMetadata(mixed $metadata): static
    {
        return $this->write('metadata', $metadata);
    }
}
