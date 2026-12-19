<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Schema of a collection.
 */
class SchemaDto extends AbstractPortalDto
{
    public function getName(): ?string
    {
        return $this->readString('name');
    }

    public function getNumDocuments(): ?int
    {
        return $this->readInt('num_documents');
    }

    /**
     * @return SchemaFieldDto[]
     */
    public function getFields(): array
    {
        return $this->readDtos('fields', SchemaFieldDto::class);
    }

    public function getField(string $name): ?SchemaFieldDto
    {
        foreach ($this->getFields() as $field) {
            if ($field->getName() === $name) {
                return $field;
            }
        }

        return null;
    }
}
