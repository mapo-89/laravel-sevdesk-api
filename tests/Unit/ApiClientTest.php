<?php

namespace Mapo89\LaravelSevdeskApi\Tests\Unit;

use Mapo89\LaravelSevdeskApi\Api\Utils\ApiClient;
use Mapo89\LaravelSevdeskApi\Api\Invoice;
use Mapo89\LaravelSevdeskApi\Tests\TestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use ReflectionProperty;

class ApiClientTest extends TestCase
{
    public function test_returns_objects_from_an_authenticated_request(): void
    {
        $api = new ApiClient();
        $handler = $this->mockTransport($api);

        $this->assertSame([['id' => '123']], $api->_get('Invoice?embed=contact'));

        $request = $handler->getLastRequest();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('/api/v1/Invoice', $request->getUri()->getPath());
        $this->assertSame('embed=contact', $request->getUri()->getQuery());
        $this->assertSame('', (string) $request->getBody());
        $this->assertSame('test-token', $request->getHeaderLine('Authorization'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
    }

    public function test_sends_invoice_filters_and_pagination_in_the_url(): void
    {
        $api = new Invoice();
        $handler = $this->mockTransport($api);

        $this->assertSame([['id' => '123']], $api->allByContact(123, offset: 50, limit: 50)->all());

        $request = $handler->getLastRequest();
        parse_str($request->getUri()->getQuery(), $query);
        $this->assertSame([
            'contact' => ['id' => '123', 'objectName' => 'Contact'],
            'offset' => '50',
            'limit' => '50',
        ], $query);
        $this->assertSame('', (string) $request->getBody());
    }

    public function test_appends_get_parameters_to_the_existing_query(): void
    {
        $api = new ApiClient();
        $handler = $this->mockTransport($api);

        $api->_get('Invoice?embed=contact&fulltextSearch=ACME%20GmbH', ['limit' => 25]);

        $request = $handler->getLastRequest();
        $this->assertSame('embed=contact&fulltextSearch=ACME%20GmbH&limit=25', $request->getUri()->getQuery());
        $this->assertSame('', (string) $request->getBody());
    }

    public function test_preserves_the_json_body_of_post_requests(): void
    {
        $api = new ApiClient();
        $handler = $this->mockTransport($api);
        $payload = ['invoice' => ['contact' => ['id' => '123', 'objectName' => 'Contact']]];

        $api->_post('Invoice/Factory/saveInvoice', $payload);

        $request = $handler->getLastRequest();
        $this->assertSame('POST', $request->getMethod());
        $this->assertSame('', $request->getUri()->getQuery());
        $this->assertSame('application/json', $request->getHeaderLine('Content-Type'));
        $this->assertSame($payload, json_decode((string) $request->getBody(), true, flags: JSON_THROW_ON_ERROR));
    }

    private function mockTransport(ApiClient $api): MockHandler
    {
        config(['sevdesk-api.api_token' => 'test-token']);
        $handler = new MockHandler([
            new Response(200, [], '{"objects":[{"id":"123"}]}'),
        ]);
        $client = new Client([
            'base_uri' => 'https://sevdesk.example',
            'handler' => HandlerStack::create($handler),
        ]);
        // Inject the mock transport without changing how callers construct ApiClient.
        (new ReflectionProperty(ApiClient::class, 'client'))->setValue($api, $client);

        return $handler;
    }
}
