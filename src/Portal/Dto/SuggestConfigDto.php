<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal\Dto;

/**
 * Fields of the suggestions and word completions, and the suggestions shown before the visitor types.
 */
class SuggestConfigDto extends AbstractPortalDto
{
    /**
     * @param string[] $suggest
     * @param string[] $queryCompletion
     */
    public function __construct(array $suggest = [], array $queryCompletion = [])
    {
        $this->data = ['suggest' => array_values($suggest), 'queryCompletion' => array_values($queryCompletion), 'querySuggestion' => []];
    }

    /**
     * @return string[]
     */
    public function getSuggest(): array
    {
        return $this->readStrings('suggest');
    }

    /**
     * @param string[] $suggest
     */
    public function setSuggest(array $suggest): static
    {
        return $this->write('suggest', array_values($suggest));
    }

    /**
     * @return string[]
     */
    public function getQueryCompletion(): array
    {
        return $this->readStrings('queryCompletion');
    }

    /**
     * @param string[] $queryCompletion
     */
    public function setQueryCompletion(array $queryCompletion): static
    {
        return $this->write('queryCompletion', array_values($queryCompletion));
    }

    public function getQuerySuggestion(): array
    {
        return $this->readArray('querySuggestion');
    }

    public function setQuerySuggestion(array $querySuggestion): static
    {
        return $this->write('querySuggestion', $querySuggestion);
    }

    /**
     * @param array<string, string> $variables limits the suggestion to requests with these variables, e.g. `['locale' => 'de']`
     */
    public function addQuerySuggestion(string $query, array $variables = []): static
    {
        $pairs = [];
        foreach ($variables as $name => $value) {
            $pairs[] = ['name' => (string) $name, 'value' => (string) $value];
        }
        $this->data['querySuggestion'] = [...$this->getQuerySuggestion(), ['query' => $query, 'variables' => $pairs]];

        return $this;
    }
}
