<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\AiSynonymDto;
use BatteryIncludedSdk\Portal\Dto\SynonymDto;
use BatteryIncludedSdk\Service\Response;

class SynonymService extends AbstractPortalService
{
    /**
     * @return PortalResponse<SynonymDto>
     */
    public function getSynonyms(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('synonyms')), SynonymDto::class);
    }

    /**
     * Replaces all synonyms of the collection, synonyms missing in the list are deleted.
     *
     * @param array<int, SynonymDto|array> $synonyms
     *
     * @return PortalResponse<SynonymDto>
     */
    public function replaceSynonyms(array $synonyms): PortalResponse
    {
        $response = $this->portalClient->put($this->path('synonyms'), $this->payloads($synonyms, SynonymDto::class));

        return $this->typed($response, SynonymDto::class);
    }

    public function deleteSynonyms(): Response
    {
        return $this->portalClient->delete($this->path('synonyms'));
    }

    /**
     * Creates or updates a synonym. Without root all words are equal, with root only a search for the root finds the
     * synonyms (one way).
     *
     * @param SynonymDto|string[] $synonyms the words, or a SynonymDto whose root and locale are used
     *
     * @return PortalResponse<SynonymDto>
     */
    public function saveSynonym(string $id, array|SynonymDto $synonyms, ?string $root = null, ?string $locale = null): PortalResponse
    {
        if (!$synonyms instanceof SynonymDto) {
            $synonyms = (new SynonymDto($id, $synonyms))->setRoot($root)->setLocale($locale);
        }

        return $this->typed($this->portalClient->put($this->path('synonyms', $id), $synonyms->without('id')), SynonymDto::class);
    }

    public function deleteSynonym(string $id): Response
    {
        return $this->portalClient->delete($this->path('synonyms', $id));
    }

    /**
     * `{configured: bool}`, AI suggestions need a LLM configured for the collection.
     */
    public function getAiStatus(): Response
    {
        return $this->portalClient->get($this->path('ai-synonyms/status'));
    }

    /**
     * Pending suggestions.
     *
     * @return PortalResponse<AiSynonymDto>
     */
    public function getAiSuggestions(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('ai-synonyms')), AiSynonymDto::class);
    }

    /**
     * Generates and stores suggestions, they become synonyms once accepted.
     *
     * @param array<string, string> $options
     *
     * @return PortalResponse<AiSynonymDto>
     */
    public function generateAiSuggestions(array $options = []): PortalResponse
    {
        // the api expects a json object, an empty php array would be sent as list
        $response = $this->portalClient->post($this->path('generate-ai-synonyms'), (object) $options);

        return $this->typed($response, AiSynonymDto::class);
    }

    public function acceptAiSuggestion(string|int $id): Response
    {
        return $this->portalClient->patch($this->path('ai-synonyms', $id), ['status' => 'accepted']);
    }

    public function rejectAiSuggestion(string|int $id): Response
    {
        return $this->portalClient->patch($this->path('ai-synonyms', $id), ['status' => 'rejected']);
    }
}
