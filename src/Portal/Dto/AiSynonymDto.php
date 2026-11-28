<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Synonym suggested by the LLM, it becomes a synonym once accepted.
 */
class AiSynonymDto extends AbstractPortalDto
{
    public function getId(): ?int
    {
        return $this->readInt('id');
    }

    public function getRoot(): ?string
    {
        return $this->readString('root');
    }

    /**
     * @return string[]
     */
    public function getSynonyms(): array
    {
        return $this->readStrings('synonyms');
    }

    public function getConfidence(): int|float|null
    {
        return $this->readNumber('confidence');
    }

    public function getOrigin(): ?string
    {
        return $this->readString('origin');
    }

    public function getStatus(): ?string
    {
        return $this->readString('status');
    }
}
