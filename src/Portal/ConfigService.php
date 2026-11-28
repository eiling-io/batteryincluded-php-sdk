<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\BrowseUiConfigDto;
use BatteryIncludedSdk\Portal\Dto\CategoryFacetsConfigDto;
use BatteryIncludedSdk\Portal\Dto\ComputedFacetDto;
use BatteryIncludedSdk\Portal\Dto\ComputingConfigDto;
use BatteryIncludedSdk\Portal\Dto\FacetConfigDto;
use BatteryIncludedSdk\Portal\Dto\GroupingConfigDto;
use BatteryIncludedSdk\Portal\Dto\LlmConfigDto;
use BatteryIncludedSdk\Portal\Dto\RankingConfigDto;
use BatteryIncludedSdk\Portal\Dto\SearchFieldDto;
use BatteryIncludedSdk\Portal\Dto\SuggestConfigDto;
use BatteryIncludedSdk\Portal\Dto\SystemOverwritesDto;
use BatteryIncludedSdk\Portal\Dto\VariableDto;
use BatteryIncludedSdk\Service\Response;

/**
 * Configuration of a collection: response fields, suggest, relevance, filters, variants and variables. Every update
 * sends the complete configuration of its area, so read it with the getter, change the DTO and send it back.
 */
class ConfigService extends AbstractPortalService
{
    /**
     * Fields returned with every hit of browse: `['id', '_PRODUCT.name', ...]`.
     */
    public function getResponseFields(): Response
    {
        return $this->portalClient->get($this->path('config/response'));
    }

    /**
     * @param string[] $values
     */
    public function updateResponseFields(array $values): Response
    {
        return $this->portalClient->patch($this->path('config/response'), array_values($values));
    }

    /**
     * Fields returned as facets.
     */
    public function getResponseFacets(): Response
    {
        return $this->portalClient->get($this->path('config/response/facets'));
    }

    /**
     * @param string[] $values
     */
    public function updateResponseFacets(array $values): Response
    {
        return $this->portalClient->patch($this->path('config/response/facets'), array_values($values));
    }

    /**
     * Fields the result can be sorted by.
     */
    public function getSortableFields(): Response
    {
        return $this->portalClient->get($this->path('config/response/sortable'));
    }

    /**
     * @param string[] $values
     */
    public function updateSortableFields(array $values): Response
    {
        return $this->portalClient->patch($this->path('config/response/sortable'), array_values($values));
    }

    /**
     * Fields returned with every suggested document.
     */
    public function getSuggestResponseFields(): Response
    {
        return $this->portalClient->get($this->path('config/response-suggest'));
    }

    /**
     * @param string[] $values
     */
    public function updateSuggestResponseFields(array $values): Response
    {
        return $this->portalClient->patch($this->path('config/response-suggest'), array_values($values));
    }

    /**
     * Queries that are not answered.
     */
    public function getQueryBlacklist(): Response
    {
        return $this->portalClient->get($this->path('config/query-blacklist'));
    }

    /**
     * @param string[] $values
     */
    public function updateQueryBlacklist(array $values): Response
    {
        return $this->portalClient->patch($this->path('config/query-blacklist'), array_values($values));
    }

    /**
     * Fields of the suggestions and word completions, first click suggestions.
     *
     * @return PortalResponse<SuggestConfigDto>
     */
    public function getSuggest(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/suggest')), SuggestConfigDto::class);
    }

    /**
     * @return PortalResponse<SuggestConfigDto>
     */
    public function updateSuggest(array|SuggestConfigDto $suggest): PortalResponse
    {
        return $this->typed($this->portalClient->patch($this->path('config/suggest'), $this->payload($suggest, SuggestConfigDto::class)), SuggestConfigDto::class);
    }

    /**
     * Searched fields, their priority and typo tolerance.
     *
     * @return PortalResponse<SearchFieldDto>
     */
    public function getSearchFields(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/search')), SearchFieldDto::class);
    }

    /**
     * @param array<int, SearchFieldDto|array> $searchFields
     *
     * @return PortalResponse<SearchFieldDto>
     */
    public function updateSearchFields(array $searchFields): PortalResponse
    {
        return $this->typed($this->portalClient->patch($this->path('config/search'), $this->payloads($searchFields, SearchFieldDto::class)), SearchFieldDto::class);
    }

    /**
     * Default sorts and ranking rules.
     *
     * @return PortalResponse<RankingConfigDto>
     */
    public function getRanking(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/ranking')), RankingConfigDto::class);
    }

    /**
     * @return PortalResponse<RankingConfigDto>
     */
    public function updateRanking(array|RankingConfigDto $ranking): PortalResponse
    {
        return $this->typed($this->portalClient->put($this->path('config/ranking'), $this->payload($ranking, RankingConfigDto::class)), RankingConfigDto::class);
    }

    /**
     * Filters shown in the result, their type and order.
     *
     * @return PortalResponse<FacetConfigDto>
     */
    public function getFacets(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/facets')), FacetConfigDto::class);
    }

    /**
     * @param array<int, FacetConfigDto|array> $facets
     *
     * @return PortalResponse<FacetConfigDto>
     */
    public function updateFacets(array $facets): PortalResponse
    {
        return $this->typed($this->portalClient->put($this->path('config/facets'), $this->payloads($facets, FacetConfigDto::class)), FacetConfigDto::class);
    }

    /**
     * Category field and the filters shown per category.
     *
     * @return PortalResponse<CategoryFacetsConfigDto>
     */
    public function getCategoryFacets(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/facets/categories')), CategoryFacetsConfigDto::class);
    }

    /**
     * @return PortalResponse<CategoryFacetsConfigDto>
     */
    public function updateCategoryFacets(array|CategoryFacetsConfigDto $categoryFacets): PortalResponse
    {
        return $this->typed($this->portalClient->put($this->path('config/facets/categories'), $this->payload($categoryFacets, CategoryFacetsConfigDto::class)), CategoryFacetsConfigDto::class);
    }

    /**
     * Filters computed from another field.
     *
     * @return PortalResponse<ComputedFacetDto>
     */
    public function getComputedFacets(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/facets/computed')), ComputedFacetDto::class);
    }

    /**
     * @return PortalResponse<ComputedFacetDto>
     */
    public function createComputedFacet(array|ComputedFacetDto $facet): PortalResponse
    {
        $response = $this->portalClient->post($this->path('config/facets/computed'), $this->payload($facet, ComputedFacetDto::class, 'id'));

        return $this->typed($response, ComputedFacetDto::class);
    }

    /**
     * @return PortalResponse<ComputedFacetDto>
     */
    public function updateComputedFacet(string|int $id, array|ComputedFacetDto $facet): PortalResponse
    {
        $response = $this->portalClient->put($this->path('config/facets/computed', $id), $this->payload($facet, ComputedFacetDto::class, 'id'));

        return $this->typed($response, ComputedFacetDto::class);
    }

    public function deleteComputedFacet(string|int $id): Response
    {
        return $this->portalClient->delete($this->path('config/facets/computed', $id));
    }

    /**
     * Grouping of the hits (variants).
     *
     * @return PortalResponse<GroupingConfigDto>
     */
    public function getGrouping(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/grouping')), GroupingConfigDto::class);
    }

    /**
     * @return PortalResponse<GroupingConfigDto>
     */
    public function updateGrouping(array|GroupingConfigDto $grouping): PortalResponse
    {
        return $this->typed($this->portalClient->patch($this->path('config/grouping'), $this->payload($grouping, GroupingConfigDto::class)), GroupingConfigDto::class);
    }

    /**
     * Source and output fields of the computed scores.
     *
     * @return PortalResponse<ComputingConfigDto>
     */
    public function getComputing(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/computing')), ComputingConfigDto::class);
    }

    /**
     * @return PortalResponse<ComputingConfigDto>
     */
    public function updateComputing(array|ComputingConfigDto $computing): PortalResponse
    {
        return $this->typed($this->portalClient->put($this->path('config/computing'), $this->payload($computing, ComputingConfigDto::class)), ComputingConfigDto::class);
    }

    /**
     * LLM of the collection.
     *
     * @return PortalResponse<LlmConfigDto>
     */
    public function getLlm(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/llm')), LlmConfigDto::class);
    }

    /**
     * @return PortalResponse<LlmConfigDto>
     */
    public function updateLlm(array|LlmConfigDto $llm): PortalResponse
    {
        return $this->typed($this->portalClient->put($this->path('config/llm'), $this->payload($llm, LlmConfigDto::class)), LlmConfigDto::class);
    }

    /**
     * Low level search parameters. Only employees of BatteryIncluded may update them.
     *
     * @return PortalResponse<SystemOverwritesDto>
     */
    public function getSystemOverwrites(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/system-overwrites')), SystemOverwritesDto::class);
    }

    /**
     * @return PortalResponse<SystemOverwritesDto>
     */
    public function updateSystemOverwrites(array|SystemOverwritesDto $systemOverwrites): PortalResponse
    {
        return $this->typed($this->portalClient->patch($this->path('config/system-overwrites'), $this->payload($systemOverwrites, SystemOverwritesDto::class)), SystemOverwritesDto::class);
    }

    /**
     * Collection variables such as `locale`.
     *
     * @return PortalResponse<VariableDto>
     */
    public function getVariables(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('config/variables')), VariableDto::class);
    }

    /**
     * @param array<int, VariableDto|array> $variables
     *
     * @return PortalResponse<VariableDto>
     */
    public function updateVariables(array $variables): PortalResponse
    {
        return $this->typed($this->portalClient->patch($this->path('config/variables'), $this->payloads($variables, VariableDto::class)), VariableDto::class);
    }

    /**
     * How the portal renders the documents of the collection.
     *
     * @return PortalResponse<BrowseUiConfigDto>
     */
    public function getBrowseUi(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('ui/browse')), BrowseUiConfigDto::class);
    }

    /**
     * @return PortalResponse<BrowseUiConfigDto>
     */
    public function updateBrowseUi(array|BrowseUiConfigDto $browseUi): PortalResponse
    {
        return $this->typed($this->portalClient->patch($this->path('ui/browse'), $this->payload($browseUi, BrowseUiConfigDto::class)), BrowseUiConfigDto::class);
    }
}
