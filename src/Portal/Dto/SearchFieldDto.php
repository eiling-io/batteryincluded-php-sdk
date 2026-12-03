<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * A searched field, its priority and typo tolerance.
 */
class SearchFieldDto extends AbstractPortalDto
{
    public function __construct(string $field, int|float $weight = 1, int $typos = 0)
    {
        $this->data = ['field' => $field, 'weight' => $weight, 'typos' => $typos];
    }

    public function getField(): ?string
    {
        return $this->readString('field');
    }

    public function setField(?string $field): static
    {
        return $this->write('field', $field);
    }

    public function getWeight(): int|float|null
    {
        return $this->readNumber('weight');
    }

    public function setWeight(int|float|null $weight): static
    {
        return $this->write('weight', $weight);
    }

    public function getTypos(): ?int
    {
        return $this->readInt('typos');
    }

    public function setTypos(?int $typos): static
    {
        return $this->write('typos', $typos);
    }

    public function getInfix(): mixed
    {
        return $this->read('infix');
    }

    public function setInfix(mixed $infix): static
    {
        return $this->write('infix', $infix);
    }
}
