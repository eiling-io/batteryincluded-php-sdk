<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Portal;

use BatteryIncludedSdk\Client\ApiClient;
use BatteryIncludedSdk\Portal\AbstractPortalService;
use BatteryIncludedSdk\Portal\ApiKeyService;
use BatteryIncludedSdk\Portal\ConfigService;
use BatteryIncludedSdk\Portal\CustomerService;
use BatteryIncludedSdk\Portal\Dto\AbstractPortalDto;
use BatteryIncludedSdk\Portal\Dto\AiSynonymDto;
use BatteryIncludedSdk\Portal\Dto\ApiKeyDto;
use BatteryIncludedSdk\Portal\Dto\BrowseUiConfigDto;
use BatteryIncludedSdk\Portal\Dto\CategoryFacetsConfigDto;
use BatteryIncludedSdk\Portal\Dto\CategoryFacetsEntryDto;
use BatteryIncludedSdk\Portal\Dto\ChecklistDto;
use BatteryIncludedSdk\Portal\Dto\CodeDto;
use BatteryIncludedSdk\Portal\Dto\CollectionDto;
use BatteryIncludedSdk\Portal\Dto\ComputedFacetDto;
use BatteryIncludedSdk\Portal\Dto\ComputedFacetValueDto;
use BatteryIncludedSdk\Portal\Dto\ComputingConfigDto;
use BatteryIncludedSdk\Portal\Dto\CustomerDto;
use BatteryIncludedSdk\Portal\Dto\ExtensionDto;
use BatteryIncludedSdk\Portal\Dto\FacetConfigDto;
use BatteryIncludedSdk\Portal\Dto\GroupingConfigDto;
use BatteryIncludedSdk\Portal\Dto\LlmConfigDto;
use BatteryIncludedSdk\Portal\Dto\OverrideDto;
use BatteryIncludedSdk\Portal\Dto\OverruleDto;
use BatteryIncludedSdk\Portal\Dto\PromotionDto;
use BatteryIncludedSdk\Portal\Dto\RankingConfigDto;
use BatteryIncludedSdk\Portal\Dto\RankingDefaultDto;
use BatteryIncludedSdk\Portal\Dto\RankingRuleDto;
use BatteryIncludedSdk\Portal\Dto\RedirectDto;
use BatteryIncludedSdk\Portal\Dto\SchemaDto;
use BatteryIncludedSdk\Portal\Dto\SchemaFieldDto;
use BatteryIncludedSdk\Portal\Dto\SchemaStatusDto;
use BatteryIncludedSdk\Portal\Dto\SearchFieldDto;
use BatteryIncludedSdk\Portal\Dto\SuggestConfigDto;
use BatteryIncludedSdk\Portal\Dto\SynonymDto;
use BatteryIncludedSdk\Portal\Dto\SystemOverwritesDto;
use BatteryIncludedSdk\Portal\Dto\TeaserDto;
use BatteryIncludedSdk\Portal\Dto\UserDto;
use BatteryIncludedSdk\Portal\Dto\VariableDto;
use BatteryIncludedSdk\Portal\ExtensionService;
use BatteryIncludedSdk\Portal\OverrideService;
use BatteryIncludedSdk\Portal\OverruleService;
use BatteryIncludedSdk\Portal\PortalClient;
use BatteryIncludedSdk\Portal\PortalResponse;
use BatteryIncludedSdk\Portal\SchemaService;
use BatteryIncludedSdk\Portal\SynonymService;
use BatteryIncludedSdk\Service\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AbstractPortalService::class)]
#[CoversClass(SchemaService::class)]
#[CoversClass(SynonymService::class)]
#[CoversClass(OverrideService::class)]
#[CoversClass(ExtensionService::class)]
#[CoversClass(OverruleService::class)]
#[CoversClass(ConfigService::class)]
#[CoversClass(ApiKeyService::class)]
#[CoversClass(CustomerService::class)]
#[UsesClass(PortalClient::class)]
#[UsesClass(PortalResponse::class)]
#[UsesClass(AbstractPortalDto::class)]
#[UsesClass(AiSynonymDto::class)]
#[UsesClass(ApiKeyDto::class)]
#[UsesClass(BrowseUiConfigDto::class)]
#[UsesClass(CategoryFacetsConfigDto::class)]
#[UsesClass(CategoryFacetsEntryDto::class)]
#[UsesClass(ChecklistDto::class)]
#[UsesClass(CodeDto::class)]
#[UsesClass(CollectionDto::class)]
#[UsesClass(ComputedFacetDto::class)]
#[UsesClass(ComputedFacetValueDto::class)]
#[UsesClass(ComputingConfigDto::class)]
#[UsesClass(CustomerDto::class)]
#[UsesClass(ExtensionDto::class)]
#[UsesClass(FacetConfigDto::class)]
#[UsesClass(GroupingConfigDto::class)]
#[UsesClass(LlmConfigDto::class)]
#[UsesClass(OverrideDto::class)]
#[UsesClass(OverruleDto::class)]
#[UsesClass(PromotionDto::class)]
#[UsesClass(RankingConfigDto::class)]
#[UsesClass(RankingDefaultDto::class)]
#[UsesClass(RankingRuleDto::class)]
#[UsesClass(RedirectDto::class)]
#[UsesClass(SchemaDto::class)]
#[UsesClass(SchemaFieldDto::class)]
#[UsesClass(SchemaStatusDto::class)]
#[UsesClass(SearchFieldDto::class)]
#[UsesClass(SuggestConfigDto::class)]
#[UsesClass(SynonymDto::class)]
#[UsesClass(SystemOverwritesDto::class)]
#[UsesClass(TeaserDto::class)]
#[UsesClass(UserDto::class)]
#[UsesClass(VariableDto::class)]
#[UsesClass(ApiClient::class)]
#[UsesClass(Response::class)]
class PortalServicesTest extends TestCase
{
    private const BASE = 'https://api.batteryincluded.io/portal/v1/';

    private const COLLECTION = self::BASE . 'collections/customer.test/';

    /**
     * Every method has to hit the endpoint of the OpenAPI document (https://api.batteryincluded.io/swagger/portal/json).
     *
     * @param class-string<AbstractPortalService> $service
     * @param mixed[]                              $arguments
     */
    #[DataProvider('endpoints')]
    public function testMethodCallsEndpoint(string $service, string $method, array $arguments, string $httpMethod, string $url, string $data = '')
    {
        $httpClient = new RecordingHttpClient('{"ok":true}');
        $portalClient = (new PortalClient($httpClient, 'customer.test'))->setToken('jwt');

        $response = (new $service($portalClient))->{$method}(...$arguments);

        $this->assertInstanceOf(Response::class, $response);
        $this->assertSame(['ok' => true], $response->getBody());
        $this->assertCount(1, $httpClient->requests);
        $request = $httpClient->last();
        $this->assertSame($httpMethod, $request['method']);
        $this->assertSame($url, $request['url']);
        $this->assertSame($data, $request['data']);
        $this->assertContains('Authorization: Bearer jwt', $request['header']);
    }

    /**
     * @return iterable<string, array{0: class-string<AbstractPortalService>, 1: string, 2: mixed[], 3: string, 4: string, 5?: string}>
     */
    public static function endpoints(): iterable
    {
        $c = self::COLLECTION;

        yield 'schema' => [SchemaService::class, 'getSchema', [], 'GET', $c . 'schema'];
        yield 'schema update' => [
            SchemaService::class, 'updateFields', [[5 => ['name' => '_PRODUCT.brand', 'label' => 'Marke', 'unit' => '']]],
            'PATCH', $c . 'schema', '{"fields":[{"name":"_PRODUCT.brand","label":"Marke","unit":""}]}',
        ];
        yield 'schema status' => [SchemaService::class, 'getStatus', [], 'GET', $c . 'schema/status'];
        yield 'schema truncate' => [SchemaService::class, 'truncate', [], 'POST', $c . 'schema/truncate'];
        yield 'schema clear field' => [SchemaService::class, 'clearField', ['_PRODUCT.old field'], 'DELETE', $c . 'schema/truncate/_PRODUCT.old%20field'];
        yield 'checklist' => [SchemaService::class, 'getChecklist', [], 'GET', $c . 'checklist'];

        yield 'synonyms' => [SynonymService::class, 'getSynonyms', [], 'GET', $c . 'synonyms'];
        yield 'synonyms replace' => [
            SynonymService::class, 'replaceSynonyms', [['a' => ['id' => 'tv', 'synonyms' => ['tv', 'fernseher']]]],
            'PUT', $c . 'synonyms', '[{"id":"tv","synonyms":["tv","fernseher"]}]',
        ];
        yield 'synonyms delete all' => [SynonymService::class, 'deleteSynonyms', [], 'DELETE', $c . 'synonyms'];
        yield 'synonym save' => [
            SynonymService::class, 'saveSynonym', ['tv', [2 => 'tv', 3 => 'fernseher']],
            'PUT', $c . 'synonyms/tv', '{"synonyms":["tv","fernseher"]}',
        ];
        yield 'synonym save one way' => [
            SynonymService::class, 'saveSynonym', ['handy', ['smartphone'], 'handy', 'de'],
            'PUT', $c . 'synonyms/handy', '{"synonyms":["smartphone"],"root":"handy","locale":"de"}',
        ];
        yield 'synonym delete' => [SynonymService::class, 'deleteSynonym', ['a/b'], 'DELETE', $c . 'synonyms/a%2Fb'];
        yield 'ai synonyms status' => [SynonymService::class, 'getAiStatus', [], 'GET', $c . 'ai-synonyms/status'];
        yield 'ai synonyms' => [SynonymService::class, 'getAiSuggestions', [], 'GET', $c . 'ai-synonyms'];
        yield 'ai synonyms generate' => [SynonymService::class, 'generateAiSuggestions', [], 'POST', $c . 'generate-ai-synonyms', '{}'];
        yield 'ai synonyms generate with options' => [
            SynonymService::class, 'generateAiSuggestions', [['locale' => 'de']],
            'POST', $c . 'generate-ai-synonyms', '{"locale":"de"}',
        ];
        yield 'ai synonym accept' => [SynonymService::class, 'acceptAiSuggestion', [12], 'PATCH', $c . 'ai-synonyms/12', '{"status":"accepted"}'];
        yield 'ai synonym reject' => [SynonymService::class, 'rejectAiSuggestion', ['12'], 'PATCH', $c . 'ai-synonyms/12', '{"status":"rejected"}'];

        yield 'overrides' => [OverrideService::class, 'getOverrides', [], 'GET', $c . 'overrides'];
        yield 'override' => [OverrideService::class, 'getOverride', ['tv'], 'GET', $c . 'overrides/tv'];
        yield 'override save' => [
            OverrideService::class, 'saveOverride', ['tv', ['rule' => ['query' => 'tv', 'match' => 'exact'], 'includes' => [['id' => 'PRODUCT-1', 'position' => 1]]]],
            'PUT', $c . 'overrides/tv', '{"rule":{"query":"tv","match":"exact"},"includes":[{"id":"PRODUCT-1","position":1}]}',
        ];
        yield 'override delete' => [OverrideService::class, 'deleteOverride', ['tv'], 'DELETE', $c . 'overrides/tv'];

        yield 'overrules delete all' => [OverruleService::class, 'deleteEntries', [], 'DELETE', $c . 'overrules/'];
        yield 'overrules list' => [OverruleService::class, 'getEntries', [], 'GET', $c . 'overrules/'];
        yield 'overrules import' => [
            OverruleService::class, 'import', [['entries' => [1]]],
            'POST', $c . 'overrules/import', '{"file":{"entries":[1]}}',
        ];
        yield 'overrules import dry run' => [
            OverruleService::class, 'import', [['entries' => [1]], [4 => 0, 5 => 2], true],
            'POST', $c . 'overrules/import?dryRun=1', '{"file":{"entries":[1]},"selected":[0,2]}',
        ];

        foreach ([
            'ResponseFields' => ['config/response', 'PATCH'],
            'ResponseFacets' => ['config/response/facets', 'PATCH'],
            'SortableFields' => ['config/response/sortable', 'PATCH'],
            'SuggestResponseFields' => ['config/response-suggest', 'PATCH'],
            'Suggest' => ['config/suggest', 'PATCH'],
            'SearchFields' => ['config/search', 'PATCH'],
            'Ranking' => ['config/ranking', 'PUT'],
            'Facets' => ['config/facets', 'PUT'],
            'CategoryFacets' => ['config/facets/categories', 'PUT'],
            'Grouping' => ['config/grouping', 'PATCH'],
            'Computing' => ['config/computing', 'PUT'],
            'Llm' => ['config/llm', 'PUT'],
            'SystemOverwrites' => ['config/system-overwrites', 'PATCH'],
            'QueryBlacklist' => ['config/query-blacklist', 'PATCH'],
            'Variables' => ['config/variables', 'PATCH'],
            'BrowseUi' => ['ui/browse', 'PATCH'],
        ] as $name => [$path, $httpMethod]) {
            yield 'config get ' . $name => [ConfigService::class, 'get' . $name, [], 'GET', $c . $path];
            yield 'config update ' . $name => [
                ConfigService::class, 'update' . $name, [['_PRODUCT.name', '_PRODUCT.price']],
                $httpMethod, $c . $path, '["_PRODUCT.name","_PRODUCT.price"]',
            ];
        }
        yield 'computed facets' => [ConfigService::class, 'getComputedFacets', [], 'GET', $c . 'config/facets/computed'];
        yield 'computed facet create' => [
            ConfigService::class, 'createComputedFacet', [['sourceField' => '_PRODUCT.price', 'type' => 'range', 'values' => []]],
            'POST', $c . 'config/facets/computed', '{"sourceField":"_PRODUCT.price","type":"range","values":[]}',
        ];
        yield 'computed facet update' => [
            ConfigService::class, 'updateComputedFacet', [7, ['sourceField' => '_PRODUCT.price', 'values' => []]],
            'PUT', $c . 'config/facets/computed/7', '{"sourceField":"_PRODUCT.price","values":[]}',
        ];
        yield 'computed facet delete' => [ConfigService::class, 'deleteComputedFacet', ['7'], 'DELETE', $c . 'config/facets/computed/7'];

        yield 'api keys' => [ApiKeyService::class, 'getApiKeys', [], 'GET', $c . 'api-keys'];
        yield 'api key' => [ApiKeyService::class, 'getApiKey', ['abc'], 'GET', $c . 'api-keys/abc'];
        yield 'api key create' => [ApiKeyService::class, 'createApiKey', [['name' => 'B2B']], 'POST', $c . 'api-keys', '{"name":"B2B"}'];
        yield 'api key update' => [ApiKeyService::class, 'updateApiKey', ['abc', ['name' => 'B2C']], 'PUT', $c . 'api-keys/abc', '{"name":"B2C"}'];
        yield 'api key delete' => [ApiKeyService::class, 'deleteApiKey', ['abc'], 'DELETE', $c . 'api-keys/abc'];
        yield 'api key rotate' => [ApiKeyService::class, 'rotateApiKey', ['a b'], 'POST', $c . 'api-keys/a%20b/rotate'];

        yield 'customers' => [CustomerService::class, 'getCustomers', [], 'GET', self::BASE . 'customers/'];
        yield 'customer' => [CustomerService::class, 'getCustomer', ['acme'], 'GET', self::BASE . 'customers/acme'];
        yield 'customer collections' => [CustomerService::class, 'getCollections', ['ac me'], 'GET', self::BASE . 'customers/ac%20me/collections'];
    }

    /**
     * @param mixed[] $arguments
     */
    #[DataProvider('extensionEndpoints')]
    public function testExtensionMethodCallsEndpoint(string $type, string $method, array $arguments, string $httpMethod, string $path, string $data = '')
    {
        $httpClient = new RecordingHttpClient();
        $portalClient = (new PortalClient($httpClient, 'customer.test'))->setToken('jwt');

        (new ExtensionService($portalClient, $type))->{$method}(...$arguments);

        $request = $httpClient->last();
        $this->assertSame($httpMethod, $request['method']);
        $this->assertSame(self::COLLECTION . $path, $request['url']);
        $this->assertSame($data, $request['data']);
    }

    /**
     * @return iterable<string, array{0: string, 1: string, 2: mixed[], 3: string, 4: string, 5?: string}>
     */
    public static function extensionEndpoints(): iterable
    {
        $entry = ['data' => ['name' => 'Sale', 'url' => '/sale'], 'trigger' => ['query' => ['sale']]];
        $json = '{"data":{"name":"Sale","url":"/sale"},"trigger":{"query":["sale"]}}';

        foreach ([ExtensionService::REDIRECTS, ExtensionService::PROMOTIONS, ExtensionService::TEASER, ExtensionService::CODES, ExtensionService::OVERRULES] as $type) {
            yield $type . ' list' => [$type, 'getEntries', [], 'GET', $type . '/'];
            yield $type . ' get' => [$type, 'getEntry', ['a b'], 'GET', $type . '/a%20b'];
            yield $type . ' create' => [$type, 'createEntry', [$entry], 'POST', $type . '/', $json];
            yield $type . ' update' => [$type, 'updateEntry', ['42', $entry], 'PUT', $type . '/42', $json];
            yield $type . ' delete' => [$type, 'deleteEntry', ['42'], 'DELETE', $type . '/42'];
        }
    }

    public function testResponsesAreTyped()
    {
        $schema = '{"name":"customer.test","num_documents":2,"fields":[{"name":"_PRODUCT.price","type":"float","facet":true}]}';
        $response = (new SchemaService($this->portalClient(new RecordingHttpClient($schema))))->getSchema();
        $this->assertInstanceOf(SchemaDto::class, $response->getDto());
        $this->assertTrue($response->getDto()->getField('_PRODUCT.price')?->isFacet());

        $response = (new ConfigService($this->portalClient(new RecordingHttpClient('[{"field":"_PRODUCT.name","weight":10,"typos":2}]'))))->getSearchFields();
        $this->assertContainsOnlyInstancesOf(SearchFieldDto::class, $response->getDtos());
        $this->assertSame(10, $response->getDtos()[0]->getWeight());

        $response = (new ConfigService($this->portalClient(new RecordingHttpClient('["id","_PRODUCT.name"]'))))->getResponseFields();
        $this->assertSame(['id', '_PRODUCT.name'], $response->getBody());

        $redirect = '{"id":"7","data":{"name":"Versand","url":"/versand","dynamic":[]},"trigger":{"query":["versand"]},"active":{"from":null,"till":null}}';
        $entry = ExtensionService::redirects($this->portalClient(new RecordingHttpClient($redirect)))->getEntry('7')->getDto();
        $this->assertInstanceOf(RedirectDto::class, $entry);
        $this->assertSame('/versand', $entry->getUrl());

        $this->assertInstanceOf(PromotionDto::class, ExtensionService::promotions($this->portalClient(new RecordingHttpClient($redirect)))->getEntry('7')->getDto());
        $this->assertInstanceOf(TeaserDto::class, ExtensionService::teasers($this->portalClient(new RecordingHttpClient($redirect)))->getEntry('7')->getDto());
        $this->assertInstanceOf(CodeDto::class, ExtensionService::codes($this->portalClient(new RecordingHttpClient($redirect)))->getEntry('7')->getDto());
        $this->assertInstanceOf(OverruleDto::class, (new OverruleService($this->portalClient(new RecordingHttpClient('[' . $redirect . ']'))))->getEntries()->getDtos()[0]);

        $user = $this->portalClient(new RecordingHttpClient('{"user":{"name":"Ada","roles":["user"]}}'))->getUser()->getDto();
        $this->assertInstanceOf(UserDto::class, $user);
        $this->assertSame(['user'], $user->getRoles());
    }

    public function testEntriesThatWereReadCanBeSentBack()
    {
        // the api returns the id, the modification date and the key, but does not accept them in the body
        $httpClient = new RecordingHttpClient('{"id":"7","modified":1790000000,"data":{"name":"Versand","url":"/versand","dynamic":[]},"trigger":{"query":["versand"],"filter":{}}}');
        $redirects = ExtensionService::redirects($this->portalClient($httpClient));

        $entry = $redirects->getEntry('7')->getDto();
        $this->assertNotNull($entry);
        $redirects->updateEntry('7', $entry->setUrl('/lieferung'));

        $this->assertSame('PUT', $httpClient->last()['method']);
        $this->assertSame('{"data":{"name":"Versand","url":"/lieferung","dynamic":[]},"trigger":{"query":["versand"],"filter":{}}}', $httpClient->last()['data']);
        $this->assertSame('7', $entry->getId());

        $httpClient = new RecordingHttpClient('{"key":"secret","name":"B2B","expire":0,"config":{"filters":{},"variables":[]}}');
        $apiKeys = new ApiKeyService($this->portalClient($httpClient));
        $apiKey = $apiKeys->getApiKey('abc')->getDto();
        $this->assertNotNull($apiKey);
        $apiKeys->updateApiKey('abc', $apiKey->setName('B2C'));
        $this->assertSame('{"name":"B2C","expire":0,"config":{"filters":{},"variables":[]}}', $httpClient->last()['data']);

        $httpClient = new RecordingHttpClient('{"id":"tv","rule":{},"includes":[]}');
        $overrides = new OverrideService($this->portalClient($httpClient));
        $overrides->saveOverride('tv', $overrides->getOverride('tv')->getDto() ?? []);
        $this->assertSame('{"rule":{},"includes":[]}', $httpClient->last()['data']);

        $httpClient = new RecordingHttpClient('{"id":4,"sourceField":"_PRODUCT.price","values":[{"value":"cheap","variables":{}}]}');
        $config = new ConfigService($this->portalClient($httpClient));
        $config->updateComputedFacet(4, $config->createComputedFacet(new ComputedFacetDto('_PRODUCT.price'))->getDto() ?? []);
        $this->assertSame('{"sourceField":"_PRODUCT.price","values":[{"value":"cheap","variables":{}}]}', $httpClient->last()['data']);
    }

    public function testArraysOfTheApiKeepTheirEmptyObjects()
    {
        // read with getBody() and sent back as array, the empty variables must stay a json object
        $httpClient = new RecordingHttpClient('{"default":[{"sort":"a","variables":{}}],"rules":[]}');
        $config = new ConfigService($this->portalClient($httpClient));

        $config->updateRanking($config->getRanking()->getBody());

        $this->assertSame('{"default":[{"sort":"a","variables":{}}],"rules":[]}', $httpClient->last()['data']);
    }

    public function testSchemaUpdateSendsLabelAndUnitTogether()
    {
        // seen in the live api: a label without unit stores the unit "undefined"
        $httpClient = new RecordingHttpClient('{"fields":[{"name":"_PRODUCT.price","label":"Preis","unit":"€"},{"name":"_PRODUCT.weight","label":"Gewicht","unit":"kg"}]}');
        $label = (new SchemaFieldDto('_PRODUCT.price'))->setLabel('Price');

        (new SchemaService($this->portalClient($httpClient)))->updateFields([
            $label,
            ['name' => '_PRODUCT.weight', 'unit' => 'g'],
            ['name' => '_PRODUCT.new', 'label' => 'New'],
            (new SchemaFieldDto('_PRODUCT.name'))->setLabel('Name')->setUnit(''),
            new SchemaFieldDto('_PRODUCT.ean'),
        ]);

        $this->assertSame(['GET', 'PATCH'], array_column($httpClient->requests, 'method'));
        $this->assertSame(
            '{"fields":[{"name":"_PRODUCT.price","label":"Price","unit":"€"},{"name":"_PRODUCT.weight","unit":"g","label":"Gewicht"},'
            . '{"name":"_PRODUCT.new","label":"New","unit":""},{"name":"_PRODUCT.name","label":"Name","unit":""},{"name":"_PRODUCT.ean"}]}',
            $httpClient->last()['data']
        );
        $this->assertNull($label->getUnit());

        // the schema cannot be read: the missing value is sent empty instead of "undefined"
        $httpClient = new RecordingHttpClient('{"message":"Forbidden"}', 403);
        (new SchemaService($this->portalClient($httpClient)))->updateFields([(new SchemaFieldDto('_PRODUCT.price'))->setLabel('Price')]);
        $this->assertSame('{"fields":[{"name":"_PRODUCT.price","label":"Price","unit":""}]}', $httpClient->last()['data']);
    }

    public function testSchemaUpdateRecreatesFieldsWhoseIndexSettingsChange()
    {
        // seen in the live api: `facet` for an existing field answers 412 "drop it first", drop and add in one request works
        $schema = '{"fields":[{"name":"_BLOG.author","type":"string","facet":false,"optional":true,"sort":false,"locale":"","label":"Autor","unit":""},'
            . '{"name":"_PRODUCT.price","type":"int64","facet":true,"sort":true,"locale":"","label":"Preis","unit":"€"}]}';
        $httpClient = new RecordingHttpClient($schema);

        (new SchemaService($this->portalClient($httpClient)))->updateFields([
            (new SchemaFieldDto('_BLOG.author'))->setFacet(true),
            // already filterable: only the label is sent
            (new SchemaFieldDto('_PRODUCT.price'))->setFacet(true)->setSort(true)->setLabel('Price'),
            // not in the schema yet
            (new SchemaFieldDto('_PRODUCT.new'))->setType('string')->setFacet(true),
            (new SchemaFieldDto('_PRODUCT.old'))->setDrop(true),
        ]);

        $this->assertSame(['GET', 'PATCH'], array_column($httpClient->requests, 'method'));
        $this->assertSame(
            '{"fields":[{"name":"_BLOG.author","drop":true},'
            . '{"name":"_BLOG.author","facet":true,"type":"string","optional":true,"sort":false,"locale":"","label":"Autor","unit":""},'
            . '{"name":"_PRODUCT.price","label":"Price","unit":"€"},'
            . '{"name":"_PRODUCT.new","type":"string","facet":true},'
            . '{"name":"_PRODUCT.old","drop":true}]}',
            $httpClient->last()['data']
        );
    }

    public function testSchemaUpdateSendsNothingIfNothingChanges()
    {
        $httpClient = new RecordingHttpClient('{"fields":[{"name":"_PRODUCT.price","type":"int64","facet":true,"sort":true,"label":"Preis","unit":"€"}]}');

        $response = (new SchemaService($this->portalClient($httpClient)))->updateFields([(new SchemaFieldDto('_PRODUCT.price'))->setFacet(true)->setSort(true)]);

        $this->assertTrue($response->isSuccessful());
        $this->assertSame(['GET'], array_column($httpClient->requests, 'method'));
    }

    public function testDtosAreSentAsPayload()
    {
        $httpClient = new RecordingHttpClient();
        $portalClient = $this->portalClient($httpClient);

        (new SchemaService($portalClient))->updateFields([(new SchemaFieldDto('_PRODUCT.price'))->setFacet(true), ['name' => '_PRODUCT.old', 'drop' => true]]);
        $this->assertSame('{"fields":[{"name":"_PRODUCT.price","facet":true},{"name":"_PRODUCT.old","drop":true}]}', $httpClient->last()['data']);

        (new ConfigService($portalClient))->updateSearchFields([new SearchFieldDto('_PRODUCT.name', 10, 2), ['field' => '_PRODUCT.ean', 'weight' => 5, 'typos' => 0]]);
        $this->assertSame('[{"field":"_PRODUCT.name","weight":10,"typos":2},{"field":"_PRODUCT.ean","weight":5,"typos":0}]', $httpClient->last()['data']);

        (new ConfigService($portalClient))->updateFacets([new FacetConfigDto('_PRODUCT.price', 1, FacetConfigDto::TYPE_RANGE)]);
        $this->assertSame('[{"id":"_PRODUCT.price","order":1,"type":"range"}]', $httpClient->last()['data']);

        (new SynonymService($portalClient))->saveSynonym('handy', (new SynonymDto('ignored', ['smartphone']))->setRoot('handy'));
        $this->assertSame('{"synonyms":["smartphone"],"root":"handy"}', $httpClient->last()['data']);
        $this->assertStringEndsWith('/synonyms/handy', $httpClient->last()['url']);

        (new SynonymService($portalClient))->replaceSynonyms([new SynonymDto('tv', ['tv', 'fernseher'])]);
        $this->assertSame('[{"id":"tv","synonyms":["tv","fernseher"]}]', $httpClient->last()['data']);

        ExtensionService::redirects($portalClient)->createEntry((new RedirectDto('Versand', '/versand'))->setQueries(['versand']));
        $this->assertSame('{"data":{"name":"Versand","url":"/versand","dynamic":[]},"trigger":{"query":["versand"]}}', $httpClient->last()['data']);
    }

    private function portalClient(RecordingHttpClient $httpClient): PortalClient
    {
        return (new PortalClient($httpClient, 'customer.test'))->setToken('jwt');
    }

    public function testUnknownExtensionTypeThrows()
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown extension type "banners"');

        new ExtensionService(new PortalClient(new RecordingHttpClient(), 'customer.test'), 'banners');
    }

    public function testErrorsOfTheApiDoNotThrow()
    {
        $portalClient = new PortalClient(new RecordingHttpClient('{"message":"No token provided!"}', 403), 'customer.test');

        $response = (new SchemaService($portalClient))->getSchema();

        $this->assertFalse($response->isSuccessful());
        $this->assertSame([], $response->getBody());
        $this->assertSame('No token provided!', $response->getErrorMessage());
    }
}
