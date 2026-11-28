<?php

declare(strict_types=1);

namespace BatteryIncludedSdk\Portal;

use BatteryIncludedSdk\Portal\Dto\OverruleDto;
use BatteryIncludedSdk\Service\Response;

/**
 * Overrules are extension entries with two more endpoints: import of an export file and deletion of all entries.
 *
 * @extends ExtensionService<OverruleDto>
 */
class OverruleService extends ExtensionService
{
    public function __construct(PortalClient $portalClient)
    {
        parent::__construct($portalClient, self::OVERRULES);
    }

    public function deleteEntries(): Response
    {
        return $this->portalClient->delete($this->path($this->type) . '/');
    }

    /**
     * @param array $file     decoded export file of the portal
     * @param int[] $selected positions of the entries to import, all without
     * @param bool  $dryRun   returns the import plan without writing
     */
    public function import(array $file, array $selected = [], bool $dryRun = false): Response
    {
        $body = ['file' => $file];
        if ($selected !== []) {
            $body['selected'] = array_values($selected);
        }

        return $this->portalClient->post($this->path($this->type . '/import'), $body, $dryRun ? ['dryRun' => '1'] : []);
    }
}
