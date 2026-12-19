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

{: .important }
The classes in `BatteryIncludedSdk\Portal\` are not covered by semantic versioning. They follow the portal API of
BatteryIncluded and can change in a minor version of the SDK. The [changelog](https://github.com/eiling-io/batteryincluded-php-sdk/blob/main/CHANGELOG.md)
lists every breaking change.

## Authentication

The portal API does not accept the API key of the collection. It expects the token of a **portal user**, which
`login()` fetches with the user's email and password and keeps for all following requests:

```php
use BatteryIncludedSdk\Client\CurlHttpClient;
use BatteryIncludedSdk\Portal\PortalClient;

$portalClient = new PortalClient(
    new CurlHttpClient(writeTimeout: 120.0),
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

The token is valid for 8 hours and cannot be refreshed, the `refresh_token` of the login response is a legacy field.
Store the token with `getToken()` and reuse it with `setToken()` instead of logging in for every request, and log in
again once a request answers with status 401:

```php
$cache->set('bi_portal_token', $portalClient->getToken(), 7 * 3600);

// later, in another process
$portalClient->setToken($cache->get('bi_portal_token'));
```

`CurlHttpClient` has no time limit for writes by default, because imports take long. Pass a `writeTimeout` as above so a
hanging request does not block your deployment. Use at least 120 seconds: a [schema update](#schema) indexes all
documents again and can take more than a minute.

## Services

Every service takes the `PortalClient`. The payloads are DTOs from the namespace `Portal\Dto`.

| Service | Purpose | DTOs |
|---|---|---|
| `Portal\SchemaService` | Fields of the collection: filterable, sortable, language, label, unit; setup checklist | `SchemaDto`, `SchemaFieldDto`, `SchemaStatusDto`, `ChecklistDto` |
| `Portal\ConfigService` | Filters, suggest, searched fields, ranking, variants, response fields, variables | `FacetConfigDto`, `SearchFieldDto`, `SuggestConfigDto`, `RankingConfigDto`, `VariableDto`, ... |
| `Portal\SynonymService` | Synonyms and AI synonym suggestions | `SynonymDto`, `AiSynonymDto` |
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

Settings you do not send keep their value, so a field with only `setLabel()` keeps its unit. A change of how a field is
indexed (filterable, sortable, type, language) indexes all documents of the collection again. For a large collection
the request takes more than a minute, so give the `CurlHttpClient` a `writeTimeout` of at least 120 seconds. Put all
changes into one `updateFields()` call instead of several calls in a row.

{: .important }
For one to two seconds after a write the api can still answer a read with the previous state. That applies to every
endpoint of the portal API, not only to the schema: use the response of the write instead of reading again right away.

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

$created = $redirects->createEntry($redirect)->getDto();    // the stored entry with its id
$id = (string) $created?->getId();
```

To change an entry, read it, change the DTO and send it back:

```php
// later, e.g. in the next run of your deployment
$redirect = $redirects->getEntry($id)->getDto();

if ($redirect !== null) {
    $updated = $redirects->updateEntry($id, $redirect->setUrl('/shipping-costs'))->getDto();    // the stored entry

    echo $updated?->getUrl();    // "/shipping-costs", getEntry() may still return "/shipping" for a moment
}

$redirects->deleteEntry($id);
```

All types share the period (`setActiveFrom()`, `setActiveTill()`, unix timestamps) and the trigger (`setQueries()`,
`setTriggerFilter()`, `setTriggerVariables()`). `getEntries()` lists the complete entries.

- An update replaces the whole entry. A field of `data` you do not send is removed, which is how you delete the image of
  a promotion. Always send the complete entry.
- There is a latency of one to two seconds between a write and the following reads. After `updateEntry()`, `getEntry()`
  and `getEntries()` can still return the previous entry, so use the DTO of the update response instead of reading the
  entry again.
- For the same reason `getEntry()` and `updateEntry()` can answer with status 404 right after `createEntry()`. Use the
  DTO of the create response, and wait a moment before you update an entry you have just created.

The search delivers the entries as [extensions](search#extensions).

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
| 404 | Unknown entry or endpoint, also for one to two seconds after the entry was created |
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
