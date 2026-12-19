<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Banner delivered with the result.
 */
class PromotionDto extends ExtensionDto
{
    protected const MAPS = ['trigger.filter'];

    public function __construct(string $name, string $url)
    {
        $this->data['data'] = ['name' => $name, 'url' => $url];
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
}
