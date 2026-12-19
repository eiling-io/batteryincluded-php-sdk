<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Pdp;

use BatteryIncludedSdk\Availability\AvailabilityResolver;
use BatteryIncludedSdk\Client\ApiClient;
use BatteryIncludedSdk\I18n\I18nResolver;

class PdpService
{
    public function __construct(private ApiClient $apiClient)
    {
    }

    /**
     * Everything a product detail page needs in one request: the document, the ai texts, the variants of the product
     * group and the recommendations.
     */
    public function load(PdpStruct $struct): PdpResponse
    {
        $variables = $struct->getVariables();
        $locale = $variables['locale'] ?? $struct->getLocale();
        $availability = $variables[AvailabilityResolver::VARIABLE] ?? $struct->getAvailability();
        // the gateway selects `_PRODUCT_i18n.<locale>` by key, the locales are exported normalized
        if ($locale !== null) {
            $variables['locale'] = I18nResolver::normalizeLocale((string) $locale);
        }
        if ($availability !== null) {
            $variables[AvailabilityResolver::VARIABLE] = AvailabilityResolver::normalizeScope((string) $availability);
        }

        $parameters = ['id' => $struct->getDocumentId()];
        // an empty value is sent on purpose: it returns the document and the ai texts only
        if ($struct->getInclude() !== null) {
            $parameters['include'] = implode(',', $struct->getInclude());
        }
        $parameters['v'] = $variables;
        $parameters['f'] = $struct->getFilters();

        $response = $this->apiClient->getJson('/documents/pdp?' . http_build_query($parameters));

        return new PdpResponse(
            $response->getRawResponse(),
            $response->getStatusCode(),
            $locale !== null ? (string) $locale : null,
            $availability !== null ? (string) $availability : null,
        );
    }
}
