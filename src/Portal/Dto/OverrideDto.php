<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Manual override of a query: pin, hide or replace results.
 */
class OverrideDto extends AbstractPortalDto
{
    protected const MAPS = ['rule'];

    public function __construct(string $id, ?string $query = null, ?string $match = null)
    {
        $this->data['id'] = $id;
        // the api requires the rule, even an empty one
        $this->data['rule'] = [];
        $this->setQuery($query)->setMatch($match);
    }

    public function getId(): ?string
    {
        return $this->readString('id');
    }

    public function setId(?string $id): static
    {
        return $this->write('id', $id);
    }

    public function getQuery(): ?string
    {
        return $this->readString('rule.query');
    }

    public function setQuery(?string $query): static
    {
        return $this->write('rule.query', $query);
    }

    public function getMatch(): ?string
    {
        return $this->readString('rule.match');
    }

    public function setMatch(?string $match): static
    {
        return $this->write('rule.match', $match);
    }

    public function getRuleFilterBy(): ?string
    {
        return $this->readString('rule.filter_by');
    }

    public function setRuleFilterBy(?string $ruleFilterBy): static
    {
        return $this->write('rule.filter_by', $ruleFilterBy);
    }

    public function getIncludes(): array
    {
        return $this->readArray('includes');
    }

    public function setIncludes(array $includes): static
    {
        return $this->write('includes', $includes);
    }

    public function getExcludes(): array
    {
        return $this->readArray('excludes');
    }

    public function setExcludes(array $excludes): static
    {
        return $this->write('excludes', $excludes);
    }

    public function getFilterBy(): ?string
    {
        return $this->readString('filter_by');
    }

    public function setFilterBy(?string $filterBy): static
    {
        return $this->write('filter_by', $filterBy);
    }

    public function getSortBy(): ?string
    {
        return $this->readString('sort_by');
    }

    public function setSortBy(?string $sortBy): static
    {
        return $this->write('sort_by', $sortBy);
    }

    public function getReplaceQuery(): ?string
    {
        return $this->readString('replace_query');
    }

    public function setReplaceQuery(?string $replaceQuery): static
    {
        return $this->write('replace_query', $replaceQuery);
    }

    public function isRemoveMatchedTokens(): ?bool
    {
        return $this->readBool('remove_matched_tokens');
    }

    public function setRemoveMatchedTokens(?bool $removeMatchedTokens): static
    {
        return $this->write('remove_matched_tokens', $removeMatchedTokens);
    }

    public function isFilterCuratedHits(): ?bool
    {
        return $this->readBool('filter_curated_hits');
    }

    public function setFilterCuratedHits(?bool $filterCuratedHits): static
    {
        return $this->write('filter_curated_hits', $filterCuratedHits);
    }

    public function getEffectiveFromTs(): ?int
    {
        return $this->readInt('effective_from_ts');
    }

    public function setEffectiveFromTs(?int $effectiveFromTs): static
    {
        return $this->write('effective_from_ts', $effectiveFromTs);
    }

    public function getEffectiveToTs(): ?int
    {
        return $this->readInt('effective_to_ts');
    }

    public function setEffectiveToTs(?int $effectiveToTs): static
    {
        return $this->write('effective_to_ts', $effectiveToTs);
    }

    public function isStopProcessing(): ?bool
    {
        return $this->readBool('stop_processing');
    }

    public function setStopProcessing(?bool $stopProcessing): static
    {
        return $this->write('stop_processing', $stopProcessing);
    }

    public const MATCH_EXACT = 'exact';

    public const MATCH_CONTAINS = 'contains';

    /**
     * Pins a document, optionally to a position (1 is the first hit).
     */
    public function addInclude(string $documentId, ?int $position = null): static
    {
        $include = ['id' => $documentId];
        if ($position !== null) {
            $include['position'] = $position;
        }
        $this->data['includes'] = [...$this->getIncludes(), $include];

        return $this;
    }

    /**
     * Hides a document.
     */
    public function addExclude(string $documentId): static
    {
        $this->data['excludes'] = [...$this->getExcludes(), ['id' => $documentId]];

        return $this;
    }
}
