<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * A field of the collection schema. Only the values that are set are sent, so an update changes nothing else.
 */
class SchemaFieldDto extends AbstractPortalDto
{
    public function __construct(string $name)
    {
        $this->data['name'] = $name;
    }

    public function getName(): ?string
    {
        return $this->readString('name');
    }

    public function setName(?string $name): static
    {
        return $this->write('name', $name);
    }

    public function getType(): ?string
    {
        return $this->readString('type');
    }

    public function setType(?string $type): static
    {
        return $this->write('type', $type);
    }

    public function isFacet(): ?bool
    {
        return $this->readBool('facet');
    }

    public function setFacet(?bool $facet): static
    {
        return $this->write('facet', $facet);
    }

    public function isOptional(): ?bool
    {
        return $this->readBool('optional');
    }

    public function setOptional(?bool $optional): static
    {
        return $this->write('optional', $optional);
    }

    public function isSort(): ?bool
    {
        return $this->readBool('sort');
    }

    public function setSort(?bool $sort): static
    {
        return $this->write('sort', $sort);
    }

    public function isIndex(): ?bool
    {
        return $this->readBool('index');
    }

    public function setIndex(?bool $index): static
    {
        return $this->write('index', $index);
    }

    public function isInfix(): ?bool
    {
        return $this->readBool('infix');
    }

    public function setInfix(?bool $infix): static
    {
        return $this->write('infix', $infix);
    }

    public function isStem(): ?bool
    {
        return $this->readBool('stem');
    }

    public function setStem(?bool $stem): static
    {
        return $this->write('stem', $stem);
    }

    public function getLocale(): ?string
    {
        return $this->readString('locale');
    }

    /**
     * `null` is sent as value, it does not remove the field.
     */
    public function setLocale(?string $locale): static
    {
        return $this->write('locale', $locale, true);
    }

    public function getLabel(): ?string
    {
        return $this->readString('label');
    }

    public function setLabel(?string $label): static
    {
        return $this->write('label', $label);
    }

    public function getUnit(): ?string
    {
        return $this->readString('unit');
    }

    public function setUnit(?string $unit): static
    {
        return $this->write('unit', $unit);
    }

    public function getEmbed(): array
    {
        return $this->readArray('embed');
    }

    public function setEmbed(array $embed): static
    {
        return $this->write('embed', $embed);
    }

    /**
     * @return string[]
     */
    public function getSymbolsToIndex(): array
    {
        return $this->readStrings('symbols_to_index');
    }

    /**
     * @param string[] $symbolsToIndex
     */
    public function setSymbolsToIndex(array $symbolsToIndex): static
    {
        return $this->write('symbols_to_index', array_values($symbolsToIndex));
    }

    /**
     * @return string[]
     */
    public function getTokenSeparators(): array
    {
        return $this->readStrings('token_separators');
    }

    /**
     * @param string[] $tokenSeparators
     */
    public function setTokenSeparators(array $tokenSeparators): static
    {
        return $this->write('token_separators', array_values($tokenSeparators));
    }

    public function isDrop(): ?bool
    {
        return $this->readBool('drop');
    }

    public function setDrop(?bool $drop): static
    {
        return $this->write('drop', $drop);
    }
}
