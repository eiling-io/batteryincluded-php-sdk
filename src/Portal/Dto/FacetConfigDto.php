<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * A filter of the result, its type and position.
 */
class FacetConfigDto extends AbstractPortalDto
{
    protected const MAPS = ['valueOrder.*.variables'];

    public function __construct(string $id, int $order, ?string $type = null)
    {
        $this->data = ['id' => $id, 'order' => $order];
        $this->setType($type);
    }

    public function getId(): ?string
    {
        return $this->readString('id');
    }

    public function setId(?string $id): static
    {
        return $this->write('id', $id);
    }

    public function getOrder(): ?int
    {
        return $this->readInt('order');
    }

    public function setOrder(?int $order): static
    {
        return $this->write('order', $order);
    }

    public function getType(): ?string
    {
        return $this->readString('type');
    }

    public function setType(?string $type): static
    {
        return $this->write('type', $type);
    }

    public function isExtended(): ?bool
    {
        return $this->readBool('extended');
    }

    public function setExtended(?bool $extended): static
    {
        return $this->write('extended', $extended);
    }

    public function isFilterValuesByInput(): ?bool
    {
        return $this->readBool('filter_values_by_input');
    }

    public function setFilterValuesByInput(?bool $filterValuesByInput): static
    {
        return $this->write('filter_values_by_input', $filterValuesByInput);
    }

    public function getSort(): ?string
    {
        return $this->readString('sort');
    }

    public function setSort(?string $sort): static
    {
        return $this->write('sort', $sort);
    }

    public function getValueOrder(): array
    {
        return $this->readArray('valueOrder');
    }

    public function setValueOrder(array $valueOrder): static
    {
        return $this->write('valueOrder', $valueOrder);
    }

    public function getOperator(): ?string
    {
        return $this->readString('operator');
    }

    public function setOperator(?string $operator): static
    {
        return $this->write('operator', $operator);
    }

    public const TYPE_SELECT = 'select';

    public const TYPE_TREE = 'tree';

    public const TYPE_RANGE = 'range';

    public const TYPE_RATING = 'rating';

    public const TYPE_BOOLEAN = 'boolean';

    public const TYPE_DATE = 'date';

    public const TYPE_IGNORE = 'ignore';

    public const OPERATOR_OR = 'OR';

    public const OPERATOR_AND = 'AND';
}
