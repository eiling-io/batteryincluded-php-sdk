<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * A value of a computed facet. The condition is a list of source values or a range `['from' => 10, 'till' => 20]`,
 * leave out `from` or `till` for an open end.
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

    public function toArray(): array
    {
        return self::withoutOpenBounds(parent::toArray());
    }

    /**
     * The api returns the open end of a range as `null`, but rejects `null` in an update. An open end is left out.
     *
     * @internal
     */
    public static function withoutOpenBounds(array $value): array
    {
        $condition = $value['condition'] ?? null;
        if (is_array($condition) && !array_is_list($condition)) {
            foreach (['from', 'till'] as $bound) {
                if (array_key_exists($bound, $condition) && $condition[$bound] === null) {
                    unset($value['condition'][$bound]);
                }
            }
        }

        return $value;
    }
}
