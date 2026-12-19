---
lang: de
permalink: /portal-api.html
title: Portal-API
nav_order: 5.5
---

# Portal-API
{: .no_toc }

1. TOC
{:toc}

Alles, was du im [BatteryIncluded Portal](https://portal.batteryincluded.io) konfigurierst, lässt sich auch per Code
setzen: Schema, Filter, Suggest-Felder, Relevanz, Synonyme, Weiterleitungen und mehr. So kann ein Shop-Plugin eine
Collection bei der Installation einrichten oder mehrere Collections synchron halten, statt
[alles im Portal zu klicken](backend-configuration).

Die Portal-API ist eine zweite API neben der für Suche und Sync. Sie hat einen eigenen Client, den `PortalClient`, und
einen eigenen Login. Die [OpenAPI-Referenz](https://api.batteryincluded.io/swagger/portal) dokumentiert jeden Endpunkt
und jede Payload.

{: .wichtig }
Die Klassen in `BatteryIncludedSdk\Portal\` fallen nicht unter Semantic Versioning. Sie folgen der Portal-API von
BatteryIncluded und können sich in einer Minor-Version des SDK ändern. Das [Changelog](https://github.com/eiling-io/batteryincluded-php-sdk/blob/main/CHANGELOG.md)
nennt jede inkompatible Änderung.

## Authentifizierung {#authentication}

Die Portal-API akzeptiert den API-Key der Collection nicht. Sie erwartet das Token eines **Portal-Benutzers**. `login()`
holt es mit E-Mail und Passwort des Benutzers und merkt es sich für alle folgenden Anfragen:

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

{: .achtung }
Der Portal-Benutzer kann die gesamte Konfiguration seiner Collections ändern und löschen. Lege einen eigenen Benutzer
für die Integration an, behalte sein Passwort auf dem Server und verwende die Portal-API nie in Code, der für
Shop-Besucher läuft.

{: .wichtig }
Der Login mit Passwort wird für Benutzer abgelehnt, die sich mit einem Passkey anmelden. Der Benutzer der Integration
muss ein Passwort verwenden.

Das Token ist 8 Stunden gültig und lässt sich nicht verlängern, das `refresh_token` der Login-Antwort ist ein Altfeld.
Speichere das Token mit `getToken()` und verwende es mit `setToken()` wieder, statt dich für jede Anfrage neu
anzumelden. Melde dich neu an, sobald eine Anfrage mit Status 401 antwortet:

```php
$cache->set('bi_portal_token', $portalClient->getToken(), 7 * 3600);

// later, in another process
$portalClient->setToken($cache->get('bi_portal_token'));
```

`CurlHttpClient` hat für Schreibzugriffe standardmäßig kein Zeitlimit, weil Importe lange dauern. Übergib wie oben ein
`writeTimeout`, damit eine hängende Anfrage dein Deployment nicht blockiert. Nimm mindestens 120 Sekunden: Ein
[Schema-Update](#schema) indexiert alle Dokumente neu und kann länger als eine Minute dauern.

## Services {#services}

Jeder Service bekommt den `PortalClient`. Die Payloads sind DTOs aus dem Namespace `Portal\Dto`.

| Service | Zweck | DTOs |
|---|---|---|
| `Portal\SchemaService` | Felder der Collection: filterbar, sortierbar, Sprache, Bezeichnung, Einheit; Setup-Checkliste | `SchemaDto`, `SchemaFieldDto`, `SchemaStatusDto`, `ChecklistDto` |
| `Portal\ConfigService` | Filter, Suggest, durchsuchte Felder, Ranking, Varianten, Antwortfelder, Variablen | `FacetConfigDto`, `SearchFieldDto`, `SuggestConfigDto`, `RankingConfigDto`, `VariableDto`, ... |
| `Portal\SynonymService` | Synonyme und KI-Vorschläge für Synonyme | `SynonymDto`, `AiSynonymDto` |
| `Portal\ExtensionService` | Weiterleitungen, Promotions, Teaser, Codes und Overrules | `RedirectDto`, `PromotionDto`, `TeaserDto`, `CodeDto` |
| `Portal\OverruleService` | Overrules, mit Import und Löschen aller Einträge | `OverruleDto` |
| `Portal\ApiKeyService` | Eingeschränkte API-Keys, begrenzt auf Filter und Variablen | `ApiKeyDto` |
| `Portal\CustomerService` | Kunden und Collections des Portal-Benutzers | `CustomerDto`, `CollectionDto` |

### DTOs {#dtos}

Lesende Methoden geben eine `PortalResponse` zurück: `getDto()` enthält den Eintrag bei Endpunkten, die mit einem
Eintrag antworten, `getDtos()` die Einträge einer Liste. Schreibende Methoden nehmen dieselben DTOs entgegen. Die Felder
heißen wie in der [OpenAPI-Referenz](https://api.batteryincluded.io/swagger/portal), aus `filter_values_by_input` werden
also `getFilterValuesByInput()` und `setFilterValuesByInput()`, boolesche Getter beginnen mit `is`.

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

- Ein Getter liefert `null`, wenn die API das Feld nicht gesendet hat. Ein Setter mit `null` entfernt das Feld, es
  wird also nicht gesendet; wo die API `null` als Wert kennt (z. B. `setLocale(null)`), wird `null` gesendet.
- Felder, die das SDK noch nicht kennt, bleiben erhalten: Eine gelesene Konfiguration kannst du immer zurückschicken.
- Jede Methode akzeptiert statt des DTO auch ein Array, `getBody()` liefert eines. Nimm lieber die DTOs: Sie senden
  leere JSON-Objekte korrekt, was PHP-Arrays nicht ausdrücken können.

## Schema {#schema}

Ein Feld muss in deinen Dokumenten existieren, bevor du es konfigurieren kannst, [synchronisiere](syncing) also zuerst.
`updateFields()` ändert nur die Felder, die du übergibst:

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

Einstellungen, die du nicht sendest, behalten ihren Wert: Ein Feld, bei dem du nur `setLabel()` setzt, behält seine
Einheit. Änderst du, wie ein Feld indexiert ist (filterbar, sortierbar, Typ, Sprache), werden alle Dokumente der
Collection neu indexiert. Bei einer großen Collection dauert die Anfrage länger als eine Minute, gib dem
`CurlHttpClient` deshalb ein `writeTimeout` von mindestens 120 Sekunden. Fasse alle Änderungen in einem
`updateFields()`-Aufruf zusammen, statt mehrere Aufrufe hintereinander zu senden.

{: .wichtig }
Ein bis zwei Sekunden lang nach einem Schreibzugriff kann die API einen Lesezugriff noch mit dem vorherigen Stand
beantworten. Das gilt für jeden Endpunkt der Portal-API, nicht nur für das Schema: Verwende die Antwort des
Schreibzugriffs, statt sofort neu zu lesen.

`setDrop(true)` entfernt ein Feld aus dem Schema. `getChecklist()` meldet, ob die Collection Dokumente, Felder, Filter
und durchsuchte Felder hat.

## Filter, Suggest und Relevanz {#filters-suggest-and-relevance}

`ConfigService` hat pro Bereich der Konfiguration eine `get…()`- und eine `update…()`-Methode:

| Methoden | Inhalt |
|---|---|
| `getFacets()`, `updateFacets()` (`FacetConfigDto[]`) | Filter im Ergebnis, ihr Typ (`select`, `tree`, `range`, `rating`, `boolean`, `date`, `ignore`) und ihre Reihenfolge |
| `getCategoryFacets()`, `updateCategoryFacets()` | Kategoriefeld und die Filter, die je Kategorie angezeigt werden |
| `getComputedFacets()`, `createComputedFacet()`, `updateComputedFacet()`, `deleteComputedFacet()` | Filter, die aus einem anderen Feld berechnet werden |
| `getSuggest()`, `updateSuggest()` (`SuggestConfigDto`) | Felder für Vorschläge und Wortvervollständigung, First Click Suggestions |
| `getSearchFields()`, `updateSearchFields()` (`SearchFieldDto[]`) | Durchsuchte Felder, ihre Priorität und Tippfehlertoleranz |
| `getRanking()`, `updateRanking()` (`RankingConfigDto`) | Standardsortierung und Ranking-Regeln |
| `getGrouping()`, `updateGrouping()` | Gruppierung der Treffer (Varianten): Gruppierungs- und Sortierfeld |
| `getResponseFields()`, `getResponseFacets()`, `getSortableFields()`, `getSuggestResponseFields()` und ihre `update…()` | Felder, die Browse und Suggest zurückgeben |
| `getVariables()`, `updateVariables()` | Variablen der Collection, z. B. `locale` |
| `getQueryBlacklist()`, `updateQueryBlacklist()` | Suchanfragen, die nicht beantwortet werden |
| `getComputing()`, `getLlm()`, `getSystemOverwrites()`, `getBrowseUi()` und ihre `update…()` | Berechnete Scores, LLM, Low-Level-Suchparameter, Darstellung im Portal |

{: .wichtig }
Ein Update sendet die **vollständige** Konfiguration seines Bereichs. Um einen Wert zu ändern, liest du die
Konfiguration, änderst das DTO und schickst es zurück.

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

## Synonyme {#synonyms}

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

`getSynonyms()` listet alle Synonyme auf, `replaceSynonyms()` ersetzt sie in einer Anfrage und `deleteSynonyms()`
entfernt alle. Ist für die Collection ein LLM konfiguriert, erzeugt `generateAiSuggestions()` Vorschläge, die mit
`acceptAiSuggestion()` zu Synonymen werden.

## Weiterleitungen, Promotions und Teaser {#redirects-promotions-and-teasers}

Weiterleitungen, Promotions, Teaser, Codes und Overrules sind Einträge, die durch eine Suchanfrage, einen Filter oder
eine Variable ausgelöst werden, optional innerhalb eines Zeitraums. Sie teilen sich einen Service, den du mit
`ExtensionService::redirects()`, `promotions()`, `teasers()` oder `codes()` erstellst; für Overrules gibt es den
`OverruleService`. Jeder Typ hat sein DTO: `RedirectDto`, `PromotionDto`, `TeaserDto`, `CodeDto` und `OverruleDto`.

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

Um einen Eintrag zu ändern, liest du ihn, änderst das DTO und sendest es zurück:

```php
// later, e.g. in the next run of your deployment
$redirect = $redirects->getEntry($id)->getDto();

if ($redirect !== null) {
    $updated = $redirects->updateEntry($id, $redirect->setUrl('/shipping-costs'))->getDto();    // the stored entry

    echo $updated?->getUrl();    // "/shipping-costs", getEntry() may still return "/shipping" for a moment
}

$redirects->deleteEntry($id);
```

Alle Typen teilen sich den Zeitraum (`setActiveFrom()`, `setActiveTill()`, Unix-Timestamps) und den Auslöser
(`setQueries()`, `setTriggerFilter()`, `setTriggerVariables()`). `getEntries()` listet die vollständigen Einträge.

- Ein Update ersetzt den ganzen Eintrag. Ein Feld in `data`, das du nicht sendest, wird entfernt. So löschst du zum
  Beispiel das Bild einer Promotion. Sende immer den vollständigen Eintrag.
- Zwischen einem Schreibzugriff und den folgenden Lesezugriffen liegt eine Latenz von ein bis zwei Sekunden. Nach
  `updateEntry()` können `getEntry()` und `getEntries()` noch den vorherigen Eintrag liefern. Verwende deshalb das DTO
  aus der Antwort von `updateEntry()`, statt den Eintrag erneut zu lesen.
- Aus demselben Grund können `getEntry()` und `updateEntry()` direkt nach `createEntry()` mit Status 404 antworten.
  Verwende das DTO aus der Antwort von `createEntry()` und warte einen Moment, bevor du einen gerade angelegten Eintrag
  änderst.

Die Suche liefert die Einträge als [Extensions](search#extensions) aus.

## Fehlerbehandlung {#error-handling}

Wie jeder Service des SDK werfen die Portal-Services bei Fehlern der API keine Exception. Prüfe `isSuccessful()`:

```php
$response = $configService->updateSearchFields($searchFields);

if (!$response->isSuccessful()) {
    $logger->error('Portal update failed', ['status' => $response->getStatusCode(), 'error' => $response->getErrorMessage()]);
}
```

| Status | Bedeutung |
|---|---|
| 401 | Token ungültig oder abgelaufen, melde dich neu an |
| 403 | Kein Token gesendet oder der Benutzer hat keinen Zugriff auf die Collection oder den Endpunkt |
| 404 | Unbekannter Eintrag oder Endpunkt, auch ein bis zwei Sekunden lang, nachdem der Eintrag angelegt wurde |
| 422 | Die Payload passt nicht zur [OpenAPI-Referenz](https://api.batteryincluded.io/swagger/portal) |

`NetworkException` wird geworfen, wenn die API nicht erreichbar ist, `InvalidDocumentException`, wenn sich eine Payload
nicht als JSON kodieren lässt.

## Nicht abgedeckt {#not-covered}

Die Services decken die Konfiguration einer Collection ab. Für diese Teile der Portal-API gibt es keinen Service:
Passkeys, das Benutzerprofil, die Abrechnung, die Integrationen für Shopware und Google Analytics, Statistiken und
Insights sowie die Dokument-Endpunkte (für Dokumente gibt es den [`SyncService`](syncing)). Rufe sie direkt mit dem
`PortalClient` auf:

```php
$searches = $portalClient->get($portalClient->collectionPath('insights/searches'))->getBody();
```
