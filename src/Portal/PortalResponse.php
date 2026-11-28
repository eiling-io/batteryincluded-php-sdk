<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\AbstractPortalDto;
use BatteryIncludedSdk\Service\Response;

/**
 * Response of the portal api with its payload as DTO. Endpoints answer with one entry (getDto()) or a list
 * (getDtos()); getBody() still returns the plain array.
 *
 * @template T of AbstractPortalDto
 */
class PortalResponse extends Response
{
    /**
     * @param class-string<T> $dtoClass
     * @param string|null     $key      field of the body that holds the payload, the body itself without
     */
    public function __construct(string $responseRaw, int $statusCode, private string $dtoClass, private ?string $key = null)
    {
        parent::__construct($responseRaw, $statusCode);
    }

    /**
     * The entry of the response, `null` for errors and for endpoints that answer with a list.
     *
     * @return T|null
     */
    public function getDto(): ?AbstractPortalDto
    {
        $payload = $this->getPayload();
        if ($payload === [] || array_is_list($payload)) {
            return null;
        }

        return $this->dtoClass::fromArray($payload);
    }

    /**
     * The entries of the response, `[]` for errors and for endpoints that answer with one entry.
     *
     * @return T[]
     */
    public function getDtos(): array
    {
        $payload = $this->getPayload();

        return array_is_list($payload) ? $this->dtoClass::listFromArray($payload) : [];
    }

    private function getPayload(): array
    {
        $payload = $this->getBody();
        if ($this->key !== null) {
            $payload = $payload[$this->key] ?? [];
        }

        return is_array($payload) ? $payload : [];
    }
}
