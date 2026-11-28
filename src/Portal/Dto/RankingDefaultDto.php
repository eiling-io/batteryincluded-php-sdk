<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Default sort, optionally only for requests with the given variables.
 */
class RankingDefaultDto extends AbstractPortalDto
{
    protected const MAPS = ['variables'];

    /**
     * @param array<string, string> $variables
     */
    public function __construct(string $sort, array $variables = [])
    {
        $this->data['sort'] = $sort;
        if ($variables !== []) {
            $this->data['variables'] = $variables;
        }
    }

    public function getSort(): ?string
    {
        return $this->readString('sort');
    }

    public function setSort(?string $sort): static
    {
        return $this->write('sort', $sort);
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
}
