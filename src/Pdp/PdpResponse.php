<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Pdp;

use BatteryIncludedSdk\Service\Response;

class PdpResponse extends Response
{
    /**
     * Decoded body, [] for every error response (unknown id, missing id), so the response renders empty.
     */
    public function getBody(): array
    {
        if ($this->getStatusCode() < 200 || $this->getStatusCode() >= 300) {
            return [];
        }

        $body = json_decode($this->getRawResponse(), true);

        return is_array($body) ? $body : [];
    }

    /**
     * The document as delivered by the api, [] if it was not found.
     */
    public function getDocument(): array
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
     * dropdown and the `document`. Empty if the block was not requested or the document has no variants.
     */
    public function getVariants(): array
    {
        $variants = $this->getBody()['variants'] ?? null;
        $items = is_array($variants) ? ($variants['items'] ?? null) : null;

        return is_array($items) ? array_values(array_filter($items, 'is_array')) : [];
    }

    /**
     * Recommendations grouped like RecommendationsResponse::getRecommendations(), each entry with its `document`
     * and a `score`. All groups are empty if the block was not requested.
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
                $groups[$type] = array_values(array_filter($items, 'is_array'));
            }
        }

        return $groups;
    }

    private function getAi(): array
    {
        $ai = $this->getBody()['ai'] ?? null;

        return is_array($ai) ? $ai : [];
    }
}
