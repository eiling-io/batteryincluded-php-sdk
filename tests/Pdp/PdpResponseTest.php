<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Pdp;

use BatteryIncludedSdk\Pdp\PdpResponse;
use BatteryIncludedSdk\Service\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PdpResponse::class)]
#[UsesClass(Response::class)]
class PdpResponseTest extends TestCase
{
    public function testDocumentAndAiTexts()
    {
        $response = new PdpResponse($this->body(), 200);

        $this->assertSame(['id' => 'PRODUCT-2', '_PRODUCT' => ['name' => 'TV', 'price' => 699]], $response->getDocument());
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

    public function testVariants()
    {
        $variants = (new PdpResponse($this->body(), 200))->getVariants();

        $this->assertCount(2, $variants);
        $this->assertSame('PRODUCT-1', $variants[0]['id']);
        $this->assertFalse($variants[0]['active']);
        $this->assertSame('55"', $variants[0]['label']);
        $this->assertSame(['id' => 'PRODUCT-1'], $variants[0]['document']);
        $this->assertTrue($variants[1]['active']);
    }

    public function testRecommendationsAreGrouped()
    {
        $recommendations = (new PdpResponse($this->body(), 200))->getRecommendations();

        $this->assertSame(['related', 'also', 'together'], array_keys($recommendations));
        $this->assertSame(['id' => 'PRODUCT-9'], $recommendations['together'][0]['document']);
        $this->assertSame(412, $recommendations['together'][0]['score']);
        $this->assertSame([], $recommendations['also']);
        $this->assertCount(1, $recommendations['related']);
    }

    public function testBlocksThatWereNotRequestedAreEmpty()
    {
        $response = new PdpResponse((string) json_encode(['document' => ['id' => 'PRODUCT-2'], 'ai' => []]), 200);

        $this->assertSame([], $response->getVariants());
        $this->assertSame(['related' => [], 'also' => [], 'together' => []], $response->getRecommendations());
    }

    public function testErrorResponsesRenderEmpty()
    {
        foreach ([404 => '<h1>Document not found</h1>', 400 => '<h1>Missing parameter</h1>', 500 => '{"document":{"id":"PRODUCT-2"}}'] as $statusCode => $body) {
            $response = new PdpResponse($body, $statusCode);

            $this->assertSame($statusCode, $response->getStatusCode());
            $this->assertSame([], $response->getBody());
            $this->assertSame([], $response->getDocument());
            $this->assertNull($response->getCatcher());
            $this->assertNull($response->getPick());
            $this->assertSame([], $response->getVariants());
            $this->assertSame(['related' => [], 'also' => [], 'together' => []], $response->getRecommendations());
        }
    }

    public function testUnexpectedBodyIsTolerated()
    {
        $response = new PdpResponse((string) json_encode([
            'document' => 'broken',
            'ai' => 'broken',
            'variants' => ['items' => ['broken', ['id' => 'PRODUCT-1']]],
            'recommendations' => ['related' => 'broken', 'also' => [null, ['document' => ['id' => 'PRODUCT-3']]]],
        ]), 200);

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
        return (string) json_encode([
            'document' => ['id' => 'PRODUCT-2', '_PRODUCT' => ['name' => 'TV', 'price' => 699]],
            'ai' => [
                'catcher' => 'Sharp picture for long evenings',
                'pick' => ['name' => 'bestseller', 'category' => 'TV > OLED'],
            ],
            'variants' => ['items' => [
                ['id' => 'PRODUCT-1', 'active' => false, 'label' => '55"', 'document' => ['id' => 'PRODUCT-1']],
                ['id' => 'PRODUCT-2', 'active' => true, 'label' => '65"', 'document' => ['id' => 'PRODUCT-2']],
            ]],
            'recommendations' => [
                'together' => [['document' => ['id' => 'PRODUCT-9'], 'score' => 412]],
                'also' => [],
                'related' => [['document' => ['id' => 'PRODUCT-3'], 'score' => null]],
            ],
        ]);
    }
}
