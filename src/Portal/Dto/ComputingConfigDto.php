<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Source and output fields of the computed scores.
 */
class ComputingConfigDto extends AbstractPortalDto
{
    public function getSourceCategory(): ?string
    {
        return $this->readString('source.category');
    }

    public function setSourceCategory(?string $sourceCategory): static
    {
        return $this->write('source.category', $sourceCategory);
    }

    public function getOutputSales(): ?string
    {
        return $this->readString('output.sales');
    }

    public function setOutputSales(?string $outputSales): static
    {
        return $this->write('output.sales', $outputSales);
    }

    public function getOutputViews(): ?string
    {
        return $this->readString('output.views');
    }

    public function setOutputViews(?string $outputViews): static
    {
        return $this->write('output.views', $outputViews);
    }

    public function getOutputScore(): ?string
    {
        return $this->readString('output.score');
    }

    public function setOutputScore(?string $outputScore): static
    {
        return $this->write('output.score', $outputScore);
    }
}
