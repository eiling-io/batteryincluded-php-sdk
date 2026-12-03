<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Filters shown for a category. The category is the full path joined by " > ", "*" is the virtual root.
 */
class CategoryFacetsEntryDto extends AbstractPortalDto
{
    protected const MAPS = ['variables'];

    /**
     * @param string[] $facets
     */
    public function __construct(string $category, array $facets = [])
    {
        $this->data = ['category' => $category, 'facets' => array_values($facets)];
    }

    public function getCategory(): ?string
    {
        return $this->readString('category');
    }

    public function setCategory(?string $category): static
    {
        return $this->write('category', $category);
    }

    /**
     * @return string[]
     */
    public function getFacets(): array
    {
        return $this->readStrings('facets');
    }

    /**
     * @param string[] $facets
     */
    public function setFacets(array $facets): static
    {
        return $this->write('facets', array_values($facets));
    }

    /**
     * @return array<string, mixed>
     */
    public function getVariables(): array
    {
        return $this->readArray('variables');
    }

    /**
     * @param array<string, mixed> $variables
     */
    public function setVariables(array $variables): static
    {
        return $this->write('variables', $variables);
    }
}
