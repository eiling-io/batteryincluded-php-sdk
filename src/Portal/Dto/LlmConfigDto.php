<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * LLM of the collection.
 */
class LlmConfigDto extends AbstractPortalDto
{
    public function getModelId(): ?string
    {
        return $this->readString('model_id');
    }

    public function setModelId(?string $modelId): static
    {
        return $this->write('model_id', $modelId);
    }

    public function isAiSynonyms(): ?bool
    {
        return $this->readBool('aiSynonyms');
    }

    public function setAiSynonyms(?bool $aiSynonyms): static
    {
        return $this->write('aiSynonyms', $aiSynonyms);
    }
}
