<?php

namespace Mapo89\LaravelSevdeskApi\Tests\Unit;

use Mapo89\LaravelSevdeskApi\Api\Utils\ApiClient;
use Mapo89\LaravelSevdeskApi\Api\Invoice;
use Mapo89\LaravelSevdeskApi\Api\Order;
use Mapo89\LaravelSevdeskApi\Models\SevInvoice;
use Mapo89\LaravelSevdeskApi\Models\SevOrder;
use Mapo89\LaravelSevdeskApi\Tests\TestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use PHPUnit\Framework\Attributes\DataProvider;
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

    #[DataProvider('documentEndpoints')]
    public function test_retrieves_a_document_and_its_positions(string $apiClass, string $modelClass, string $resource): void
    {
        $api = new $apiClass();
        $attributes = ['id' => '123', 'objectName' => $resource];
        $handler = $this->mockTransport($api, [$attributes]);

        $document = $api->get('123');

        $this->assertInstanceOf($modelClass, $document);
        $this->assertSame($attributes, $document->getAttributes());
        $request = $handler->getLastRequest();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame("/api/v1/$resource/123", $request->getUri()->getPath());

        $positions = [['id' => '5', 'name' => 'Consulting', 'quantity' => '2']];
        $handler = $this->mockTransport($api, $positions);

        $this->assertSame($positions, $api->getPositions(123, offset: 25, limit: 25, embed: 'part,unity')->all());
        $request = $handler->getLastRequest();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame("/api/v1/$resource/123/getPositions", $request->getUri()->getPath());
        $this->assertSame('offset=25&limit=25&embed=part%2Cunity', $request->getUri()->getQuery());
        $this->assertSame('', (string) $request->getBody());
    }

    #[DataProvider('documentEndpoints')]
    public function test_handles_empty_document_responses(string $apiClass, string $modelClass, string $resource): void
    {
        $api = new $apiClass();
        $handler = $this->mockTransport($api, []);

        $this->assertTrue($api->getPositions(123)->isEmpty());
        $request = $handler->getLastRequest();
        $this->assertSame("/api/v1/$resource/123/getPositions", $request->getUri()->getPath());
        $this->assertSame('offset=0&limit=100', $request->getUri()->getQuery());

        $this->mockTransport($api, []);
        $this->expectException(ModelNotFoundException::class);
        $this->expectExceptionMessage($modelClass);

        $api->get(123);
    }

    public static function documentEndpoints(): array
    {
        return [
            'invoice' => [Invoice::class, SevInvoice::class, 'Invoice'],
            'order' => [Order::class, SevOrder::class, 'Order'],
        ];
    }

    private function mockTransport(ApiClient $api, array $objects = [['id' => '123']]): MockHandler
    {
        config(['sevdesk-api.api_token' => 'test-token']);
        $handler = new MockHandler([
            new Response(200, [], json_encode(['objects' => $objects], JSON_THROW_ON_ERROR)),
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
