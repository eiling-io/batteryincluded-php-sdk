<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * A filter computed from another field.
 */
class ComputedFacetDto extends AbstractPortalDto
{
    protected const MAPS = ['values.*.variables'];

    public function __construct(string $sourceField, ?string $type = null)
    {
        $this->data = ['sourceField' => $sourceField, 'values' => []];
        $this->setType($type);
    }

    public function getId(): ?int
    {
        return $this->readInt('id');
    }

    public function getSourceField(): ?string
    {
        return $this->readString('sourceField');
    }

    public function setSourceField(?string $sourceField): static
    {
        return $this->write('sourceField', $sourceField);
    }

    public function getType(): ?string
    {
        return $this->readString('type');
    }

    public function setType(?string $type): static
    {
        return $this->write('type', $type);
    }

    public function isUseMetadata(): ?bool
    {
        return $this->readBool('useMetadata');
    }

    public function setUseMetadata(?bool $useMetadata): static
    {
        return $this->write('useMetadata', $useMetadata);
    }

    /**
     * @return ComputedFacetValueDto[]
     */
    public function getValues(): array
    {
        return $this->readDtos('values', ComputedFacetValueDto::class);
    }

    /**
     * @param array<int, ComputedFacetValueDto|array> $values
     */
    public function setValues(array $values): static
    {
        return $this->write('values', array_values($values));
    }

    public function addValue(ComputedFacetValueDto $item): static
    {
        return $this->write('values', [...$this->getValues(), $item]);
    }

    public const TYPE_VALUE = 'value';

    public const TYPE_RANGE = 'range';

    public const TYPE_TREE = 'tree';

    public function toArray(): array
    {
        $data = parent::toArray();
        if (isset($data['values']) && is_array($data['values'])) {
            // also for values that were never read as DTO
            $data['values'] = array_map(
                static fn (mixed $value): mixed => is_array($value) ? ComputedFacetValueDto::withoutOpenBounds($value) : $value,
                $data['values']
            );
        }

        return $data;
    }
}
