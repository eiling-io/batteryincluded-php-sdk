---
lang: en
permalink: /getting-started.html
title: Getting started
nav_order: 2
---

# Getting started
{: .no_toc }

1. TOC
{:toc}

## Installation

Install the SDK with [Composer](https://getcomposer.org):

```bash
composer require batteryincluded/batteryincluded-php-sdk
```

{: .note }
Version 1.0, which this documentation describes, is available as release candidate. Without a stability flag Composer
installs 0.7, so request the release candidate explicitly:

```bash
composer require "batteryincluded/batteryincluded-php-sdk:^1.0@RC"
```

The SDK has no runtime dependencies besides the `curl` and `mbstring` extensions. On PHP < 8.4 it ships a
polyfill for `mb_trim()`, which is loaded automatically by Composer.

## Creating the API client

Every service receives an `ApiClient`. It holds the base url, the collection and the API key and sends each request
with the `X-BI-API-KEY` header, the [user agent](#user-agent) of the visitor and the SDK and PHP version in `X-BI-SDK`.

```php
use BatteryIncludedSdk\Client\ApiClient;
use BatteryIncludedSdk\Client\CurlHttpClient;

$apiClient = new ApiClient(
    new CurlHttpClient(),
    'https://api.batteryincluded.io/api/v1/collections/',
    'customer.my-shop',   // collection
    'your-api-key'        // api key
);
```

{: .warning }
The API key grants write access to your collection. Keep it on the server and read it from the environment or your
secret store, never ship it to the browser.

### User agent

Every search, suggestion and recommendation request should carry the user agent of the visitor who triggered it.
BatteryIncluded uses it for its analytics. The `ApiClient` picks the `User-Agent` header in this order:

1. the value passed to `setUserAgent()`,
2. `$_SERVER['HTTP_USER_AGENT']` of the current web request,
3. the SDK and PHP version (`batteryincluded-php-sdk/1.0.0 php/8.4.1`), e.g. for imports on the cli or in cronjobs.

In a classic PHP-FPM or Apache setup step 2 does the job and there is nothing to do. Call `setUserAgent()` wherever
`$_SERVER` does not describe the current visitor: PSR-7 applications, long running workers (Swoole, RoadRunner,
FrankenPHP worker mode) or a queue job that works on behalf of a visitor.

```php
// Symfony / Laravel
$apiClient->setUserAgent($request->headers->get('User-Agent'));

// PSR-7
$apiClient->setUserAgent($request->getHeaderLine('User-Agent'));
```

The value applies to all following requests of this client; `null` or an empty string return to the detection. Control
characters are removed before the header is sent.

{: .important }
A long running worker shares one `ApiClient` between many visitors. Call `setUserAgent()` at the start of every
request, otherwise the user agent of the previous visitor is sent.

The header `X-BI-SDK` always carries the SDK and PHP version, whatever the user agent is.

### Timeouts

`CurlHttpClient` aborts a read (search, suggestions, recommendations) after 10 seconds and a connection attempt after 5
seconds, so a slow api never blocks your pages until the PHP timeout. Imports, updates and deletes have no limit by
default, an import of a few hundred products with large descriptions can take minutes. Shorter read timeouts suit page
rendering, `0` means no limit:

```php
$apiClient = new ApiClient(
    new CurlHttpClient(readTimeout: 2.0, connectTimeout: 1.0, writeTimeout: 600.0),
    $baseUrl, $collection, $apiKey
);
```

## Services at a glance

All services follow the same pattern: create them with the `ApiClient`, call a method, read the typed response.

```php
use BatteryIncludedSdk\Shop\BrowseSearchStruct;
use BatteryIncludedSdk\Shop\BrowseService;

$searchStruct = new BrowseSearchStruct();
$searchStruct->setQuery('smartphone');

$result = (new BrowseService($apiClient))->browse($searchStruct);

$result->getFound();     // number of hits
$result->getHits();      // documents of the current page
$result->getFacets();    // filters for the sidebar
```

| Service | Purpose |
|---|---|
| `Service\SyncService` | Import, update and delete documents |
| `Shop\BrowseService` | Search, filter, sort and paginate |
| `Suggest\SuggestService` | Search-as-you-type suggestions |
| `SimilarSearch\SimilarSearchService` | Related search queries |
| `Highlights\HighlightsService` | Popular searches and query suggestions |
| `Recommendations\RecommendationsService` | Recommendations for one product |
| `CartRecommendations\CartRecommendationsService` | Recommendations for a cart |
| `Pdp\PdpService` | Document, AI texts, variants and recommendations of a product detail page |
| `Presets\PresetsService` | Search presets configured in the backend |

The services of the [portal API](portal-api) (`Portal\SchemaService`, `Portal\ConfigService`, ...) configure the
collection. They use the `PortalClient` instead of the `ApiClient`.

## Responses

Every response extends `Service\Response`:

```php
$response->isSuccessful();    // true for http 2xx
$response->getStatusCode();   // http status code
$response->getBody();         // decoded json as array, [] for errors and empty bodies
$response->getErrorMessage(); // message of an error response, null on success
$response->getRawResponse();  // the body as string
```

### Error handling

An error of the api (4xx/5xx) throws no exception. The typed responses are empty instead (no hits, facets,
suggestions or recommendations), so your page still renders while the search is unavailable. Check `isSuccessful()`
to log the error or show a notice.

Exceptions are thrown only if the api cannot be reached or a document cannot be sent. All of them extend
`BatteryIncludedSdk\Exception\BatteryIncludedException`:

| Exception | Thrown when |
|---|---|
| `NetworkException` | The api cannot be reached: dns, connection, tls or timeout |
| `InvalidDocumentException` | A document cannot be encoded as json, e.g. a price of `NAN`. The message names the document id |

```php
use BatteryIncludedSdk\Exception\NetworkException;

try {
    $result = (new BrowseService($apiClient))->browse($searchStruct);
} catch (NetworkException $exception) {
    $result = null;   // api not reachable: dns, connection, tls or timeout
}

if ($result !== null && !$result->isSuccessful()) {
    $logger->warning('Search failed', ['status' => $result->getStatusCode(), 'error' => $result->getErrorMessage()]);
}
```

## Using your own HTTP client

`CurlHttpClient` is the default transport. To add logging, retries or proxies, implement
`HttpClientInterface` and pass it to the `ApiClient`:

```php
use BatteryIncludedSdk\Client\HttpClientInterface;
use BatteryIncludedSdk\Service\Response;

final class LoggingHttpClient implements HttpClientInterface
{
    public function __construct(private HttpClientInterface $inner, private LoggerInterface $logger)
    {
    }

    public function send(string $url, string $method, array $header, string $data): Response
    {
        $response = $this->inner->send($url, $method, $header, $data);
        $this->logger->info($method . ' ' . $url, ['status' => $response->getStatusCode()]);

        return $response;
    }
}

$apiClient = new ApiClient(new LoggingHttpClient(new CurlHttpClient(), $logger), $baseUrl, $collection, $apiKey);
```

A transport of your own has to support the methods `GET`, `POST`, `PATCH`, `DELETE` and, for the
[portal API](portal-api), `PUT`.
