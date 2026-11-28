<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Code delivered with the result.
 */
class CodeDto extends ExtensionDto
{
    protected const MAPS = ['trigger.filter'];

    public function __construct(string $name, string $code)
    {
        $this->data['data'] = ['name' => $name, 'code' => $code];
    }

    public function getCode(): ?string
    {
        return $this->readString('data.code');
    }

    public function setCode(?string $code): static
    {
        return $this->write('data.code', $code);
    }
}
