<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Pdp;

use BatteryIncludedSdk\Client\ApiClient;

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
        if ($struct->getLocale() !== null && !isset($variables['locale'])) {
            $variables['locale'] = $struct->getLocale();
        }
        if ($struct->getAvailability() !== null && !isset($variables['availability'])) {
            $variables['availability'] = $struct->getAvailability();
        }

        $parameters = ['id' => $struct->getDocumentId()];
        // an empty value is sent on purpose: it returns the document and the ai texts only
        if ($struct->getInclude() !== null) {
            $parameters['include'] = implode(',', $struct->getInclude());
        }
        $parameters['v'] = $variables;
        $parameters['f'] = $struct->getFilters();

        $response = $this->apiClient->getJson('/documents/pdp?' . http_build_query($parameters), []);

        return new PdpResponse($response->getRawResponse(), $response->getStatusCode());
    }
}
