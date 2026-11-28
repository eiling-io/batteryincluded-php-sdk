<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Sends the visitor to an url instead of the result.
 */
class RedirectDto extends ExtensionDto
{
    protected const MAPS = ['trigger.filter'];

    public function __construct(string $name, string $url)
    {
        $this->data['data'] = ['name' => $name, 'url' => $url, 'dynamic' => []];
    }

    public function getUrl(): ?string
    {
        return $this->readString('data.url');
    }

    public function setUrl(?string $url): static
    {
        return $this->write('data.url', $url);
    }

    public function getDynamic(): array
    {
        return $this->readArray('data.dynamic');
    }

    public function setDynamic(array $dynamic): static
    {
        return $this->write('data.dynamic', $dynamic);
    }

    /**
     * Another target for requests with the given variables, e.g. `['locale' => 'en']`.
     *
     * @param array<string, string> $variables
     */
    public function addDynamicUrl(string $url, array $variables): static
    {
        $pairs = [];
        foreach ($variables as $name => $value) {
            $pairs[] = ['name' => (string) $name, 'value' => (string) $value];
        }

        return $this->setDynamic([...$this->getDynamic(), ['url' => $url, 'variables' => $pairs]]);
    }
}
