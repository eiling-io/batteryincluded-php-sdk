<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\ChecklistDto;
use BatteryIncludedSdk\Portal\Dto\SchemaDto;
use BatteryIncludedSdk\Portal\Dto\SchemaFieldDto;
use BatteryIncludedSdk\Portal\Dto\SchemaStatusDto;
use BatteryIncludedSdk\Service\Response;

/**
 * Schema of the collection: which fields exist, which are filterable or sortable, their language, label and unit.
 */
class SchemaService extends AbstractPortalService
{
    /**
     * Settings of the index, in contrast to label and unit, which only the portal stores.
     */
    private const INDEX_SETTINGS = ['type', 'facet', 'optional', 'sort', 'index', 'infix', 'stem', 'locale', 'embed', 'symbols_to_index', 'token_separators'];

    /**
     * @return PortalResponse<SchemaDto>
     */
    public function getSchema(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('schema')), SchemaDto::class);
    }

    /**
     * Changes the given fields only, e.g. `(new SchemaFieldDto('_PRODUCT.brand'))->setFacet(true)->setLabel('Brand')`.
     * `setDrop(true)` removes a field. The change is applied asynchronously, see getStatus().
     *
     * The api cannot change how an existing field is indexed (filterable, sortable, type, language, ...), it has to be
     * dropped and added again in the same request. The service does that: it reads the schema, keeps all other
     * settings of the field and sends nothing for fields that already have the requested settings.
     *
     * @param array<int, SchemaFieldDto|array> $fields
     */
    public function updateFields(array $fields): Response
    {
        $fields = $this->payloads($fields, SchemaFieldDto::class);

        $schema = null;
        $payload = [];
        foreach ($fields as $field) {
            $data = $field instanceof SchemaFieldDto ? $field->toArray() : null;
            $settings = $data === null ? [] : array_intersect_key($data, array_flip(self::INDEX_SETTINGS));
            // label and unit are stored together: sending only one overwrites the other with "undefined"
            $incomplete = $data !== null && array_key_exists('label', $data) !== array_key_exists('unit', $data);
            if ($data === null || ($data['drop'] ?? false) === true || ($settings === [] && !$incomplete)) {
                $payload[] = $field;
                continue;
            }

            $schema ??= $this->getSchema()->getDto() ?? SchemaDto::fromArray([]);
            $stored = $schema->getField((string) $field->getName())?->toArray();
            if ($incomplete) {
                $data += ['label' => (string) ($stored['label'] ?? ''), 'unit' => (string) ($stored['unit'] ?? '')];
            }

            if ($stored === null || $settings === []) {
                $payload[] = SchemaFieldDto::fromArray($data);
            } elseif (array_intersect_key($stored, $settings) !== $settings) {
                $payload[] = (new SchemaFieldDto((string) $field->getName()))->setDrop(true);
                $payload[] = SchemaFieldDto::fromArray($data + $stored);
            } elseif (array_diff_key($data, $settings, ['name' => true]) !== []) {
                // the index settings are unchanged, sending them would be rejected
                $payload[] = SchemaFieldDto::fromArray(array_diff_key($data, $settings));
            }
        }

        if ($payload === []) {
            // every field already has the requested settings
            return new Response('"OK"', 200);
        }

        return $this->portalClient->patch($this->path('schema'), ['fields' => $payload]);
    }

    /**
     * @return PortalResponse<SchemaStatusDto>
     */
    public function getStatus(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('schema/status')), SchemaStatusDto::class);
    }

    /**
     * Removes all fields of the schema, only the auto field stays.
     */
    public function truncate(): Response
    {
        return $this->portalClient->post($this->path('schema/truncate'));
    }

    /**
     * Clears the values of a field in all documents.
     */
    public function clearField(string $field): Response
    {
        return $this->portalClient->delete($this->path('schema/truncate', $field));
    }

    /**
     * @return PortalResponse<ChecklistDto>
     */
    public function getChecklist(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('checklist')), ChecklistDto::class);
    }
}
