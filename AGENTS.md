# AGENTS.md

Guidance for AI coding agents working **on this repository**. To integrate the SDK into a shop, read
[`docs/llms-full.txt`](docs/llms-full.txt) instead.

## Project

Official PHP SDK for [BatteryIncluded](https://batteryincluded.ai) (search, suggestions, recommendations).
Package: `batteryincluded/batteryincluded-php-sdk`. Docs: https://sdk.batteryincluded.eiling.io/

- PHP `^8.2`, extensions `curl` and `mbstring`, **no runtime dependencies**. Do not add any.
- Namespace `BatteryIncludedSdk\` → `src/`, tests `BatteryIncludedSdkTests\` → `tests/`.

## Layout

| Path | Content |
|---|---|
| `src/Client/` | `ApiClient` (base url, collection, api key, user agent), `CurlHttpClient` (timeouts), `HttpClientInterface` |
| `src/Exception/` | `BatteryIncludedException` (base), `NetworkException`, `InvalidDocumentException` |
| `src/Dto/` | `ProductBaseDto`, `BlogBaseDto`, `CategoryDto`, `ProductPropertyDto`, `AbstractTranslatableDto` |
| `src/Service/` | `SyncService` (import, full/batched import, partial update, delete), `Response` |
| `src/Shop/` | `BrowseService`, `BrowseSearchStruct`, `BrowseResponse`, facet DTOs, extensions |
| `src/Suggest/`, `src/SimilarSearch/`, `src/Highlights/` | Suggestions |
| `src/Recommendations/`, `src/CartRecommendations/`, `src/Presets/` | Recommendations, presets |
| `src/Pdp/` | Product detail page: `PdpService`, `PdpStruct`, `PdpResponse` (document, AI texts, variants, recommendations) |
| `src/I18n/I18nResolver.php` | Resolves `_<TYPE>_i18n` nodes into `_<TYPE>` |
| `src/Availability/AvailabilityResolver.php`, `src/Dto/AbstractAvailabilityDto.php` | `_<TYPE>_availability` per country or sales channel |
| `src/Portal/` | Portal API (configuration of a collection): `PortalClient` (login, token), `PortalResponse`, `SchemaService`, `ConfigService`, `SynonymService`, `ExtensionService`, `OverruleService`, `ApiKeyService`, `CustomerService` |
| `src/Portal/Dto/` | One DTO per payload of the portal API, all extend `AbstractPortalDto` |
| `src/Polyfill/mbstring.php` | `mb_trim()` for PHP < 8.4, autoloaded via `composer.json` `files` |
| `tests/` | Unit tests and live tests; `Helper.php` generates the test data, `DeviceImage.php` its SVG images |
| `examples/` | One script per service plus a demo shop (`index.php`, `detail.php`, `app/`, `assets/`) |
| `docs/` | GitHub Pages (Jekyll, just-the-docs, colour scheme `eiling`), English in `docs/`, German in `docs/de/` (jekyll-polyglot), built by `.github/workflows/pages.yml` |

## Commands

```bash
composer install
./vendor/bin/phpunit                                                   # all tests, includes live tests
./vendor/bin/phpunit --filter 'Dto|I18n|Polyfill|SearchStruct|BrowseResponse|SyncServiceRequest' # unit tests only
docker run --rm -v "$PWD":/app -w /app php:8.4-cli \
  php ./tools/php-cs-fixer fix --config=.php-cs-fixer.php              # code style, run on PHP 8.4
./tools/phpstan analyse --memory-limit=1G                              # static analysis, level 8 from phpstan.neon
make ddev-quality                                                      # all of the above in ddev
```

CI runs code style (dry run) and PHPStan (`phpstan.neon`, level 8, `src` and `tests`) on PHP 8.2, 8.3, 8.4 and 8.5. PHPUnit always talks to the live API, so it runs
in the job `tests (live api)` with the secrets of the GitHub environment `testing`, which a maintainer has to approve
(pushes to `main` use `testing-main`, limited to the branch `main`, without approval).
Do not move the secrets back to repository secrets.

## Rules

- Run the CS fixer on **PHP 8.4**. Its rule `mb_str_functions` turns `trim()` into `mb_trim()`; the polyfill keeps that
  working on 8.2/8.3. Never replace `mb_trim()` by `trim()`.
- `phpunit.xml` requires coverage metadata: every test class needs `#[CoversClass]`/`#[UsesClass]` (or
  `#[CoversNothing]`) for each `src/` class it touches.
- **Check every change for docs relevance** (decision): not only public API changes, also changed behaviour, defaults,
  headers sent to the api, error handling or requirements. If it is relevant, update `docs/` in English **and** German
  and `docs/llms-full.txt` in the same change; if not, no docs edit is needed.
- **Docs are always written in English and German.** Every page exists twice: `docs/<page>.md` (`lang: en`) and
  `docs/de/<page>.md` (`lang: de`, same `permalink` and `nav_order`). Never add, change or remove a page in one language
  only, update both in the same commit. Code blocks are identical, only the text is translated (German with "du").
  Headings keep the same order, the German ones carry the English anchor (`## Filter {#filters}`), callouts are
  `.hinweis`/`.wichtig`/`.achtung`. Run `python3 docs/_tools/check-translations.py` before committing, the pages
  workflow fails otherwise. `llms.txt` and `llms-full.txt` stay English only.
- Follow the existing style: short comments that explain *why*, `declare(strict_types=1)` in every file.
- Setters of DTOs and search structs return `static` (fluent). Record every user facing change in `CHANGELOG.md`,
  breaking changes need an upgrade note.

## Domain knowledge

- Documents are exported as `{"id": "PRODUCT-1", "type": "PRODUCT", "_PRODUCT": {...}}`. The id is prefixed with the
  type; fields live in the type node. `null` values are skipped unless `exportNullValues()` is called.
- Translations: `_PRODUCT_i18n.<locale>.<field>` next to `_PRODUCT`. Translated fields **stay** in `_PRODUCT` as
  default values (deliberate decision, do not remove them). Locales are normalized to lower case (`de_CH` → `de-ch`).
- The gateway resolves `_PRODUCT_i18n` for `v[locale]` (no fallback, missing locale removes the node).
  `BrowseResponse::getHits()` merges it into `_PRODUCT`, `getRawHits()` returns it untouched.
- Always send `v[locale]` in lower case. `BrowseService`, `SuggestService` and `SimilarSearchService` normalize it.
  The suggest endpoint returns HTTP 500 without locale once translated facets are configured.
- Availability: `_PRODUCT_availability.<scope>.{active,price,instock}` overwrites `_PRODUCT` for `v[availability]`
  (`BrowseSearchStruct::setAvailability()`, sent only when set). It is a separate module next to i18n, do not merge
  the two. `getHits()` resolves i18n first, then availability. No fallback between scopes, `false`/`0` overwrite.
- Api errors (4xx/5xx) never throw: `Response::getBody()` is `[]`, so every typed response renders empty; callers check
  `isSuccessful()`. Response classes must tolerate any body (missing keys, scalars). Only unreachable apis
  (`NetworkException`) and unencodable documents (`InvalidDocumentException`) throw.
- `BrowseResponse::getFacets()` skips facets of other locales (`_PRODUCT_i18n.<locale>.*`) and detects the category
  tree (`_<TYPE>_i18n.categories` before `_<TYPE>.categories`) unless a field is passed.
- `GET documents/pdp` (`PdpService`): `include` selects the blocks `variants` and `recommendations` (missing = all,
  empty value = none, so `include=` is sent on purpose), unknown ids answer 404 and a missing id 400, both as html.
  Without `v[locale]` the document carries all locales in `_<TYPE>_i18n`, the availability node is always resolved.
  `ai.catcher` and `ai.pick` are `null` until BatteryIncluded has activated the AI texts for the collection.
- Filters, suggest fields and relevance are configured in the BatteryIncluded portal (see
  `docs/backend-configuration.md`) or by code with the portal API (`src/Portal/`, `docs/portal-api.md`).
- The portal API (`https://api.batteryincluded.io/portal/v1/`, OpenAPI document at `/swagger/portal/json`) is a
  separate api: it rejects `X-BI-API-KEY` and needs the JWT of a portal user (`PortalClient::login()`, valid 8 h,
  password login is blocked for passkey users). Requests without body send no `Content-Type`.
  `tests/Portal/PortalServicesTest.php` pins method and url of every endpoint, there are no live tests because CI has
  no portal user.
- `src/Portal/` is not covered by semantic versioning (decision): it follows the portal API and may break in a minor
  version, list such changes in `CHANGELOG.md`. Everything else follows semver from 1.0.0 on.
- Portal DTOs (`src/Portal/Dto/`) wrap the json of the api in `$data` instead of copying it into properties (deliberate:
  unknown fields survive read → change → send, missing fields are `null`). Accessors are named after the OpenAPI
  fields (`filter_values_by_input` → `getFilterValuesByInput()`, booleans `is…()`). A setter with `null` removes the
  field unless the api knows `null` as value. Constructors take the required fields of a new entry, `fromArray()`
  bypasses them. json objects with free keys must be listed in `MAPS` (also the nested ones of child DTOs), otherwise
  an empty one is sent as `[]` and rejected. Services send arrays through the DTO too (`payload()`/`payloads()`) and
  strip fields the api only returns (`id`, `modified`, `key`). Typed results come from `PortalResponse::getDto()` (one
  entry) and `getDtos()` (list).
- Behaviour of the portal API beyond the OpenAPI document (verified live on 2026-12-03 with the token of a
  portal session): a schema update keeps `label`, `unit` and index settings that are not sent, and the api re-creates a
  field whose index settings change itself, so `SchemaService::updateFields()` sends the fields as given, do not add a
  schema read or drop-and-add again; such a change indexes all documents again, `PATCH schema` needs a write timeout
  of at least 120 s; reads can return the previous state for 1 to 2 seconds after any write (cluster), an entry that
  was just created answers 404 for `GET` and `PUT` meanwhile, so use the response of the write; `overrides` was
  removed in favour of `overrules`, do not bring `OverrideService` back; `PUT` of an extension entry replaces the
  whole entry (fields of `data` that are not sent are removed), lists contain `trigger.filter`; `PUT` of a computed
  facet accepts `null` bounds like `POST`, the DTOs send them unchanged; 403, 404 and 405 are answered as such;
  validation errors (422) are `{message, on, errors: [{path, message}]}` without the sent values, `login()` still
  masks the password as a safeguard; `refresh_token` of the login is a legacy field that cannot be redeemed;
  `data.filter` of an overrule is a json object; the id of a scoped api key is its `key`; service accounts for the
  portal API are planned, until then only a user with password login (no passkey) works.

## Live tests

- The live tests sync `Helper::generateProducts(20)` (720 products) into the collection from the `COLLECTION` and
  `APIKEY` environment variables and **overwrite its documents**. Use a dedicated test collection.
- `tests/sync-demo-data.php` (run as last step of the CI job `tests (live api)`) and
  `examples/sync/sync_full_product_and_blogs.php` run a full import: all other documents of the collection are deleted.
- Never commit credentials: `examples/credentials.php` is ignored by git (template: `examples/credentials.dist.php`,
  which stays without a key), `phpunit.xml` stays without real keys.
