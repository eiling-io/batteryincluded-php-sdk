<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Default sorts and ranking rules.
 */
class RankingConfigDto extends AbstractPortalDto
{
    protected const MAPS = ['default.*.variables', 'rules.*.condition', 'rules.*.variables'];

    public function __construct()
    {
        $this->data = ['default' => [], 'rules' => []];
    }

    /**
     * @return RankingDefaultDto[]
     */
    public function getDefault(): array
    {
        return $this->readDtos('default', RankingDefaultDto::class);
    }

    /**
     * @param array<int, RankingDefaultDto|array> $default
     */
    public function setDefault(array $default): static
    {
        return $this->write('default', array_values($default));
    }

    public function addDefault(RankingDefaultDto $item): static
    {
        return $this->write('default', [...$this->getDefault(), $item]);
    }

    /**
     * @return RankingRuleDto[]
     */
    public function getRules(): array
    {
        return $this->readDtos('rules', RankingRuleDto::class);
    }

    /**
     * @param array<int, RankingRuleDto|array> $rules
     */
    public function setRules(array $rules): static
    {
        return $this->write('rules', array_values($rules));
    }

    public function addRule(RankingRuleDto $item): static
    {
        return $this->write('rules', [...$this->getRules(), $item]);
    }
}
