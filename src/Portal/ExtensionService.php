<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\CodeDto;
use BatteryIncludedSdk\Portal\Dto\ExtensionDto;
use BatteryIncludedSdk\Portal\Dto\OverruleDto;
use BatteryIncludedSdk\Portal\Dto\PromotionDto;
use BatteryIncludedSdk\Portal\Dto\RedirectDto;
use BatteryIncludedSdk\Portal\Dto\TeaserDto;
use BatteryIncludedSdk\Service\Response;

/**
 * Entries that are triggered by a query, filter or variable and optionally limited to a period: redirects,
 * promotions, teasers, codes and overrules. All of them share `active` and `trigger`, only `data` differs per type.
 *
 * @template T of ExtensionDto
 */
class ExtensionService extends AbstractPortalService
{
    public const REDIRECTS = 'redirects';

    public const PROMOTIONS = 'promotions';

    public const TEASER = 'teaser';

    public const CODES = 'codes';

    public const OVERRULES = 'overrules';

    private const DTO_CLASSES = [
        self::REDIRECTS => RedirectDto::class,
        self::PROMOTIONS => PromotionDto::class,
        self::TEASER => TeaserDto::class,
        self::CODES => CodeDto::class,
        self::OVERRULES => OverruleDto::class,
    ];

    /**
     * @var class-string<T>
     */
    private string $dtoClass;

    public function __construct(PortalClient $portalClient, protected string $type)
    {
        if (!isset(self::DTO_CLASSES[$type])) {
            throw new \InvalidArgumentException(sprintf('Unknown extension type "%s", expected one of: %s', $type, implode(', ', array_keys(self::DTO_CLASSES))));
        }

        /** @var class-string<T> $dtoClass */
        $dtoClass = self::DTO_CLASSES[$type];
        $this->dtoClass = $dtoClass;

        parent::__construct($portalClient);
    }

    /**
     * @return self<RedirectDto>
     */
    public static function redirects(PortalClient $portalClient): self
    {
        /** @var self<RedirectDto> $service */
        $service = new self($portalClient, self::REDIRECTS);

        return $service;
    }

    /**
     * @return self<PromotionDto>
     */
    public static function promotions(PortalClient $portalClient): self
    {
        /** @var self<PromotionDto> $service */
        $service = new self($portalClient, self::PROMOTIONS);

        return $service;
    }

    /**
     * @return self<TeaserDto>
     */
    public static function teasers(PortalClient $portalClient): self
    {
        /** @var self<TeaserDto> $service */
        $service = new self($portalClient, self::TEASER);

        return $service;
    }

    /**
     * @return self<CodeDto>
     */
    public static function codes(PortalClient $portalClient): self
    {
        /** @var self<CodeDto> $service */
        $service = new self($portalClient, self::CODES);

        return $service;
    }

    /**
     * The entries of the list are not complete (the trigger filter is missing), getEntry() returns the whole entry.
     *
     * @return PortalResponse<T>
     */
    public function getEntries(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path($this->type) . '/'), $this->dtoClass);
    }

    /**
     * @return PortalResponse<T>
     */
    public function getEntry(string $id): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path($this->type, $id)), $this->dtoClass);
    }

    /**
     * @param T|array $entry
     *
     * @return PortalResponse<T>
     */
    public function createEntry(array|ExtensionDto $entry): PortalResponse
    {
        $response = $this->portalClient->post($this->path($this->type) . '/', $this->payload($entry, $this->dtoClass, 'id', 'modified'));

        return $this->typed($response, $this->dtoClass);
    }

    /**
     * Replaces the period and the trigger of the entry, the api merges `data`: fields that are not sent keep their value.
     *
     * @param T|array $entry
     *
     * @return PortalResponse<T>
     */
    public function updateEntry(string $id, array|ExtensionDto $entry): PortalResponse
    {
        $response = $this->portalClient->put($this->path($this->type, $id), $this->payload($entry, $this->dtoClass, 'id', 'modified'));

        return $this->typed($response, $this->dtoClass);
    }

    public function deleteEntry(string $id): Response
    {
        return $this->portalClient->delete($this->path($this->type, $id));
    }
}
