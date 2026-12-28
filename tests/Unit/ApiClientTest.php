<?php

namespace Mapo89\LaravelSevdeskApi\Tests\Unit;

use Mapo89\LaravelSevdeskApi\Api\Utils\ApiClient;
use Mapo89\LaravelSevdeskApi\Tests\TestCase;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;

class ApiClientTest extends TestCase
{
    public function test_returns_objects_from_an_authenticated_request(): void
    {
        config(['sevdesk-api.api_token' => 'test-token']);
        $handler = new MockHandler([
            new Response(200, [], '{"objects":[{"id":"123"}]}'),
        ]);
        $client = new Client([
            'base_uri' => 'https://sevdesk.example',
            'handler' => HandlerStack::create($handler),
        ]);
        $api = new ApiClient();

        // Inject the mock transport without changing how callers construct ApiClient.
        (function (Client $client): void {
            $this->client = $client;
        })->call($api, $client);

        $this->assertSame([['id' => '123']], $api->_get('Invoice'));

        $request = $handler->getLastRequest();
        $this->assertSame('GET', $request->getMethod());
        $this->assertSame('/api/v1/Invoice', $request->getUri()->getPath());
        $this->assertSame('test-token', $request->getHeaderLine('Authorization'));
        $this->assertSame('application/json', $request->getHeaderLine('Accept'));
    }
}
