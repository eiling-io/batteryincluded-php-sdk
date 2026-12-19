<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Pdp;

use BatteryIncludedSdk\Availability\AvailabilityResolver;
use BatteryIncludedSdk\I18n\I18nResolver;
use BatteryIncludedSdk\Service\Response;

class PdpResponse extends Response
{
    /**
     * @param string|null $locale       requested locale, its translations are merged into the documents like in
     *                                  BrowseResponse::getHits()
     * @param string|null $availability requested availability scope, merged after the translations
     */
    public function __construct(
        string $responseRaw,
        int $statusCode,
        private ?string $locale = null,
        private ?string $availability = null,
    ) {
        parent::__construct($responseRaw, $statusCode);
    }

    /**
     * The document with translations and availability merged into its payload, [] if it was not found.
     */
    public function getDocument(): array
    {
        $document = $this->getRawDocument();

        return $document === [] ? [] : $this->resolve([$document])[0];
    }

    /**
     * The document as delivered by the api, including the untouched _i18n and _availability nodes.
     */
    public function getRawDocument(): array
    {
        $document = $this->getBody()['document'] ?? null;

        return is_array($document) ? $document : [];
    }

    /**
     * AI generated selling phrase, null if none was generated for the document.
     */
    public function getCatcher(): ?string
    {
        $catcher = $this->getAi()['catcher'] ?? null;

        return is_string($catcher) && $catcher !== '' ? $catcher : null;
    }

    /**
     * Badge of the document, `name` is e.g. `bestseller` or `tip` within `category`. Null without a badge.
     *
     * @return array{name: string, category: string|null}|null
     */
    public function getPick(): ?array
    {
        $pick = $this->getAi()['pick'] ?? null;
        if (!is_array($pick) || !is_string($pick['name'] ?? null) || $pick['name'] === '') {
            return null;
        }

        return ['name' => $pick['name'], 'category' => is_string($pick['category'] ?? null) ? $pick['category'] : null];
    }

    /**
     * Variants of the product group, sorted like in browse: `id`, `active` (the requested document), `label` for a
     * dropdown and the resolved `document`. Empty if the block was not requested or the document has no variants.
     */
    public function getVariants(): array
    {
        $variants = $this->getBody()['variants'] ?? null;
        $items = is_array($variants) ? ($variants['items'] ?? null) : null;

        return is_array($items) ? $this->resolve(array_values(array_filter($items, 'is_array'))) : [];
    }

    /**
     * Recommendations with resolved documents, grouped like RecommendationsResponse::getRecommendations().
     * All groups are empty if the block was not requested.
     *
     * @return array{related: array, also: array, together: array}
     */
    public function getRecommendations(): array
    {
        $recommendations = $this->getBody()['recommendations'] ?? null;
        $groups = ['related' => [], 'also' => [], 'together' => []];
        foreach ($groups as $type => $empty) {
            $items = is_array($recommendations) ? ($recommendations[$type] ?? null) : null;
            if (is_array($items)) {
                $groups[$type] = $this->resolve(array_values(array_filter($items, 'is_array')));
            }
        }

        return $groups;
    }

    public function getLocale(): ?string
    {
        return $this->locale;
    }

    public function getAvailability(): ?string
    {
        return $this->availability;
    }

    private function getAi(): array
    {
        $ai = $this->getBody()['ai'] ?? null;

        return is_array($ai) ? $ai : [];
    }

    /**
     * Translations first, then the availability, like BrowseResponse::getHits(). Without a locale the api delivers
     * all locales, so the documents stay untouched.
     */
    private function resolve(array $hits): array
    {
        if ($this->locale !== null) {
            $hits = I18nResolver::resolveHits($hits, $this->locale);
        }

        if ($this->availability !== null) {
            $hits = AvailabilityResolver::resolveHits($hits, $this->availability);
        }

        return $hits;
    }
}
