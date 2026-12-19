<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Without root all words are equal, with root only a search for the root finds the synonyms (one way).
 */
class SynonymDto extends AbstractPortalDto
{
    /**
     * @param string[] $synonyms
     */
    public function __construct(string $id, array $synonyms = [])
    {
        $this->data['id'] = $id;
        $this->data['synonyms'] = array_values($synonyms);
    }

    public function getId(): ?string
    {
        return $this->readString('id');
    }

    public function setId(?string $id): static
    {
        return $this->write('id', $id);
    }

    public function getRoot(): ?string
    {
        return $this->readString('root');
    }

    public function setRoot(?string $root): static
    {
        return $this->write('root', $root);
    }

    /**
     * @return string[]
     */
    public function getSynonyms(): array
    {
        return $this->readStrings('synonyms');
    }

    /**
     * @param string[] $synonyms
     */
    public function setSynonyms(array $synonyms): static
    {
        return $this->write('synonyms', array_values($synonyms));
    }

    public function getLocale(): ?string
    {
        return $this->readString('locale');
    }

    public function setLocale(?string $locale): static
    {
        return $this->write('locale', $locale);
    }
}
