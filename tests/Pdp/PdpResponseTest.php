<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Pdp;

use BatteryIncludedSdk\Availability\AvailabilityResolver;
use BatteryIncludedSdk\I18n\I18nResolver;
use BatteryIncludedSdk\Pdp\PdpResponse;
use BatteryIncludedSdk\Service\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PdpResponse::class)]
#[UsesClass(Response::class)]
#[UsesClass(I18nResolver::class)]
#[UsesClass(AvailabilityResolver::class)]
class PdpResponseTest extends TestCase
{
    public function testDocumentIsResolvedForLocaleAndAvailability()
    {
        $response = new PdpResponse($this->body(), 200, 'en', 'ch');

        $this->assertSame(
            ['id' => 'PRODUCT-2', 'type' => 'PRODUCT', '_PRODUCT' => ['name' => 'TV', 'price' => 749]],
            $response->getDocument()
        );
        $this->assertArrayHasKey('_PRODUCT_i18n', $response->getRawDocument());
        $this->assertArrayHasKey('_PRODUCT_availability', $response->getRawDocument());
        $this->assertSame('en', $response->getLocale());
        $this->assertSame('ch', $response->getAvailability());
    }

    public function testWithoutLocaleAndAvailabilityTheDocumentsAreUntouched()
    {
        $response = new PdpResponse($this->body(), 200);

        $this->assertSame($response->getRawDocument(), $response->getDocument());
        $this->assertArrayHasKey('_PRODUCT_i18n', $response->getVariants()[0]['document']);
        $this->assertNull($response->getLocale());
        $this->assertNull($response->getAvailability());
    }

    public function testAiTexts()
    {
        $response = new PdpResponse($this->body(), 200);

        $this->assertSame('Sharp picture for long evenings', $response->getCatcher());
        $this->assertSame(['name' => 'bestseller', 'category' => 'TV > OLED'], $response->getPick());
    }

    public function testAiTextsAreNullIfNothingWasGenerated()
    {
        $response = new PdpResponse((string) json_encode(['document' => ['id' => 'BLOG-1'], 'ai' => ['catcher' => null, 'pick' => null]]), 200);

        $this->assertNull($response->getCatcher());
        $this->assertNull($response->getPick());
        $this->assertSame(['id' => 'BLOG-1'], $response->getDocument());
    }

    public function testPickWithoutCategory()
    {
        $response = new PdpResponse((string) json_encode(['ai' => ['catcher' => '', 'pick' => ['name' => 'tip']]]), 200);

        $this->assertNull($response->getCatcher());
        $this->assertSame(['name' => 'tip', 'category' => null], $response->getPick());
    }

    public function testVariantsAreResolved()
    {
        $variants = (new PdpResponse($this->body(), 200, 'en', 'ch'))->getVariants();

        $this->assertCount(2, $variants);
        $this->assertSame('PRODUCT-1', $variants[0]['id']);
        $this->assertFalse($variants[0]['active']);
        $this->assertSame('55"', $variants[0]['label']);
        $this->assertSame(['name' => 'TV 55', 'price' => 649], $variants[0]['document']['_PRODUCT']);
        $this->assertTrue($variants[1]['active']);
    }

    public function testRecommendationsAreGroupedAndResolved()
    {
        $recommendations = (new PdpResponse($this->body(), 200, 'en'))->getRecommendations();

        $this->assertSame(['related', 'also', 'together'], array_keys($recommendations));
        $this->assertSame(['name' => 'Soundbar'], $recommendations['together'][0]['document']['_PRODUCT']);
        $this->assertSame(412, $recommendations['together'][0]['score']);
        $this->assertSame([], $recommendations['also']);
        $this->assertCount(1, $recommendations['related']);
    }

    public function testBlocksThatWereNotRequestedAreEmpty()
    {
        $response = new PdpResponse((string) json_encode(['document' => ['id' => 'PRODUCT-2'], 'ai' => []]), 200, 'en');

        $this->assertSame([], $response->getVariants());
        $this->assertSame(['related' => [], 'also' => [], 'together' => []], $response->getRecommendations());
    }

    public function testErrorResponseRendersEmpty()
    {
        $response = new PdpResponse('<h1>Document not found</h1>', 404, 'en', 'ch');

        $this->assertFalse($response->isSuccessful());
        $this->assertSame([], $response->getDocument());
        $this->assertSame([], $response->getRawDocument());
        $this->assertNull($response->getCatcher());
        $this->assertNull($response->getPick());
        $this->assertSame([], $response->getVariants());
        $this->assertSame(['related' => [], 'also' => [], 'together' => []], $response->getRecommendations());
    }

    public function testUnexpectedBodyIsTolerated()
    {
        $response = new PdpResponse((string) json_encode([
            'document' => 'broken',
            'ai' => 'broken',
            'variants' => ['items' => ['broken', ['id' => 'PRODUCT-1']]],
            'recommendations' => ['related' => 'broken', 'also' => [null, ['document' => ['id' => 'PRODUCT-3']]]],
        ]), 200, 'en', 'ch');

        $this->assertSame([], $response->getDocument());
        $this->assertNull($response->getCatcher());
        $this->assertNull($response->getPick());
        $this->assertSame([['id' => 'PRODUCT-1']], $response->getVariants());
        $this->assertSame(
            ['related' => [], 'also' => [['document' => ['id' => 'PRODUCT-3']]], 'together' => []],
            $response->getRecommendations()
        );

        $this->assertSame([], (new PdpResponse('"scalar"', 200))->getVariants());
        $this->assertSame([], (new PdpResponse((string) json_encode(['variants' => 'broken']), 200))->getVariants());
    }

    private function body(): string
    {
        // the gateway resolved `_PRODUCT_i18n` and `_PRODUCT_availability` for the requested locale and scope
        $document = static fn (string $id, string $name, int $price) => [
            'id' => $id,
            'type' => 'PRODUCT',
            '_PRODUCT' => ['name' => 'Fernseher', 'price' => $price],
            '_PRODUCT_i18n' => ['name' => $name],
            '_PRODUCT_availability' => ['price' => $price + 50],
        ];

        return (string) json_encode([
            'document' => $document('PRODUCT-2', 'TV', 699),
            'ai' => [
                'catcher' => 'Sharp picture for long evenings',
                'pick' => ['name' => 'bestseller', 'category' => 'TV > OLED'],
            ],
            'variants' => ['items' => [
                ['id' => 'PRODUCT-1', 'active' => false, 'label' => '55"', 'document' => $document('PRODUCT-1', 'TV 55', 599)],
                ['id' => 'PRODUCT-2', 'active' => true, 'label' => '65"', 'document' => $document('PRODUCT-2', 'TV', 699)],
            ]],
            'recommendations' => [
                'together' => [[
                    'document' => ['id' => 'PRODUCT-9', '_PRODUCT' => ['name' => 'Lautsprecher'], '_PRODUCT_i18n' => ['name' => 'Soundbar']],
                    'score' => 412,
                ]],
                'also' => [],
                'related' => [['document' => ['id' => 'PRODUCT-3'], 'score' => null]],
            ],
        ]);
    }
}
