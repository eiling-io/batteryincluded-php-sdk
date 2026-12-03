<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Teaser delivered within the result.
 */
class TeaserDto extends ExtensionDto
{
    protected const MAPS = ['trigger.filter'];

    public function __construct(string $name)
    {
        $this->data['data'] = ['name' => $name];
    }

    public function getUrl(): ?string
    {
        return $this->readString('data.url');
    }

    public function setUrl(?string $url): static
    {
        return $this->write('data.url', $url);
    }

    public function getImageDesktop(): ?string
    {
        return $this->readString('data.image.desktop');
    }

    public function setImageDesktop(?string $imageDesktop): static
    {
        return $this->write('data.image.desktop', $imageDesktop);
    }

    public function getImageMobile(): ?string
    {
        return $this->readString('data.image.mobile');
    }

    public function setImageMobile(?string $imageMobile): static
    {
        return $this->write('data.image.mobile', $imageMobile);
    }

    public function getImageAlt(): ?string
    {
        return $this->readString('data.image.alt');
    }

    public function setImageAlt(?string $imageAlt): static
    {
        return $this->write('data.image.alt', $imageAlt);
    }

    public function getFormat(): ?string
    {
        return $this->readString('data.format');
    }

    public function setFormat(?string $format): static
    {
        return $this->write('data.format', $format);
    }

    public function getCode(): ?string
    {
        return $this->readString('data.code');
    }

    public function setCode(?string $code): static
    {
        return $this->write('data.code', $code);
    }

    public function getPosition(): mixed
    {
        return $this->read('data.position');
    }

    public function setPosition(mixed $position): static
    {
        return $this->write('data.position', $position);
    }

    public function getItemType(): ?string
    {
        return $this->readString('data.itemType');
    }

    public function setItemType(?string $itemType): static
    {
        return $this->write('data.itemType', $itemType);
    }

    public function getItemId(): ?string
    {
        return $this->readString('data.itemId');
    }

    public function setItemId(?string $itemId): static
    {
        return $this->write('data.itemId', $itemId);
    }
}
