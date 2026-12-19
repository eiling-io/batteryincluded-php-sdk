<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Pdp;

use BatteryIncludedSdk\Pdp\PdpStruct;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PdpStruct::class)]
class PdpStructTest extends TestCase
{
    public function testDefaultValues()
    {
        $struct = new PdpStruct('1002');

        $this->assertSame('1002', $struct->getIdentifier());
        $this->assertSame('PRODUCT', $struct->getType());
        $this->assertSame('PRODUCT-1002', $struct->getDocumentId());
        $this->assertNull($struct->getInclude());
        $this->assertNull($struct->getLocale());
        $this->assertNull($struct->getAvailability());
        $this->assertSame([], $struct->getVariables());
        $this->assertSame([], $struct->getFilters());
    }

    public function testTheTypeIsPrefixedInUpperCase()
    {
        $this->assertSame('BLOG-1', (new PdpStruct('1', 'blog'))->getDocumentId());
    }

    public function testSettersAreFluent()
    {
        $struct = new PdpStruct('1002');

        $this->assertSame($struct, $struct->setInclude([PdpStruct::INCLUDE_VARIANTS]));
        $this->assertSame($struct, $struct->setLocale('de_DE'));
        $this->assertSame($struct, $struct->setAvailability('ch'));
        $this->assertSame($struct, $struct->addVariable('currency', 'chf'));
        $this->assertSame($struct, $struct->addFilter('_PRODUCT.stores', 'store-1'));
        $this->assertSame($struct, $struct->addFilters(['_PRODUCT.properties.Color' => ['Black']]));

        $this->assertSame(['variants'], $struct->getInclude());
        $this->assertSame('de_DE', $struct->getLocale());
        $this->assertSame('ch', $struct->getAvailability());
        $this->assertSame(['currency' => 'chf'], $struct->getVariables());
        $this->assertSame(
            ['_PRODUCT.stores' => ['store-1'], '_PRODUCT.properties.Color' => ['Black']],
            $struct->getFilters()
        );
    }

    public function testIncludeIsDeduplicatedAndCanBeReset()
    {
        $struct = (new PdpStruct('1002'))->setInclude(['variants', 'recommendations', 'variants']);

        $this->assertSame(['variants', 'recommendations'], $struct->getInclude());
        $this->assertSame([], $struct->setInclude([])->getInclude());
        $this->assertNull($struct->setInclude(null)->getInclude());
    }
}
