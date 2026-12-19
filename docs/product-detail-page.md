---
lang: en
permalink: /product-detail-page.html
title: Product detail page
nav_order: 8.5
---

# Product detail page
{: .no_toc }

1. TOC
{:toc}

## Loading a product

`PdpService` delivers everything a product detail page needs with one request: the document, the AI texts, the
variants of the product group and the recommendations.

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

Pass the identifier of your product (`1002`), the SDK adds the type prefix. For other types use the second argument,
e.g. `new PdpStruct('1', 'BLOG')`.

## Locale and availability

In multi-language shops set the locale. The SDK sends it as `v[locale]` and merges the translations into the
documents, like [`BrowseResponse::getHits()`](translations#reading-translated-hits). Prices, status and stock per
country or sales channel ([availability](availability)) are set with `setAvailability()` and merged after the
translations:

```php
$struct = (new PdpStruct('1002'))
    ->setLocale('de_CH')
    ->setAvailability('ch');

$response = (new PdpService($apiClient))->load($struct);

$response->getDocument()['_PRODUCT']['name'];   // German name
$response->getDocument()['_PRODUCT']['price'];  // price of the scope ch
$response->getRawDocument();                    // as delivered, with _PRODUCT_i18n and _PRODUCT_availability
```

This applies to the documents of the variants and recommendations as well. Without a locale the api delivers the
translations of all locales and the documents stay untouched. Further variables of the gateway are set with
`addVariable()`.

## AI texts

`getCatcher()` returns a selling phrase generated for the product, `getPick()` a badge like `bestseller` or `tip`
with the category it refers to. Both are `null` when nothing was generated for the product.

{: .note }
BatteryIncluded generates the AI texts per collection. Ask BatteryIncluded to activate them for your collection, until
then both values are `null`. The catcher does not change with `v[locale]`.

## Variants

`getVariants()` returns all variants of the product group, sorted like in the search:

```php
foreach ($response->getVariants() as $variant) {
    $variant['id'];        // PRODUCT-1003
    $variant['active'];    // true for the requested product
    $variant['label'];     // suggestion for a dropdown, e.g. "Size 36 · Length 32"
    $variant['document'];  // the document of the variant
}
```

The list is empty if the product has no variants. Filters work like in the [search](search#filters) and apply to the
variants as well, e.g. to show only the variants of the own store in a multistore:

```php
$struct = (new PdpStruct('1002'))->addFilter('_PRODUCT.stores', 'store-1');
```

## Recommendations

`getRecommendations()` is grouped like the [product recommendations](recommendations#product-recommendations):
`related`, `also` and `together`, each entry with its `document` and a `score`.

## Loading blocks separately

Variants and recommendations are optional blocks, by default both are delivered. The recommendations take most of the
response time, so for a fast first render load them with a second request:

```php
// first render: document, AI texts and variants
$struct = (new PdpStruct('1002'))->setInclude([PdpStruct::INCLUDE_VARIANTS]);

// later, e.g. from a JSON endpoint of your shop
$struct = (new PdpStruct('1002'))->setInclude([PdpStruct::INCLUDE_RECOMMENDATIONS]);

// document and AI texts only
$struct = (new PdpStruct('1002'))->setInclude([]);
```

Blocks that were not requested are empty in the response.

## Errors

An unknown id answers with HTTP 404. Like every response the `PdpResponse` then renders empty instead of throwing:

```php
$response = (new PdpService($apiClient))->load(new PdpStruct('unknown'));

$response->isSuccessful();    // false
$response->getStatusCode();   // 404
$response->getDocument();     // []
```
