<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Pdp;

use BatteryIncludedSdk\Availability\AvailabilityResolver;
use BatteryIncludedSdk\Client\ApiClient;
use BatteryIncludedSdk\Client\HttpClientInterface;
use BatteryIncludedSdk\I18n\I18nResolver;
use BatteryIncludedSdk\Pdp\PdpResponse;
use BatteryIncludedSdk\Pdp\PdpService;
use BatteryIncludedSdk\Pdp\PdpStruct;
use BatteryIncludedSdk\Service\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PdpService::class)]
#[CoversClass(PdpResponse::class)]
#[UsesClass(PdpStruct::class)]
#[UsesClass(ApiClient::class)]
#[UsesClass(I18nResolver::class)]
#[UsesClass(AvailabilityResolver::class)]
#[UsesClass(Response::class)]
class PdpServiceRequestTest extends TestCase
{
    private const URL = 'https://api.test/collections/customer.test/documents/pdp';

    private array $requests = [];

    public function testOnlyTheIdIsSentByDefault()
    {
        $response = $this->createService()->load(new PdpStruct('1002'));

        $this->assertSame(self::URL . '?id=PRODUCT-1002', $this->requests[0]['url']);
        $this->assertSame('GET', $this->requests[0]['method']);
        $this->assertNull($response->getLocale());
        $this->assertNull($response->getAvailability());
        $this->assertArrayHasKey('_PRODUCT_i18n', $response->getDocument());
    }

    public function testIncludeIsSentCommaSeparated()
    {
        $struct = (new PdpStruct('1002'))->setInclude([PdpStruct::INCLUDE_VARIANTS, PdpStruct::INCLUDE_RECOMMENDATIONS]);
        $this->createService()->load($struct);

        $this->assertSame(self::URL . '?id=PRODUCT-1002&include=variants%2Crecommendations', $this->requests[0]['url']);
    }

    public function testEmptyIncludeIsSentToSkipAllBlocks()
    {
        $this->createService()->load((new PdpStruct('1', 'blog'))->setInclude([]));

        $this->assertSame(self::URL . '?id=BLOG-1&include=', $this->requests[0]['url']);
    }

    public function testLocaleAndAvailabilityAreSentNormalizedAndMerged()
    {
        $struct = (new PdpStruct('1002'))->setLocale('de_DE')->setAvailability('CH');
        $response = $this->createService()->load($struct);

        $this->assertSame(
            self::URL . '?id=PRODUCT-1002&v%5Blocale%5D=de-de&v%5Bavailability%5D=ch',
            $this->requests[0]['url']
        );
        $this->assertSame('de_DE', $response->getLocale());
        $this->assertSame('CH', $response->getAvailability());
        $this->assertSame(
            ['id' => 'PRODUCT-1002', '_PRODUCT' => ['name' => 'Fernseher', 'price' => 749]],
            $response->getDocument()
        );
    }

    public function testVariablesOverrideLocaleAndAvailability()
    {
        $struct = (new PdpStruct('1002'))
            ->setLocale('de')
            ->setAvailability('de')
            ->addVariable('locale', 'EN_US')
            ->addVariable('availability', 'AT')
            ->addVariable('currency', 'eur');
        $response = $this->createService()->load($struct);

        $this->assertSame(
            self::URL . '?id=PRODUCT-1002&v%5Blocale%5D=en-us&v%5Bavailability%5D=at&v%5Bcurrency%5D=eur',
            $this->requests[0]['url']
        );
        $this->assertSame('EN_US', $response->getLocale());
        $this->assertSame('AT', $response->getAvailability());
        $this->assertSame('TV', $response->getDocument()['_PRODUCT']['name']);
    }

    public function testFiltersAreSentLikeInBrowse()
    {
        $this->createService()->load((new PdpStruct('1002'))->addFilter('_PRODUCT.stores', 'store-1'));

        $this->assertSame(self::URL . '?id=PRODUCT-1002&f%5B_PRODUCT.stores%5D%5B0%5D=store-1', $this->requests[0]['url']);
    }

    public function testUnknownIdRendersEmpty()
    {
        $response = $this->createService(404, '<h1>Document not found</h1>')->load(new PdpStruct('unknown'));

        $this->assertFalse($response->isSuccessful());
        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame([], $response->getDocument());
    }

    private function createService(int $statusCode = 200, ?string $body = null): PdpService
    {
        $body ??= (string) json_encode([
            'document' => [
                'id' => 'PRODUCT-1002',
                '_PRODUCT' => ['name' => 'TV', 'price' => 699],
                '_PRODUCT_i18n' => ['de-de' => ['name' => 'Fernseher'], 'en-us' => ['name' => 'TV']],
                '_PRODUCT_availability' => ['ch' => ['price' => 749]],
            ],
            'ai' => ['catcher' => null, 'pick' => null],
        ]);

        // records the requests instead of sending them, the gateway may deliver every locale
        $httpClient = new class(function (array $request) {
            $this->requests[] = $request;
        }, $statusCode, $body) implements HttpClientInterface {
            public function __construct(private \Closure $record, private int $statusCode, private string $body)
            {
            }

            public function send(string $url, string $method, array $header, string $data): Response
            {
                ($this->record)(['url' => $url, 'method' => $method]);

                return new Response($this->body, $this->statusCode);
            }
        };

        return new PdpService(new ApiClient($httpClient, 'https://api.test/collections/', 'customer.test', 'secret'));
    }
}
