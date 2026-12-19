<?php

declare(strict_types=1);

use BatteryIncludedSdk\Client\CurlHttpClient;
use BatteryIncludedSdk\Portal\ConfigService;
use BatteryIncludedSdk\Portal\PortalClient;
use BatteryIncludedSdk\Portal\SchemaService;

require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../credentials.php';

// the portal api needs a portal user instead of the api key:
// BI_PORTAL_EMAIL=... BI_PORTAL_PASSWORD=... php examples/portal/portal_config.php
$portalClient = new PortalClient(new CurlHttpClient(writeTimeout: 120.0), $collection);

if (getenv('BI_PORTAL_TOKEN')) {
    // users with a passkey cannot log in with a password, they pass the token of their portal session
    $portalClient->setToken((string) getenv('BI_PORTAL_TOKEN'));
} else {
    $login = $portalClient->login((string) getenv('BI_PORTAL_EMAIL'), (string) getenv('BI_PORTAL_PASSWORD'));
    if (!$login->isSuccessful()) {
        exit('Login failed: ' . $login->getErrorMessage() . PHP_EOL);
    }
}

$user = $portalClient->getUser();
if (!$user->isSuccessful()) {
    exit('Not authenticated: ' . $user->getErrorMessage() . PHP_EOL);
}

$schemaService = new SchemaService($portalClient);
$configService = new ConfigService($portalClient);

// this script only reads, see docs/portal-api.md for the updates
echo '<pre>';
print_r($schemaService->getChecklist()->getDto()?->toArray());

foreach ($schemaService->getSchema()->getDto()?->getFields() ?? [] as $field) {
    echo $field->getName() . ': ' . $field->getType() . ($field->isFacet() ? ' (filterable)' : '') . PHP_EOL;
}

foreach ($configService->getSearchFields()->getDtos() as $searchField) {
    echo 'searched: ' . $searchField->getField() . ', weight ' . $searchField->getWeight() . ', typos ' . $searchField->getTypos() . PHP_EOL;
}

foreach ($configService->getFacets()->getDtos() as $facet) {
    echo 'filter #' . $facet->getOrder() . ': ' . $facet->getId() . ' (' . $facet->getType() . ')' . PHP_EOL;
}
echo '</pre>';
