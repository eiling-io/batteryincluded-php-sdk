<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * A collection variable such as `locale`.
 */
class VariableDto extends AbstractPortalDto
{
    /**
     * @param string[] $root
     */
    public function __construct(string $name, string $default, array $root = [])
    {
        $this->data = ['name' => $name, 'default' => $default, 'root' => array_values($root)];
    }

    public function getName(): ?string
    {
        return $this->readString('name');
    }

    public function setName(?string $name): static
    {
        return $this->write('name', $name);
    }

    public function getDefault(): ?string
    {
        return $this->readString('default');
    }

    public function setDefault(?string $default): static
    {
        return $this->write('default', $default);
    }

    /**
     * @return string[]
     */
    public function getRoot(): array
    {
        return $this->readStrings('root');
    }

    /**
     * @param string[] $root
     */
    public function setRoot(array $root): static
    {
        return $this->write('root', array_values($root));
    }

    public function getTitle(): ?string
    {
        return $this->readString('title');
    }

    public function setTitle(?string $title): static
    {
        return $this->write('title', $title);
    }

    /**
     * @return string[]
     */
    public function getValues(): array
    {
        return $this->readStrings('values');
    }

    /**
     * @param string[] $values
     */
    public function setValues(array $values): static
    {
        return $this->write('values', array_values($values));
    }
}
