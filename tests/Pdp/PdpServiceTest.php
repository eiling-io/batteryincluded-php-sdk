<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Pdp;

use BatteryIncludedSdk\Availability\AvailabilityResolver;
use BatteryIncludedSdk\Client\ApiClient;
use BatteryIncludedSdk\Client\CurlHttpClient;
use BatteryIncludedSdk\I18n\I18nResolver;
use BatteryIncludedSdk\Pdp\PdpResponse;
use BatteryIncludedSdk\Pdp\PdpService;
use BatteryIncludedSdk\Pdp\PdpStruct;
use BatteryIncludedSdk\Service\Response;
use BatteryIncludedSdkTests\Helper;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PdpService::class)]
#[CoversClass(PdpResponse::class)]
#[UsesClass(PdpStruct::class)]
#[UsesClass(ApiClient::class)]
#[UsesClass(CurlHttpClient::class)]
#[UsesClass(Response::class)]
#[UsesClass(I18nResolver::class)]
#[UsesClass(AvailabilityResolver::class)]
class PdpServiceTest extends TestCase
{
    public function testLoadAgainstLiveApi()
    {
        $service = new PdpService(Helper::getApiClient());
        $struct = (new PdpStruct('100'))->setLocale('en')->setAvailability('ch');

        // the other live tests import the collection, the cluster can answer 404 for a document meanwhile
        $response = $service->load($struct);
        for ($try = 0; $try < 30 && !$response->isSuccessful(); ++$try) {
            sleep(2);
            $response = $service->load($struct);
        }

        $this->assertTrue($response->isSuccessful(), (string) $response->getErrorMessage());
        $document = $response->getDocument();
        $this->assertSame('PRODUCT-100', $document['id']);
        $this->assertNotSame('', $document['_PRODUCT']['name']);
        $this->assertArrayNotHasKey('_PRODUCT_i18n', $document);
        $this->assertArrayNotHasKey('_PRODUCT_availability', $document);
        $this->assertArrayHasKey('_PRODUCT_i18n', $response->getRawDocument());
        $this->assertSame(['related', 'also', 'together'], array_keys($response->getRecommendations()));
    }

    public function testBlocksCanBeSkippedAgainstLiveApi()
    {
        $service = new PdpService(Helper::getApiClient());
        $struct = (new PdpStruct('100'))->setInclude([]);

        $response = $service->load($struct);
        for ($try = 0; $try < 30 && !$response->isSuccessful(); ++$try) {
            sleep(2);
            $response = $service->load($struct);
        }

        $body = $response->getBody();
        $this->assertArrayHasKey('document', $body);
        $this->assertArrayHasKey('ai', $body);
        $this->assertArrayNotHasKey('variants', $body);
        $this->assertArrayNotHasKey('recommendations', $body);
    }

    public function testUnknownIdAgainstLiveApi()
    {
        $response = (new PdpService(Helper::getApiClient()))->load(new PdpStruct('does-not-exist'));

        $this->assertSame(404, $response->getStatusCode());
        $this->assertFalse($response->isSuccessful());
        $this->assertSame([], $response->getDocument());
        $this->assertNull($response->getCatcher());
    }
}
