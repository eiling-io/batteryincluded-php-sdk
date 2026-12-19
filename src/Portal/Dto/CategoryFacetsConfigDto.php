<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Category field and the filters shown per category.
 */
class CategoryFacetsConfigDto extends AbstractPortalDto
{
    protected const MAPS = ['entries.*.variables'];

    public function __construct(string $field)
    {
        $this->data = ['field' => $field, 'entries' => []];
    }

    public function getField(): ?string
    {
        return $this->readString('field');
    }

    public function setField(?string $field): static
    {
        return $this->write('field', $field);
    }

    /**
     * @return CategoryFacetsEntryDto[]
     */
    public function getEntries(): array
    {
        return $this->readDtos('entries', CategoryFacetsEntryDto::class);
    }

    /**
     * @param array<int, CategoryFacetsEntryDto|array> $entries
     */
    public function setEntries(array $entries): static
    {
        return $this->write('entries', array_values($entries));
    }

    public function addEntry(CategoryFacetsEntryDto $item): static
    {
        return $this->write('entries', [...$this->getEntries(), $item]);
    }
}
