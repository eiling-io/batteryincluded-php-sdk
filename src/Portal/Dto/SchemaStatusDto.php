<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Progress of a schema update.
 */
class SchemaStatusDto extends AbstractPortalDto
{
    public function getNumDocs(): ?int
    {
        return $this->readInt('numDocs');
    }

    public function getProgress(): int|float|null
    {
        return $this->readNumber('progress');
    }

    public function getNodes(): array
    {
        return $this->readArray('nodes');
    }

    public function isFinished(): bool
    {
        return ($this->getProgress() ?? 0) >= 100;
    }
}
