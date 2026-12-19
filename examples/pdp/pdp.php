<?php

declare(strict_types=1);

use BatteryIncludedSdk\Client\ApiClient;
use BatteryIncludedSdk\Client\CurlHttpClient;
use BatteryIncludedSdk\Pdp\PdpService;
use BatteryIncludedSdk\Pdp\PdpStruct;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../credentials.php';

$apiClient = new ApiClient(
    new CurlHttpClient(),
    'https://api.batteryincluded.io/api/v1/collections/',
    $collection,
    $apiKey
);

$struct = (new PdpStruct('239'))
    ->setLocale('de')
    ->setInclude([PdpStruct::INCLUDE_VARIANTS, PdpStruct::INCLUDE_RECOMMENDATIONS]);

$response = (new PdpService($apiClient))->load($struct);

echo '<pre>';
print_r(json_encode([
    'successful' => $response->isSuccessful(),
    'catcher' => $response->getCatcher(),
    'pick' => $response->getPick(),
    'document' => $response->getDocument(),
    'variants' => $response->getVariants(),
    'recommendations' => $response->getRecommendations(),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
echo '</pre>';
