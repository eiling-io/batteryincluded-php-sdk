---
lang: en
permalink: /portal-api.html
title: Portal API
nav_order: 5.5
---

# Portal API
{: .no_toc }

1. TOC
{:toc}

Everything the [BatteryIncluded portal](https://portal.batteryincluded.io) configures can also be set by code: the
schema, filters, suggest fields, relevance, synonyms, redirects and more. That lets a shop plugin set up a collection
during installation or keep several collections in sync, instead of [clicking through the portal](backend-configuration).

The portal API is a second api next to the one for search and sync. It has its own client, the `PortalClient`, and its
own login. The [OpenAPI reference](https://api.batteryincluded.io/swagger/portal) documents every endpoint and payload.

## Authentication

The portal API does not accept the API key of the collection. It expects the token of a **portal user**, which
`login()` fetches with the user's email and password and keeps for all following requests:

```php
use BatteryIncludedSdk\Client\CurlHttpClient;
use BatteryIncludedSdk\Portal\PortalClient;

$portalClient = new PortalClient(
    new CurlHttpClient(writeTimeout: 30.0),
    'customer.my-shop'    // collection
);

$login = $portalClient->login(getenv('BI_PORTAL_EMAIL'), getenv('BI_PORTAL_PASSWORD'));

if (!$login->isSuccessful()) {
    throw new RuntimeException('Portal login failed: ' . $login->getErrorMessage());
}
```

{: .warning }
The portal user can change and delete the whole configuration of its collections. Create a dedicated user for the
integration, keep its password on the server and never use the portal API in code that runs for shop visitors.

{: .important }
The login with a password is rejected for users who log in with a passkey. The integration user has to use a password.

The token is valid for 8 hours. Store it with `getToken()` and reuse it with `setToken()` instead of logging in for
every request, and log in again once a request answers with status 401:

```php
$cache->set('bi_portal_token', $portalClient->getToken(), 7 * 3600);

// later, in another process
$portalClient->setToken($cache->get('bi_portal_token'));
```

`CurlHttpClient` has no time limit for writes by default, because imports take long. Pass a `writeTimeout` as above so a
hanging request does not block your deployment.

## Services

Every service takes the `PortalClient`. The payloads are DTOs from the namespace `Portal\Dto`.

| Service | Purpose | DTOs |
|---|---|---|
| `Portal\SchemaService` | Fields of the collection: filterable, sortable, language, label, unit; setup checklist | `SchemaDto`, `SchemaFieldDto`, `SchemaStatusDto`, `ChecklistDto` |
| `Portal\ConfigService` | Filters, suggest, searched fields, ranking, variants, response fields, variables | `FacetConfigDto`, `SearchFieldDto`, `SuggestConfigDto`, `RankingConfigDto`, `VariableDto`, ... |
| `Portal\SynonymService` | Synonyms and AI synonym suggestions | `SynonymDto`, `AiSynonymDto` |
| `Portal\OverrideService` | Pin, hide or replace the results of a query | `OverrideDto` |
| `Portal\ExtensionService` | Redirects, promotions, teasers, codes and overrules | `RedirectDto`, `PromotionDto`, `TeaserDto`, `CodeDto` |
| `Portal\OverruleService` | Overrules, with import and deletion of all entries | `OverruleDto` |
| `Portal\ApiKeyService` | Scoped API keys, limited to filters and variables | `ApiKeyDto` |
| `Portal\CustomerService` | Customers and collections of the portal user | `CustomerDto`, `CollectionDto` |

### DTOs

Reading methods return a `PortalResponse`: `getDto()` holds the entry of endpoints that answer with one entry,
`getDtos()` the entries of a list. Writing methods take the same DTOs. The fields are named like in the
[OpenAPI reference](https://api.batteryincluded.io/swagger/portal), so `filter_values_by_input` becomes
`getFilterValuesByInput()` and `setFilterValuesByInput()`, boolean getters start with `is`.

```php
$response = $configService->getSearchFields();

foreach ($response->getDtos() as $searchField) {      // SearchFieldDto[]
    echo $searchField->getField() . ': ' . $searchField->getWeight() . PHP_EOL;
}

$response->getBody();                                 // the same as plain array
$configService->updateSearchFields([
    ['field' => '_PRODUCT.name', 'weight' => 10, 'typos' => 2],   // arrays work as well
]);
```

- A getter returns `null` if the api did not send the field. A setter called with `null` removes the field, so it is
  not sent; where the api knows `null` as value (e.g. `setLocale(null)`), `null` is sent.
- Fields the SDK does not know yet are kept: a configuration that was read can always be sent back.
- Every method accepts an array instead of the DTO, `getBody()` returns one. Prefer the DTOs: they send empty json
  objects correctly, which PHP arrays cannot express.

## Schema

A field has to exist in your documents before it can be configured, so [sync](syncing) first. `updateFields()` changes
only the fields you pass:

```php
use BatteryIncludedSdk\Portal\Dto\SchemaFieldDto;
use BatteryIncludedSdk\Portal\SchemaService;

$schemaService = new SchemaService($portalClient);

$schemaService->updateFields([
    (new SchemaFieldDto('_PRODUCT.properties.Color'))->setFacet(true)->setLocale('en')->setLabel('Color'),
    (new SchemaFieldDto('_PRODUCT.price'))->setFacet(true)->setSort(true)->setLabel('Price')->setUnit('€'),
]);

// the schema is changed in the background, wait before reading it
do {
    sleep(2);
    $status = $schemaService->getStatus()->getDto();
} while ($status !== null && !$status->isFinished());

foreach ($schemaService->getSchema()->getDto()?->getFields() ?? [] as $field) {
    echo $field->getName() . ': ' . $field->getType() . ($field->isFacet() ? ' (filterable)' : '') . PHP_EOL;
}
```

The api cannot change how an existing field is indexed (filterable, sortable, type, language), the field has to be
removed and added again. `updateFields()` does that for you: it reads the schema, keeps all other settings of the field
including label and unit, and sends nothing for fields that already have the requested settings. A field that was
added again moves to the end of the schema.

The api also stores label and unit together. If you set only one of them, the service reads the other one from the
schema and sends both, otherwise the api would overwrite it.

{: .important }
Right after a change the api can still answer with the previous schema for about two seconds. Put all changes into one
`updateFields()` call instead of several calls in a row, and wait before you read the schema again.

`setDrop(true)` removes a field from the schema. `getChecklist()` reports whether the collection has documents, fields,
filters and searched fields.

## Filters, suggest and relevance

`ConfigService` has a `get…()` and an `update…()` method per area of the configuration:

| Methods | Content |
|---|---|
| `getFacets()`, `updateFacets()` (`FacetConfigDto[]`) | Filters of the result, their type (`select`, `tree`, `range`, `rating`, `boolean`, `date`, `ignore`) and order |
| `getCategoryFacets()`, `updateCategoryFacets()` | Category field and the filters shown per category |
| `getComputedFacets()`, `createComputedFacet()`, `updateComputedFacet()`, `deleteComputedFacet()` | Filters computed from another field |
| `getSuggest()`, `updateSuggest()` (`SuggestConfigDto`) | Fields for suggestions and word completion, first click suggestions |
| `getSearchFields()`, `updateSearchFields()` (`SearchFieldDto[]`) | Searched fields, their priority and typo tolerance |
| `getRanking()`, `updateRanking()` (`RankingConfigDto`) | Default sort and ranking rules |
| `getGrouping()`, `updateGrouping()` | Grouping of the hits (variants): group and sort field |
| `getResponseFields()`, `getResponseFacets()`, `getSortableFields()`, `getSuggestResponseFields()` and their `update…()` | Fields returned by browse and suggest |
| `getVariables()`, `updateVariables()` | Collection variables such as `locale` |
| `getQueryBlacklist()`, `updateQueryBlacklist()` | Queries that are not answered |
| `getComputing()`, `getLlm()`, `getSystemOverwrites()`, `getBrowseUi()` and their `update…()` | Computed scores, LLM, low level search parameters, rendering in the portal |

{: .important }
An update sends the **complete** configuration of its area. To change one value, read the configuration, change the DTO
and send it back.

```php
use BatteryIncludedSdk\Portal\ConfigService;
use BatteryIncludedSdk\Portal\Dto\FacetConfigDto;
use BatteryIncludedSdk\Portal\Dto\SearchFieldDto;

$configService = new ConfigService($portalClient);

// filters of the result in their order
$configService->updateFacets([
    new FacetConfigDto('_PRODUCT.categories', 1, FacetConfigDto::TYPE_TREE),
    (new FacetConfigDto('_PRODUCT.properties.Color', 2, FacetConfigDto::TYPE_SELECT))->setOperator(FacetConfigDto::OPERATOR_OR),
    new FacetConfigDto('_PRODUCT.price', 3, FacetConfigDto::TYPE_RANGE),
]);

// searched fields, their priority and typo tolerance
$configService->updateSearchFields([
    new SearchFieldDto('_PRODUCT.name', weight: 10, typos: 2),
    new SearchFieldDto('_PRODUCT.ordernumber', weight: 8, typos: 0),
]);

// change one value of an existing configuration
$suggest = $configService->getSuggest()->getDto();

if ($suggest !== null) {
    $suggest->setQueryCompletion([...$suggest->getQueryCompletion(), '_PRODUCT.ean']);
    $configService->updateSuggest($suggest);
}
```

## Synonyms

```php
use BatteryIncludedSdk\Portal\SynonymService;

$synonymService = new SynonymService($portalClient);

$synonymService->saveSynonym('tv', ['tv', 'television', 'flat screen']);          // all words are equal
$synonymService->saveSynonym('phone', ['smartphone', 'mobile'], root: 'phone');   // only "phone" finds the others
$synonymService->deleteSynonym('tv');

foreach ($synonymService->getSynonyms()->getDtos() as $synonym) {
    echo $synonym->getId() . ': ' . implode(', ', $synonym->getSynonyms()) . PHP_EOL;
}
```

`getSynonyms()` lists all synonyms, `replaceSynonyms()` replaces them in one request and `deleteSynonyms()` removes
all. With a LLM configured for the collection, `generateAiSuggestions()` creates suggestions that become synonyms with
`acceptAiSuggestion()`.

## Redirects, promotions and teasers

Redirects, promotions, teasers, codes and overrules are entries that are triggered by a query, a filter or a variable,
optionally within a period. They share one service, created with `ExtensionService::redirects()`, `promotions()`,
`teasers()` or `codes()`; overrules have the `OverruleService`. Each type has its DTO: `RedirectDto`, `PromotionDto`,
`TeaserDto`, `CodeDto` and `OverruleDto`.

```php
use BatteryIncludedSdk\Portal\Dto\RedirectDto;
use BatteryIncludedSdk\Portal\ExtensionService;

$redirects = ExtensionService::redirects($portalClient);

$redirect = (new RedirectDto('Shipping', '/shipping'))
    ->setQueries(['shipping', 'delivery'])
    ->addDynamicUrl('/versand', ['locale' => 'de']);

$created = $redirects->createEntry($redirect)->getDto();

if ($created !== null) {
    $id = (string) $created->getId();

    $redirects->updateEntry($id, $created->setUrl('/shipping-costs'));
    $redirects->deleteEntry($id);
}
```

All types share the period (`setActiveFrom()`, `setActiveTill()`, unix timestamps) and the trigger (`setQueries()`,
`setTriggerFilter()`, `setTriggerVariables()`). The list of `getEntries()` does not contain every field of an entry (the
trigger filter is missing), read it with `getEntry()` before you change it.

- An update replaces the period and the trigger, but merges `data`: a field of `data` you do not send (e.g. the image
  of a promotion) keeps its value.
- Right after `createEntry()` the api can answer `getEntry()` with an error for a moment. Use the DTO of the create
  response, or try again. The search delivers the entries as
[extensions](search#extensions).

## Error handling

Like every service of the SDK, the portal services do not throw for errors of the api. Check `isSuccessful()`:

```php
$response = $configService->updateSearchFields($searchFields);

if (!$response->isSuccessful()) {
    $logger->error('Portal update failed', ['status' => $response->getStatusCode(), 'error' => $response->getErrorMessage()]);
}
```

| Status | Meaning |
|---|---|
| 401 | Token invalid or expired, log in again |
| 403 | No token sent, or the user has no access to the collection or endpoint |
| 404 | Unknown entry |
| 422 | The payload does not match the [OpenAPI reference](https://api.batteryincluded.io/swagger/portal) |

`NetworkException` is thrown if the api is unreachable, `InvalidDocumentException` if a payload cannot be encoded as
json.

## Not covered

The services cover the configuration of a collection. These parts of the portal API have no service: passkeys, the
user profile, billing, the Shopware and Google Analytics integrations, statistics and insights, and the document
endpoints (use the [`SyncService`](syncing) for documents). Call them with the `PortalClient` directly:

```php
$searches = $portalClient->get($portalClient->collectionPath('insights/searches'))->getBody();
```
