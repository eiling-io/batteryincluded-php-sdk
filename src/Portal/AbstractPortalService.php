<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\AbstractPortalDto;
use BatteryIncludedSdk\Service\Response;

abstract class AbstractPortalService
{
    public function __construct(protected PortalClient $portalClient)
    {
    }

    protected function path(string $path, string|int|null $id = null): string
    {
        return $this->portalClient->collectionPath($path, $id);
    }

    /**
     * @template T of AbstractPortalDto
     *
     * @param class-string<T> $dtoClass
     *
     * @return PortalResponse<T>
     */
    protected function typed(Response $response, string $dtoClass): PortalResponse
    {
        return new PortalResponse($response->getRawResponse(), $response->getStatusCode(), $dtoClass);
    }

    /**
     * Arrays are sent through the DTO as well, it knows which empty values are json objects. Fields the api only
     * returns (the id of the url, timestamps) are removed, so an entry that was read can be sent back.
     *
     * @param class-string<AbstractPortalDto> $dtoClass
     */
    protected function payload(array|AbstractPortalDto $payload, string $dtoClass, string ...$readOnly): AbstractPortalDto
    {
        $dto = $payload instanceof AbstractPortalDto ? $payload : $dtoClass::fromArray($payload);

        return $readOnly === [] ? $dto : $dto->without(...$readOnly);
    }

    /**
     * @param class-string<AbstractPortalDto> $dtoClass
     */
    protected function payloads(array $items, string $dtoClass): array
    {
        return array_map(
            static fn (mixed $item): mixed => is_array($item) ? $dtoClass::fromArray($item) : $item,
            array_values($items)
        );
    }
}
