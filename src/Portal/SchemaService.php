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
     * @return PortalResponse<SchemaDto>
     */
    public function getSchema(): PortalResponse
    {
        return $this->typed($this->portalClient->get($this->path('schema')), SchemaDto::class);
    }

    /**
     * Changes the given fields only, e.g. `(new SchemaFieldDto('_PRODUCT.brand'))->setFacet(true)->setLabel('Brand')`.
     * Settings that are not sent keep their value, `setDrop(true)` removes a field.
     *
     * A change of how a field is indexed (filterable, sortable, type, language, ...) indexes all documents again. The
     * request can take more than a minute for a large collection, give the http client a write timeout of at least
     * 120 seconds.
     *
     * @param array<int, SchemaFieldDto|array> $fields
     */
    public function updateFields(array $fields): Response
    {
        return $this->portalClient->patch($this->path('schema'), ['fields' => $this->payloads($fields, SchemaFieldDto::class)]);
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
