<?php

declare(strict_types=1);

namespace BatteryIncludedSdkTests\Portal;

use BatteryIncludedSdk\Client\ApiClient;
use BatteryIncludedSdk\Exception\InvalidDocumentException;
use BatteryIncludedSdk\Portal\Dto\AbstractPortalDto;
use BatteryIncludedSdk\Portal\Dto\UserDto;
use BatteryIncludedSdk\Portal\PortalClient;
use BatteryIncludedSdk\Portal\PortalResponse;
use BatteryIncludedSdk\Service\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(PortalClient::class)]
#[UsesClass(ApiClient::class)]
#[UsesClass(PortalResponse::class)]
#[UsesClass(AbstractPortalDto::class)]
#[UsesClass(UserDto::class)]
#[UsesClass(Response::class)]
class PortalClientTest extends TestCase
{
    public function testLoginKeepsTheTokenForFollowingRequests()
    {
        $httpClient = new RecordingHttpClient('{"token":"jwt-token","refresh_token":"uuid"}');
        $portalClient = new PortalClient($httpClient, 'customer.test');

        $response = $portalClient->setToken('stale')->login('user@example.com', 'secret');

        $login = $httpClient->last();
        $this->assertTrue($response->isSuccessful());
        $this->assertSame('POST', $login['method']);
        $this->assertSame('https://api.batteryincluded.io/portal/v1/auth/login', $login['url']);
        $this->assertSame('{"email":"user@example.com","password":"secret"}', $login['data']);
        $this->assertContains('Content-Type: application/json', $login['header']);
        // the stale token is not sent along with the credentials
        $this->assertNotContains('Authorization: Bearer stale', $login['header']);
        $this->assertSame('jwt-token', $portalClient->getToken());

        $portalClient->getUser();

        $this->assertSame('https://api.batteryincluded.io/portal/v1/auth/user', $httpClient->last()['url']);
        $this->assertContains('Authorization: Bearer jwt-token', $httpClient->last()['header']);
    }

    public function testFailedLoginLeavesNoToken()
    {
        $httpClient = new RecordingHttpClient('{"message":"Invalid credentials."}', 401);
        $portalClient = new PortalClient($httpClient, 'customer.test');

        $response = $portalClient->setToken('old')->login('user@example.com', 'wrong');

        $this->assertFalse($response->isSuccessful());
        $this->assertSame('Invalid credentials.', $response->getErrorMessage());
        $this->assertNull($portalClient->getToken());

        $portalClient->getUser();
        foreach ($httpClient->last()['header'] as $header) {
            $this->assertStringStartsNotWith('Authorization:', $header);
        }
    }

    public function testFailedLoginDoesNotRevealThePassword()
    {
        // until 2026-12 the api answered an invalid body with the body it received, nested as json in a json string;
        // the masking stays as a safeguard
        $password = 'p"a\\ss/wörd';
        $found = json_encode(['type' => 'validation', 'on' => 'body', 'found' => ['email' => 'user', 'password' => $password]]);
        foreach ([[], [JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES]] as $flags) {
            $raw = (string) json_encode(['message' => $found], ...$flags);
            $response = (new PortalClient(new RecordingHttpClient($raw, 422), 'customer.test'))->login('user', $password);

            $this->assertSame(422, $response->getStatusCode());
            $this->assertStringNotContainsString('ss/w', (string) $response->getErrorMessage());
            $this->assertStringNotContainsString('ss\\/w', $response->getRawResponse());
            $this->assertStringContainsString('"password":"***"', (string) $response->getErrorMessage());
            $this->assertStringContainsString('"email":"user"', (string) $response->getErrorMessage());
        }

        $response = (new PortalClient(new RecordingHttpClient('{"message":"Invalid credentials."}', 401), 'customer.test'))->login('user', 'secret');
        $this->assertSame('Invalid credentials.', $response->getErrorMessage());

        // a validation error of today names the property only
        $raw = '{"message":"Property \'email\' should be email","on":"body","errors":[{"path":"/email","message":"Property \'email\' should be email"}]}';
        $response = (new PortalClient(new RecordingHttpClient($raw, 422), 'customer.test'))->login('user', 'secret');
        $this->assertSame("Property 'email' should be email", $response->getErrorMessage());
        $this->assertSame($raw, $response->getRawResponse());
    }

    public function testLoginWithoutTokenInBodyLeavesNoToken()
    {
        foreach (['{}', '{"token":""}', '{"token":["a"]}', 'no json'] as $body) {
            $portalClient = new PortalClient(new RecordingHttpClient($body), 'customer.test');
            $portalClient->login('user@example.com', 'secret');

            $this->assertNull($portalClient->getToken());
        }
    }

    public function testTokenOfAnEarlierLoginCanBeReused()
    {
        $httpClient = new RecordingHttpClient();
        $portalClient = new PortalClient($httpClient, 'customer.test');

        $this->assertSame($portalClient, $portalClient->setToken("cached\r\nX-Injected: 1"));
        $portalClient->get('customers/');

        $this->assertContains('Authorization: Bearer cachedX-Injected:1', $httpClient->last()['header']);
    }

    public function testRequestsWithoutBodySendNoContentType()
    {
        $httpClient = new RecordingHttpClient();
        $portalClient = new PortalClient($httpClient, 'customer.test');

        foreach (['get', 'post', 'put', 'patch', 'delete'] as $method) {
            $portalClient->{$method}('some/path');

            $request = $httpClient->last();
            $this->assertSame(mb_strtoupper($method), $request['method']);
            $this->assertSame('', $request['data']);
            $this->assertNotContains('Content-Type: application/json', $request['header']);
            $this->assertContains('Accept: application/json', $request['header']);
            $this->assertContains('User-Agent: ' . ApiClient::getSdkIdentifier(), $request['header']);
            $this->assertContains('X-BI-SDK: ' . ApiClient::getSdkIdentifier(), $request['header']);
        }
    }

    public function testBodiesAreEncodedAsJson()
    {
        $httpClient = new RecordingHttpClient();
        $portalClient = new PortalClient($httpClient, 'customer.test');

        $portalClient->put('a', ['name' => 'Größe', 'url' => 'https://example.com/a']);
        $this->assertSame('{"name":"Größe","url":"https://example.com/a"}', $httpClient->last()['data']);

        $portalClient->patch('a', []);
        $this->assertSame('[]', $httpClient->last()['data']);

        $portalClient->post('a', new \stdClass());
        $this->assertSame('{}', $httpClient->last()['data']);
        $this->assertContains('Content-Type: application/json', $httpClient->last()['header']);
    }

    public function testUnencodableBodyThrows()
    {
        $this->expectException(InvalidDocumentException::class);
        $this->expectExceptionMessage('Body of PUT config/ranking cannot be encoded');

        (new PortalClient(new RecordingHttpClient(), 'customer.test'))->put('config/ranking', ['rank' => NAN]);
    }

    public function testQueryAndCollectionPath()
    {
        $httpClient = new RecordingHttpClient();
        $portalClient = new PortalClient($httpClient, 'customer.my shop', 'https://portal.test/v1/');

        $this->assertSame('customer.my shop', $portalClient->getCollection());
        $this->assertSame('collections/customer.my%20shop/synonyms', $portalClient->collectionPath('synonyms'));
        $this->assertSame('collections/customer.my%20shop/synonyms/a%2Fb%20c', $portalClient->collectionPath('synonyms', 'a/b c'));
        $this->assertSame('collections/customer.my%20shop/config/facets/computed/7', $portalClient->collectionPath('config/facets/computed', 7));

        $portalClient->get('insights/searches', ['from' => '2026-01-01', 'q' => 'a b&c']);
        $this->assertSame('https://portal.test/v1/insights/searches?from=2026-01-01&q=a%20b%26c', $httpClient->last()['url']);

        $portalClient->post('x', ['a' => 1], ['dryRun' => '1']);
        $this->assertSame('https://portal.test/v1/x?dryRun=1', $httpClient->last()['url']);
    }
}
