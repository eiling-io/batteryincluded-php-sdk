---
lang: de
permalink: /product-detail-page.html
title: Produktdetailseite
nav_order: 8.5
---

# Produktdetailseite
{: .no_toc }

1. TOC
{:toc}

## Ein Produkt laden {#loading-a-product}

Der `PdpService` liefert mit einem Request alles, was eine Produktdetailseite braucht: das Dokument, die KI-Texte, die
Varianten der Produktgruppe und die Empfehlungen.

```php
use BatteryIncludedSdk\Pdp\PdpService;
use BatteryIncludedSdk\Pdp\PdpStruct;

$response = (new PdpService($apiClient))->load(new PdpStruct('1002'));

$response->getDocument();          // the product, [] if it was not found
$response->getCatcher();           // AI generated selling phrase or null
$response->getPick();              // ['name' => 'bestseller', 'category' => 'Shoes > Running'] or null
$response->getVariants();          // variants of the product group
$response->getRecommendations();   // ['related' => [], 'also' => [], 'together' => []]
```

Übergib den Identifier deines Produkts (`1002`), das SDK ergänzt das Typ-Präfix. Für andere Typen nutzt du das zweite
Argument, zum Beispiel `new PdpStruct('1', 'BLOG')`.

## Locale und Verfügbarkeit {#locale-and-availability}

In mehrsprachigen Shops setzt du die Locale. Das SDK sendet sie als `v[locale]` und führt die Übersetzungen in die
Dokumente zusammen, wie [`BrowseResponse::getHits()`](translations#reading-translated-hits). Preise, Status und Bestand
pro Land oder Vertriebskanal ([Verfügbarkeit](availability)) setzt du mit `setAvailability()`, sie werden nach den
Übersetzungen zusammengeführt:

```php
$struct = (new PdpStruct('1002'))
    ->setLocale('de_CH')
    ->setAvailability('ch');

$response = (new PdpService($apiClient))->load($struct);

$response->getDocument()['_PRODUCT']['name'];   // German name
$response->getDocument()['_PRODUCT']['price'];  // price of the scope ch
$response->getRawDocument();                    // as delivered, with _PRODUCT_i18n and _PRODUCT_availability
```

Das gilt auch für die Dokumente der Varianten und Empfehlungen. Ohne Locale liefert die API die Übersetzungen aller
Locales und die Dokumente bleiben unverändert. Weitere Variablen des Gateways setzt du mit `addVariable()`.

## KI-Texte {#ai-texts}

`getCatcher()` liefert einen für das Produkt generierten Verkaufssatz, `getPick()` eine Auszeichnung wie `bestseller`
oder `tip` mit der Kategorie, auf die sie sich bezieht. Beide sind `null`, wenn für das Produkt nichts generiert wurde.

{: .hinweis }
BatteryIncluded generiert die KI-Texte pro Collection. Bitte BatteryIncluded, sie für deine Collection zu aktivieren,
bis dahin sind beide Werte `null`. Der Catcher ändert sich nicht mit `v[locale]`.

## Varianten {#variants}

`getVariants()` liefert alle Varianten der Produktgruppe, sortiert wie in der Suche:

```php
foreach ($response->getVariants() as $variant) {
    $variant['id'];        // PRODUCT-1003
    $variant['active'];    // true for the requested product
    $variant['label'];     // suggestion for a dropdown, e.g. "Size 36 · Length 32"
    $variant['document'];  // the document of the variant
}
```

Die Liste ist leer, wenn das Produkt keine Varianten hat. Filter funktionieren wie in der [Suche](search#filters) und
gelten auch für die Varianten, zum Beispiel um in einem Multistore nur die Varianten des eigenen Stores zu zeigen:

```php
$struct = (new PdpStruct('1002'))->addFilter('_PRODUCT.stores', 'store-1');
```

## Empfehlungen {#recommendations}

`getRecommendations()` ist gruppiert wie die [Produktempfehlungen](recommendations#product-recommendations):
`related`, `also` und `together`, jeder Eintrag mit seinem `document` und einem `score`.

## Blöcke getrennt laden {#loading-blocks-separately}

Varianten und Empfehlungen sind optionale Blöcke, standardmäßig werden beide geliefert. Die Empfehlungen brauchen den
größten Teil der Antwortzeit. Für ein schnelles erstes Rendern lädst du sie deshalb mit einem zweiten Request:

```php
// first render: document, AI texts and variants
$struct = (new PdpStruct('1002'))->setInclude([PdpStruct::INCLUDE_VARIANTS]);

// later, e.g. from a JSON endpoint of your shop
$struct = (new PdpStruct('1002'))->setInclude([PdpStruct::INCLUDE_RECOMMENDATIONS]);

// document and AI texts only
$struct = (new PdpStruct('1002'))->setInclude([]);
```

Nicht angeforderte Blöcke sind in der Antwort leer.

## Fehler {#errors}

Eine unbekannte ID beantwortet die API mit HTTP 404. Wie jede Antwort ist die `PdpResponse` dann leer, statt eine
Exception zu werfen:

```php
$response = (new PdpService($apiClient))->load(new PdpStruct('unknown'));

$response->isSuccessful();    // false
$response->getStatusCode();   // 404
$response->getDocument();     // []
```
