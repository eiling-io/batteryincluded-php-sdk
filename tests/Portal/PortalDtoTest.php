<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Portal;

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
use BatteryIncludedSdk\Portal\PortalResponse;
use BatteryIncludedSdk\Service\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(AbstractPortalDto::class)]
#[CoversClass(AiSynonymDto::class)]
#[CoversClass(ApiKeyDto::class)]
#[CoversClass(BrowseUiConfigDto::class)]
#[CoversClass(CategoryFacetsConfigDto::class)]
#[CoversClass(CategoryFacetsEntryDto::class)]
#[CoversClass(ChecklistDto::class)]
#[CoversClass(CodeDto::class)]
#[CoversClass(CollectionDto::class)]
#[CoversClass(ComputedFacetDto::class)]
#[CoversClass(ComputedFacetValueDto::class)]
#[CoversClass(ComputingConfigDto::class)]
#[CoversClass(CustomerDto::class)]
#[CoversClass(ExtensionDto::class)]
#[CoversClass(FacetConfigDto::class)]
#[CoversClass(GroupingConfigDto::class)]
#[CoversClass(LlmConfigDto::class)]
#[CoversClass(OverruleDto::class)]
#[CoversClass(PromotionDto::class)]
#[CoversClass(RankingConfigDto::class)]
#[CoversClass(RankingDefaultDto::class)]
#[CoversClass(RankingRuleDto::class)]
#[CoversClass(RedirectDto::class)]
#[CoversClass(SchemaDto::class)]
#[CoversClass(SchemaFieldDto::class)]
#[CoversClass(SchemaStatusDto::class)]
#[CoversClass(SearchFieldDto::class)]
#[CoversClass(SuggestConfigDto::class)]
#[CoversClass(SynonymDto::class)]
#[CoversClass(SystemOverwritesDto::class)]
#[CoversClass(TeaserDto::class)]
#[CoversClass(UserDto::class)]
#[CoversClass(VariableDto::class)]
#[CoversClass(PortalResponse::class)]
#[UsesClass(Response::class)]
class PortalDtoTest extends TestCase
{
    #[DataProvider('payloads')]
    public function testDtoIsSentAsPayloadOfTheApi(AbstractPortalDto $dto, string $json)
    {
        $this->assertSame($json, json_encode($dto, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return iterable<string, array{0: AbstractPortalDto, 1: string}>
     */
    public static function payloads(): iterable
    {
        yield 'schema field' => [
            (new SchemaFieldDto('_PRODUCT.price'))->setFacet(true)->setSort(true)->setLabel('Preis')->setUnit('€'),
            '{"name":"_PRODUCT.price","facet":true,"sort":true,"label":"Preis","unit":"€"}',
        ];
        yield 'schema field drop' => [(new SchemaFieldDto('_PRODUCT.old'))->setDrop(true), '{"name":"_PRODUCT.old","drop":true}'];
        yield 'schema field without locale' => [(new SchemaFieldDto('_PRODUCT.name'))->setLocale(null), '{"name":"_PRODUCT.name","locale":null}'];
        yield 'synonym' => [new SynonymDto('tv', ['a' => 'tv', 'b' => 'fernseher']), '{"id":"tv","synonyms":["tv","fernseher"]}'];
        yield 'synonym one way' => [
            (new SynonymDto('handy', ['smartphone']))->setRoot('handy')->setLocale('de'),
            '{"id":"handy","synonyms":["smartphone"],"root":"handy","locale":"de"}',
        ];
        yield 'suggest' => [
            (new SuggestConfigDto(['id', '_PRODUCT.name'], ['_PRODUCT.name']))->addQuerySuggestion('tv', ['locale' => 'de'])->addQuerySuggestion('sale'),
            '{"suggest":["id","_PRODUCT.name"],"queryCompletion":["_PRODUCT.name"],"querySuggestion":[{"query":"tv","variables":[{"name":"locale","value":"de"}]},{"query":"sale","variables":[]}]}',
        ];
        yield 'empty suggest' => [new SuggestConfigDto(), '{"suggest":[],"queryCompletion":[],"querySuggestion":[]}'];
        yield 'search field' => [new SearchFieldDto('_PRODUCT.name', 10, 2), '{"field":"_PRODUCT.name","weight":10,"typos":2}'];
        yield 'search field infix' => [(new SearchFieldDto('_PRODUCT.ean'))->setInfix('always'), '{"field":"_PRODUCT.ean","weight":1,"typos":0,"infix":"always"}'];
        yield 'ranking' => [
            (new RankingConfigDto())
                ->addDefault(new RankingDefaultDto('_PRODUCT.sales:desc'))
                ->addDefault(new RankingDefaultDto('_PRODUCT.price:asc', ['locale' => 'en']))
                ->addRule((new RankingRuleDto('instock', 5))->addCondition('_PRODUCT.instock', 'greater', 0))
                ->addRule(new RankingRuleDto('all', 1)),
            '{"default":[{"sort":"_PRODUCT.sales:desc"},{"sort":"_PRODUCT.price:asc","variables":{"locale":"en"}}],'
            . '"rules":[{"name":"instock","rank":5,"condition":{"_PRODUCT.instock":{"comparison":"greater","value":0}}},{"name":"all","rank":1,"condition":{}}]}',
        ];
        yield 'empty ranking' => [new RankingConfigDto(), '{"default":[],"rules":[]}'];
        yield 'facet' => [
            (new FacetConfigDto('_PRODUCT.properties.Color', 2, FacetConfigDto::TYPE_SELECT))->setOperator(FacetConfigDto::OPERATOR_OR)->setExtended(false),
            '{"id":"_PRODUCT.properties.Color","order":2,"type":"select","operator":"OR","extended":false}',
        ];
        yield 'facet without type' => [new FacetConfigDto('_PRODUCT.price', 1), '{"id":"_PRODUCT.price","order":1}'];
        yield 'category facets' => [
            (new CategoryFacetsConfigDto('_PRODUCT.categories'))->addEntry(new CategoryFacetsEntryDto('*', ['_PRODUCT.price']))
                ->addEntry((new CategoryFacetsEntryDto('Electronics > TVs', ['x' => '_PRODUCT.size']))->setVariables(['locale' => 'en'])),
            '{"field":"_PRODUCT.categories","entries":[{"category":"*","facets":["_PRODUCT.price"]},{"category":"Electronics > TVs","facets":["_PRODUCT.size"],"variables":{"locale":"en"}}]}',
        ];
        yield 'computed facet' => [
            (new ComputedFacetDto('_PRODUCT.price', ComputedFacetDto::TYPE_RANGE))
                ->addValue(new ComputedFacetValueDto('cheap', ['from' => null, 'till' => 100]))
                ->addValue((new ComputedFacetValueDto('expensive', ['from' => 100]))->setMetadata(['color' => 'red']))
                ->addValue(new ComputedFacetValueDto('colors', ['red', 'blue'])),
            '{"sourceField":"_PRODUCT.price","values":[{"value":"cheap","condition":{"from":null,"till":100}},{"value":"expensive","condition":{"from":100},"metadata":{"color":"red"}},{"value":"colors","condition":["red","blue"]}],"type":"range"}',
        ];
        // the api returns open ends as null and accepts them in an update, they are sent back unchanged
        yield 'computed facet read from the api' => [
            ComputedFacetDto::fromArray(['id' => 7, 'sourceField' => 'p', 'type' => 'range', 'values' => [['value' => 'a', 'condition' => ['from' => null, 'till' => 5]], ['value' => 'b', 'condition' => ['from' => 5, 'till' => null]], 'broken']]),
            '{"id":7,"sourceField":"p","type":"range","values":[{"value":"a","condition":{"from":null,"till":5}},{"value":"b","condition":{"from":5,"till":null}},"broken"]}',
        ];
        yield 'computed facet value' => [ComputedFacetValueDto::fromArray(['value' => 'a', 'condition' => ['from' => 0, 'till' => null]]), '{"value":"a","condition":{"from":0,"till":null}}'];
        yield 'grouping' => [
            (new GroupingConfigDto())->setGroupBy('_PRODUCT.parentId')->setSortBy(null)->setSortOrder('asc')->setSortSearchAlso(false),
            '{"groupBy":"_PRODUCT.parentId","sortBy":null,"sortOrder":"asc","sortSearchAlso":false}',
        ];
        yield 'computing' => [
            (new ComputingConfigDto())->setSourceCategory('_PRODUCT.categories')->setOutputSales('sales')->setOutputViews('views')->setOutputScore('score'),
            '{"source":{"category":"_PRODUCT.categories"},"output":{"sales":"sales","views":"views","score":"score"}}',
        ];
        yield 'llm' => [(new LlmConfigDto())->setModelId('model')->setAiSynonyms(true), '{"model_id":"model","aiSynonyms":true}'];
        yield 'system overwrites' => [
            (new SystemOverwritesDto())->setBrowseOption('prefix', true)->setBrowseOption('group_limit', null),
            '{"browse":{"prefix":true,"group_limit":null}}',
        ];
        yield 'empty system overwrites' => [new SystemOverwritesDto(), '{}'];
        yield 'variable' => [
            (new VariableDto('locale', 'de', ['_PRODUCT_i18n']))->setTitle('Sprache')->setValues(['de', 'en']),
            '{"name":"locale","default":"de","root":["_PRODUCT_i18n"],"title":"Sprache","values":["de","en"]}',
        ];
        yield 'browse ui' => [
            (new BrowseUiConfigDto())->setCategory('_PRODUCT.categories')->setImage('_PRODUCT.imageUrl')->setTitles([])->setTags([])->setMatches(true),
            '{"category":"_PRODUCT.categories","image":"_PRODUCT.imageUrl","titles":[],"tags":[],"matches":true}',
        ];
        yield 'api key' => [
            (new ApiKeyDto('B2B'))->setExpire(1790000000)->addFilter('_PRODUCT.channel', 'equal', ['b2b'])->addVariable('locale', 'de'),
            '{"name":"B2B","expire":1790000000,"config":{"filters":{"_PRODUCT.channel":{"comparison":"equal","value":["b2b"]}},"variables":[{"name":"locale","value":"de"}]}}',
        ];
        yield 'api key without filters' => [(new ApiKeyDto('all'))->setFilters([]), '{"name":"all","config":{"filters":{}}}'];
        yield 'redirect' => [
            (new RedirectDto('Versand', '/versand'))->setQueries(['versand', 'lieferung'])->addDynamicUrl('/shipping', ['locale' => 'en']),
            '{"data":{"name":"Versand","url":"/versand","dynamic":[{"url":"/shipping","variables":[{"name":"locale","value":"en"}]}]},"trigger":{"query":["versand","lieferung"]}}',
        ];
        yield 'redirect with period' => [
            (new RedirectDto('Sale', '/sale'))->setActiveFrom(1790000000)->setTriggerFilter([]),
            '{"data":{"name":"Sale","url":"/sale","dynamic":[]},"active":{"from":1790000000,"till":null},"trigger":{"filter":{},"query":null}}',
        ];
        yield 'promotion' => [
            (new PromotionDto('Sale', '/sale'))->setImageDesktop('/d.jpg')->setImageMobile('/m.jpg')->setImageAlt('Sale'),
            '{"data":{"name":"Sale","url":"/sale","image":{"desktop":"/d.jpg","mobile":"/m.jpg","alt":"Sale"}}}',
        ];
        yield 'teaser' => [
            (new TeaserDto('Tip'))->setFormat('wide')->setPosition(3)->setItemType('PRODUCT')->setItemId('PRODUCT-1'),
            '{"data":{"name":"Tip","format":"wide","position":3,"itemType":"PRODUCT","itemId":"PRODUCT-1"}}',
        ];
        yield 'code' => [new CodeDto('Banner', '<b>hi</b>'), '{"data":{"name":"Banner","code":"<b>hi</b>"}}'];
        yield 'overrule' => [
            (new OverruleDto('Boost'))->setQueries(['tv'])->setQ('fernseher')->setSort(null)->setStopProcessing(true),
            '{"data":{"name":"Boost","q":"fernseher","sort":null,"stop_processing":true},"trigger":{"query":["tv"]}}',
        ];
    }

    public function testEmptyJsonObjectsOfTheApiAreSentBackAsObjects()
    {
        // json_decode() turns {} into [], which would be sent as list
        $ranking = RankingConfigDto::fromArray([
            'default' => [['sort' => 'a', 'variables' => []]],
            'rules' => [['name' => 'r', 'rank' => 1, 'condition' => [], 'variables' => []]],
        ]);
        $this->assertSame('{"default":[{"sort":"a","variables":{}}],"rules":[{"name":"r","rank":1,"condition":{},"variables":{}}]}', json_encode($ranking));

        $facet = FacetConfigDto::fromArray(['id' => 'f', 'order' => 1, 'valueOrder' => [['variables' => [], 'order' => []]]]);
        $this->assertSame('{"id":"f","order":1,"valueOrder":[{"variables":{},"order":[]}]}', json_encode($facet));

        $apiKey = ApiKeyDto::fromArray(['key' => 'k', 'name' => 'n', 'expire' => 0, 'config' => ['filters' => [], 'variables' => []]]);
        $this->assertSame('{"key":"k","name":"n","expire":0,"config":{"filters":{},"variables":[]}}', json_encode($apiKey));

        $redirect = RedirectDto::fromArray(['trigger' => ['query' => null, 'filter' => null], 'data' => ['name' => 'n']]);
        $this->assertSame('{"trigger":{"query":null,"filter":null},"data":{"name":"n"}}', json_encode($redirect));

        // seen in the live api: the filter of an overrule is an object, although the OpenAPI document leaves its type open
        $overrule = OverruleDto::fromArray(['trigger' => ['query' => [], 'filter' => [], 'variables' => []], 'data' => ['name' => 'n', 'excludes' => [], 'filter' => [], 'boost' => []]]);
        $this->assertSame('{"trigger":{"query":[],"filter":{},"variables":[]},"data":{"name":"n","excludes":[],"filter":{},"boost":[]}}', json_encode($overrule));

        $this->assertSame('{"category":"*","facets":[],"variables":{}}', json_encode(CategoryFacetsEntryDto::fromArray(['category' => '*', 'facets' => [], 'variables' => []])));
        $this->assertSame('{"value":"v","variables":{}}', json_encode(ComputedFacetValueDto::fromArray(['value' => 'v', 'variables' => []])));
        $this->assertSame('{"browse":{}}', json_encode(SystemOverwritesDto::fromArray(['browse' => []])));
        $this->assertSame('{}', json_encode(GroupingConfigDto::fromArray([])));
    }

    public function testFieldsTheSdkDoesNotKnowSurviveReadingAndSending()
    {
        $body = ['id' => 'f', 'order' => 1, 'type' => 'select', 'future' => ['nested' => true], 'operator' => 'OR'];

        $facet = FacetConfigDto::fromArray($body)->setOrder(2);

        $this->assertSame(['id' => 'f', 'order' => 2, 'type' => 'select', 'future' => ['nested' => true], 'operator' => 'OR'], $facet->toArray());
    }

    public function testNestedDtosAreChangedInPlace()
    {
        $ranking = RankingConfigDto::fromArray(['default' => [], 'rules' => [['name' => 'a', 'rank' => 1, 'condition' => []], 'invalid']]);

        $this->assertCount(1, $ranking->getRules());
        $ranking->getRules()[0]->setRank(9)->addCondition('_PRODUCT.instock', 'greater', 0);

        $this->assertSame(9, $ranking->getRules()[0]->getRank());
        $this->assertSame(
            ['default' => [], 'rules' => [['name' => 'a', 'rank' => 9, 'condition' => ['_PRODUCT.instock' => ['comparison' => 'greater', 'value' => 0]]]]],
            $ranking->toArray()
        );

        $ranking->setRules([['name' => 'b', 'rank' => 2, 'condition' => []], new RankingRuleDto('c', 3)]);
        $this->assertSame(['b', 'c'], array_map(static fn (RankingRuleDto $rule) => $rule->getName(), $ranking->getRules()));
        $this->assertSame('{"default":[],"rules":[{"name":"b","rank":2,"condition":{}},{"name":"c","rank":3,"condition":{}}]}', json_encode($ranking));
    }

    public function testSchemaFindsFields()
    {
        $schema = SchemaDto::fromArray(['name' => 'customer.test', 'num_documents' => '720', 'fields' => [
            ['name' => '.*', 'type' => 'auto'],
            ['name' => '_PRODUCT.price', 'type' => 'float', 'facet' => true, 'sort' => false, 'locale' => null, 'label' => 'Preis'],
        ]]);

        $this->assertSame('customer.test', $schema->getName());
        $this->assertSame(720, $schema->getNumDocuments());
        $this->assertCount(2, $schema->getFields());
        $this->assertNull($schema->getField('missing'));

        $price = $schema->getField('_PRODUCT.price');
        $this->assertNotNull($price);
        $this->assertSame('float', $price->getType());
        $this->assertTrue($price->isFacet());
        $this->assertFalse($price->isSort());
        $this->assertNull($price->isIndex());
        $this->assertNull($price->getLocale());
        $this->assertSame('Preis', $price->getLabel());
    }

    public function testGettersTolerateAnyBody()
    {
        $field = SchemaFieldDto::fromArray(['name' => ['array'], 'facet' => 'yes', 'symbols_to_index' => 'no list', 'embed' => 5]);
        $this->assertNull($field->getName());
        $this->assertNull($field->isFacet());
        $this->assertSame([], $field->getSymbolsToIndex());
        $this->assertSame([], $field->getEmbed());

        $searchField = SearchFieldDto::fromArray(['field' => 12, 'weight' => '2.5', 'typos' => '1', 'infix' => false]);
        $this->assertSame('12', $searchField->getField());
        $this->assertSame(2.5, $searchField->getWeight());
        $this->assertSame(1, $searchField->getTypos());
        $this->assertFalse($searchField->getInfix());
        $this->assertNull(SearchFieldDto::fromArray(['weight' => 'heavy', 'typos' => []])->getWeight());
        $this->assertNull(SearchFieldDto::fromArray(['typos' => []])->getTypos());

        $extension = RedirectDto::fromArray(['trigger' => 'broken', 'data' => null, 'active' => ['from' => '5']]);
        $this->assertSame([], $extension->getQueries());
        $this->assertNull($extension->getName());
        $this->assertNull($extension->getUrl());
        $this->assertSame(5, $extension->getActiveFrom());
        $this->assertSame(['a', '1'], SynonymDto::fromArray(['synonyms' => ['a', ['nested'], 1]])->getSynonyms());
        $this->assertSame([], SchemaDto::fromArray(['fields' => 'broken'])->getFields());
    }

    public function testNullRemovesAFieldUnlessTheApiKnowsNull()
    {
        $field = (new SchemaFieldDto('f'))->setLabel('Label')->setFacet(true)->setLocale('de');

        $this->assertSame(['name' => 'f'], $field->setLabel(null)->setFacet(null)->without('locale')->toArray());
        $this->assertSame(['name' => 'f', 'locale' => null], (new SchemaFieldDto('f'))->setLocale(null)->toArray());
        // removing a nested field that does not exist creates no empty parent
        $this->assertSame([], (new ComputingConfigDto())->setSourceCategory(null)->toArray());
        $this->assertSame('{}', json_encode((new PromotionDto('n', 'u'))->without('data')));
    }

    public function testWithoutReturnsACopy()
    {
        $synonym = new SynonymDto('tv', ['tv']);

        $this->assertSame(['synonyms' => ['tv']], $synonym->without('id')->toArray());
        $this->assertSame('tv', $synonym->getId());
    }

    public function testReadOnlyDtos()
    {
        $status = SchemaStatusDto::fromArray(['numDocs' => 10, 'progress' => 100, 'nodes' => [['id' => 1]]]);
        $this->assertTrue($status->isFinished());
        $this->assertSame(10, $status->getNumDocs());
        $this->assertSame([['id' => 1]], $status->getNodes());
        $this->assertFalse(SchemaStatusDto::fromArray(['progress' => 42.5])->isFinished());
        $this->assertFalse(SchemaStatusDto::fromArray([])->isFinished());

        $checklist = ChecklistDto::fromArray(['schema' => true, 'fields' => 12, 'documents' => 720, 'facetFields' => 4, 'searchFields' => 0]);
        $this->assertTrue($checklist->hasSchema());
        $this->assertSame([12, 720, 4, 0], [$checklist->getFields(), $checklist->getDocuments(), $checklist->getFacetFields(), $checklist->getSearchFields()]);

        $suggestion = AiSynonymDto::fromArray(['id' => 3, 'root' => 'tv', 'synonyms' => ['fernseher'], 'confidence' => 0.9, 'origin' => 'llm', 'status' => 'pending']);
        $this->assertSame([3, 'tv', ['fernseher'], 0.9, 'llm', 'pending'], [
            $suggestion->getId(), $suggestion->getRoot(), $suggestion->getSynonyms(), $suggestion->getConfidence(), $suggestion->getOrigin(), $suggestion->getStatus(),
        ]);

        $collection = CollectionDto::fromArray(['name' => 'customer.test', 'num_documents' => 720, 'traffic' => 'low', 'api' => ['public' => 'pub', 'private' => 'priv'], 'integrations' => ['ga4']]);
        $this->assertSame(['customer.test', 720, 'low', 'pub', 'priv', ['ga4']], [
            $collection->getName(), $collection->getNumDocuments(), $collection->getTraffic(), $collection->getPublicApiKey(), $collection->getPrivateApiKey(), $collection->getIntegrations(),
        ]);

        $customer = CustomerDto::fromArray(['id' => 'acme', 'name' => 'ACME']);
        $this->assertSame(['acme', 'ACME'], [$customer->getId(), $customer->getName()]);

        $user = UserDto::fromArray(['name' => 'Ada', 'email' => 'ada@example.com', 'roles' => ['user'], 'customers' => ['acme'], 'passkey_required' => false, 'passkey_setup_pending' => false]);
        $this->assertSame(['Ada', 'ada@example.com', ['user'], ['acme'], false, false], [
            $user->getName(), $user->getEmail(), $user->getRoles(), $user->getCustomers(), $user->isPasskeyRequired(), $user->isPasskeySetupPending(),
        ]);

        $entry = ExtensionDto::fromArray(['id' => '7', 'modified' => 1790000000, 'active' => ['from' => null, 'till' => 5], 'trigger' => ['query' => ['a'], 'variables' => [['name' => 'locale', 'value' => 'de']]], 'data' => ['name' => 'N']]);
        $this->assertSame(['7', 1790000000, null, 5, ['a'], [], [['name' => 'locale', 'value' => 'de']], 'N', ['name' => 'N']], [
            $entry->getId(), $entry->getModified(), $entry->getActiveFrom(), $entry->getActiveTill(), $entry->getQueries(), $entry->getTriggerFilter(),
            $entry->getTriggerVariables(), $entry->getName(), $entry->getData(),
        ]);
    }

    /**
     * Every setter has to write the field its getter reads.
     */
    public function testEverySetterIsReadByItsGetter()
    {
        $checked = 0;
        foreach (glob(__DIR__ . '/../../src/Portal/Dto/*Dto.php') ?: [] as $file) {
            /** @var class-string<AbstractPortalDto> $class */
            $class = 'BatteryIncludedSdk\\Portal\\Dto\\' . basename($file, '.php');
            $reflection = new \ReflectionClass($class);
            if ($reflection->isAbstract()) {
                continue;
            }

            foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                $type = $method->getNumberOfParameters() === 1 ? $method->getParameters()[0]->getType() : null;
                if (!str_starts_with($method->getName(), 'set') || !$type instanceof \ReflectionType || str_contains((string) $method->getDocComment(), 'Dto|array')) {
                    continue;
                }

                $value = match (str_replace('?', '', (string) $type)) {
                    'string' => 'value',
                    'int' => 7,
                    'bool' => true,
                    'array' => ['a', 'b'],
                    'int|float|null' => 2.5,
                    default => 'mixed',
                };
                $suffix = mb_substr($method->getName(), 3);
                $getter = current(array_filter(['get' . $suffix, 'is' . $suffix, 'has' . $suffix], [$reflection, 'hasMethod']));
                $this->assertNotFalse($getter, $class . '::' . $method->getName() . '() has no getter');

                $dto = $class::fromArray([]);
                $this->assertSame($dto, $dto->{$method->getName()}($value));
                $this->assertSame($value, $dto->{$getter}(), $class . '::' . $getter . '()');
                ++$checked;
            }
        }

        $this->assertGreaterThan(100, $checked);
    }

    public function testConstructorsTakeTheRequiredFieldsOfANewEntry()
    {
        $this->assertSame(['name' => 'B2B'], (new ApiKeyDto('B2B'))->toArray());
        $this->assertSame(['field' => '_PRODUCT.categories', 'entries' => []], (new CategoryFacetsConfigDto('_PRODUCT.categories'))->toArray());
        $this->assertSame(['category' => '*', 'facets' => ['a', 'b']], (new CategoryFacetsEntryDto('*', ['x' => 'a', 'y' => 'b']))->toArray());
        $this->assertSame(['data' => ['name' => 'Banner', 'code' => '<b>hi</b>']], (new CodeDto('Banner', '<b>hi</b>'))->toArray());
        $this->assertSame(['sourceField' => '_PRODUCT.price', 'values' => []], (new ComputedFacetDto('_PRODUCT.price'))->toArray());
        $this->assertSame(['sourceField' => 'p', 'values' => [], 'type' => 'range'], (new ComputedFacetDto('p', ComputedFacetDto::TYPE_RANGE))->toArray());
        $this->assertSame(['value' => 'all'], (new ComputedFacetValueDto('all'))->toArray());
        $this->assertSame(['value' => 'cheap', 'condition' => ['from' => null, 'till' => 100]], (new ComputedFacetValueDto('cheap', ['from' => null, 'till' => 100]))->toArray());
        $this->assertSame(['id' => '_PRODUCT.price', 'order' => 1], (new FacetConfigDto('_PRODUCT.price', 1))->toArray());
        $this->assertSame(['id' => 'f', 'order' => 2, 'type' => 'range'], (new FacetConfigDto('f', 2, FacetConfigDto::TYPE_RANGE))->toArray());
        $this->assertSame(['data' => ['name' => 'Boost']], (new OverruleDto('Boost'))->toArray());
        $this->assertSame(['default' => [], 'rules' => []], (new RankingConfigDto())->toArray());
        $this->assertSame(['sort' => '_PRODUCT.price:asc'], (new RankingDefaultDto('_PRODUCT.price:asc'))->toArray());
        $this->assertSame(['sort' => 's', 'variables' => ['locale' => 'de']], (new RankingDefaultDto('s', ['locale' => 'de']))->toArray());
        $this->assertSame(['data' => ['name' => 'Versand', 'url' => '/versand', 'dynamic' => []]], (new RedirectDto('Versand', '/versand'))->toArray());
        $this->assertSame(['field' => '_PRODUCT.name', 'weight' => 1, 'typos' => 0], (new SearchFieldDto('_PRODUCT.name'))->toArray());
        $this->assertSame(['field' => 'f', 'weight' => 2.5, 'typos' => 2], (new SearchFieldDto('f', 2.5, 2))->toArray());
        $this->assertSame(['suggest' => [], 'queryCompletion' => [], 'querySuggestion' => []], (new SuggestConfigDto())->toArray());
        $this->assertSame(['suggest' => ['id'], 'queryCompletion' => ['n'], 'querySuggestion' => []], (new SuggestConfigDto(['a' => 'id'], ['b' => 'n']))->toArray());
        $this->assertSame(['data' => ['name' => 'Tip']], (new TeaserDto('Tip'))->toArray());
        $this->assertSame(['name' => 'locale', 'default' => 'de', 'root' => ['de', 'en']], (new VariableDto('locale', 'de', ['x' => 'de', 'y' => 'en']))->toArray());
    }

    public function testListsAreReadAsDtosAndExtended()
    {
        $categoryFacets = (new CategoryFacetsConfigDto('c'))->addEntry(new CategoryFacetsEntryDto('*', ['a']));
        $this->assertSame(['*'], array_map(static fn (CategoryFacetsEntryDto $entry) => $entry->getCategory(), $categoryFacets->getEntries()));
        $categoryFacets->setEntries([new CategoryFacetsEntryDto('TVs'), ['category' => 'Audio', 'facets' => []]]);
        $this->assertSame(['TVs', 'Audio'], array_map(static fn (CategoryFacetsEntryDto $entry) => $entry->getCategory(), $categoryFacets->getEntries()));
        $this->assertSame('{"field":"c","entries":[{"category":"TVs","facets":[]},{"category":"Audio","facets":[]}]}', json_encode($categoryFacets));

        $computed = ComputedFacetDto::fromArray(['id' => '7', 'sourceField' => 'p', 'values' => [['value' => 'a'], 'broken']]);
        $this->assertSame(7, $computed->getId());
        $this->assertSame(['a'], array_map(static fn (ComputedFacetValueDto $value) => $value->getValue(), $computed->getValues()));
        $computed->addValue(new ComputedFacetValueDto('b', ['red']));
        $this->assertSame(['a', 'b'], array_map(static fn (ComputedFacetValueDto $value) => $value->getValue(), $computed->getValues()));
        $computed->setValues([new ComputedFacetValueDto('c')]);
        $this->assertSame(['id' => '7', 'sourceField' => 'p', 'values' => [['value' => 'c']]], $computed->toArray());

        $ranking = (new RankingConfigDto())->addDefault(new RankingDefaultDto('a'))->addRule(new RankingRuleDto('r', 1));
        $this->assertSame(['a'], array_map(static fn (RankingDefaultDto $default) => $default->getSort(), $ranking->getDefault()));
        $this->assertSame(['r'], array_map(static fn (RankingRuleDto $rule) => $rule->getName(), $ranking->getRules()));
        $ranking->setDefault([new RankingDefaultDto('b', ['locale' => 'de']), ['sort' => 'c']]);
        $this->assertSame(['b', 'c'], array_map(static fn (RankingDefaultDto $default) => $default->getSort(), $ranking->getDefault()));
        $this->assertSame('{"default":[{"sort":"b","variables":{"locale":"de"}},{"sort":"c"}],"rules":[{"name":"r","rank":1,"condition":{}}]}', json_encode($ranking));
    }

    public function testEntriesAreAddedToTheExistingOnes()
    {
        $apiKey = ApiKeyDto::fromArray(['key' => 'secret', 'config' => ['filters' => ['a' => ['comparison' => 'equal', 'value' => 1]], 'variables' => [['name' => 'x', 'value' => 'y']]]]);
        $apiKey->addFilter('b', 'greater', 2.5)->addVariable('locale', 'de');
        $this->assertSame('secret', $apiKey->getKey());
        $this->assertSame(['a' => ['comparison' => 'equal', 'value' => 1], 'b' => ['comparison' => 'greater', 'value' => 2.5]], $apiKey->getFilters());
        $this->assertSame([['name' => 'x', 'value' => 'y'], ['name' => 'locale', 'value' => 'de']], $apiKey->getVariables());

        $redirect = (new RedirectDto('n', '/a'))->addDynamicUrl('/b', ['locale' => 'en', 'channel' => '7'])->addDynamicUrl('/c', []);
        $this->assertSame([
            ['url' => '/b', 'variables' => [['name' => 'locale', 'value' => 'en'], ['name' => 'channel', 'value' => '7']]],
            ['url' => '/c', 'variables' => []],
        ], $redirect->getDynamic());

        $suggest = (new SuggestConfigDto())->addQuerySuggestion('tv', ['locale' => 'de', 'channel' => '7'])->addQuerySuggestion('sale');
        $this->assertSame([
            ['query' => 'tv', 'variables' => [['name' => 'locale', 'value' => 'de'], ['name' => 'channel', 'value' => '7']]],
            ['query' => 'sale', 'variables' => []],
        ], $suggest->getQuerySuggestion());

        $overwrites = SystemOverwritesDto::fromArray(['browse' => ['per_page' => 24]])->setBrowseOption('typos', null);
        $this->assertSame(24, $overwrites->getBrowseOption('per_page'));
        $this->assertNull($overwrites->getBrowseOption('missing'));
        $this->assertSame(['per_page' => 24, 'typos' => null], $overwrites->getBrowse());
    }

    public function testResponseWithOneEntry()
    {
        $response = new PortalResponse('{"id":"tv","synonyms":["tv"]}', 200, SynonymDto::class);

        $this->assertInstanceOf(SynonymDto::class, $response->getDto());
        $this->assertSame(['tv'], $response->getDto()->getSynonyms());
        $this->assertSame([], $response->getDtos());
        $this->assertSame(['id' => 'tv', 'synonyms' => ['tv']], $response->getBody());
    }

    public function testResponseWithAList()
    {
        $response = new PortalResponse('[{"id":"a","synonyms":[]},"broken",{"id":"b","synonyms":[]}]', 200, SynonymDto::class);

        $this->assertNull($response->getDto());
        $this->assertSame(['a', 'b'], array_map(static fn (SynonymDto $synonym) => $synonym->getId(), $response->getDtos()));
    }

    public function testResponseWithPayloadInAField()
    {
        $response = new PortalResponse('{"user":{"name":"Ada"}}', 200, UserDto::class, 'user');
        $this->assertSame('Ada', $response->getDto()?->getName());

        $this->assertNull((new PortalResponse('{"user":"broken"}', 200, UserDto::class, 'user'))->getDto());
        $this->assertNull((new PortalResponse('{}', 200, UserDto::class, 'user'))->getDto());
    }

    public function testErrorResponsesHaveNoDtos()
    {
        foreach ([['{"message":"Forbidden"}', 403], ['[]', 200], ['"string"', 200], ['', 200]] as [$raw, $status]) {
            $response = new PortalResponse($raw, $status, SynonymDto::class);

            $this->assertNull($response->getDto());
            $this->assertSame([], $response->getDtos());
        }
    }
}
