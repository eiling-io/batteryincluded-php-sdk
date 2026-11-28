<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * How the portal renders the documents of the collection.
 */
class BrowseUiConfigDto extends AbstractPortalDto
{
    public function getCategory(): ?string
    {
        return $this->readString('category');
    }

    public function setCategory(?string $category): static
    {
        return $this->write('category', $category);
    }

    public function getImage(): ?string
    {
        return $this->readString('image');
    }

    public function setImage(?string $image): static
    {
        return $this->write('image', $image);
    }

    public function getTitles(): array
    {
        return $this->readArray('titles');
    }

    public function setTitles(array $titles): static
    {
        return $this->write('titles', $titles);
    }

    public function getTags(): array
    {
        return $this->readArray('tags');
    }

    public function setTags(array $tags): static
    {
        return $this->write('tags', $tags);
    }

    public function getMetrics(): array
    {
        return $this->readArray('metrics');
    }

    public function setMetrics(array $metrics): static
    {
        return $this->write('metrics', $metrics);
    }

    public function getTab(): ?string
    {
        return $this->readString('tab');
    }

    public function setTab(?string $tab): static
    {
        return $this->write('tab', $tab);
    }

    public function getBadges(): ?string
    {
        return $this->readString('badges');
    }

    public function setBadges(?string $badges): static
    {
        return $this->write('badges', $badges);
    }

    public function getRating(): ?string
    {
        return $this->readString('rating');
    }

    public function setRating(?string $rating): static
    {
        return $this->write('rating', $rating);
    }

    public function isMatches(): ?bool
    {
        return $this->readBool('matches');
    }

    public function setMatches(?bool $matches): static
    {
        return $this->write('matches', $matches);
    }
}
