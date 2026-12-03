<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Ranks documents matching the conditions.
 */
class RankingRuleDto extends AbstractPortalDto
{
    protected const MAPS = ['condition', 'variables'];

    public function __construct(string $name, int|float $rank)
    {
        $this->data = ['name' => $name, 'rank' => $rank, 'condition' => []];
    }

    public function getName(): ?string
    {
        return $this->readString('name');
    }

    public function setName(?string $name): static
    {
        return $this->write('name', $name);
    }

    public function getRank(): int|float|null
    {
        return $this->readNumber('rank');
    }

    public function setRank(int|float|null $rank): static
    {
        return $this->write('rank', $rank);
    }

    /**
     * @return array<string, mixed>
     */
    public function getCondition(): array
    {
        return $this->readArray('condition');
    }

    /**
     * @param array<string, mixed> $condition
     */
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

    public const COMPARISONS = ['equal', 'unequal', 'equal_and', 'greater', 'lower', 'between'];

    /**
     * @param int|float|array<int, string|int|float> $value
     */
    public function addCondition(string $field, string $comparison, int|float|array $value): static
    {
        $this->data['condition'] = [...$this->getCondition(), $field => ['comparison' => $comparison, 'value' => $value]];

        return $this;
    }
}
