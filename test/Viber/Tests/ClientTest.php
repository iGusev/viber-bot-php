<?php

namespace Viber\Tests;

use Viber\Api\Response as ApiResponse;
use Viber\Api\Exception\ApiException;
use Viber\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;

/**
 * @author Novikov Bogdan <hcbogdan@gmail.com>
 */
class ClientTest extends TestCase
{
    /**
     * Build api client with mocked http transport
     *
     * @param array $queue responses and exceptions for the mock handler
     * @param callable|null $onRequest called with every request sent
     *
     * @return Client
     */
    private function mockClient(array $queue, ?callable $onRequest = null)
    {
        $handler = HandlerStack::create(
            new MockHandler($queue)
        );
        if (null !== $onRequest) {
            $handler->push(Middleware::mapRequest(
                function (Request $request) use ($onRequest) {
                    $onRequest($request);

                    return $request;
                }
            ));
        }

        return new Client([
            'token' => 'test-token',
            'http' => [
                'handler' => $handler
            ]
        ]);
    }

    public function testNoToken()
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('|^No token .*|');
        new Client([]);
    }

    public function testInvalidHttpHook()
    {
        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('|^Invalid webhook .*|');
        (new Client([
            'token' => 'some-token'
        ]))
        ->setWebhook('http://some.url');
    }

    public function testServerError()
    {
        $responseData = json_encode([
            'status' => 3,
            'status_message' => '...',
        ]);
        $client = $this->mockClient([
            new Response(200, [], $responseData),
        ]);
        $this->expectException(ApiException::class);
        $this->expectExceptionMessageMatches('|Remote error: ...|');
        $client->call('get_account_info', []);
    }

    public function testCallSuccess()
    {
        $responseData = json_encode([
            'status' => 0,
            'status_message' => 'ok',
            'name' => 'account name',
        ]);
        $captured = null;
        $client = $this->mockClient(
            [new Response(200, [], $responseData)],
            function (Request $request) use (&$captured) {
                $captured = $request;
            }
        );

        $response = $client->call('get_account_info', [1 => 1]);

        $this->assertInstanceOf(ApiResponse::class, $response);
        $this->assertEquals(
            json_decode($responseData, true),
            $response->getData()
        );
        // request contract
        $this->assertNotNull($captured);
        $this->assertEquals('POST', $captured->getMethod());
        $this->assertEquals('test-token', $captured->getHeaderLine('X-Viber-Auth-Token'));
        $this->assertEquals('/pa/get_account_info', $captured->getUri()->getPath());
        $this->assertStringContainsString(
            '"1":1',
            (string) $captured->getBody()
        );
    }

    public function testHttpErrorStatus()
    {
        $client = $this->mockClient([
            new Response(500, [], '{"status":1,"status_message":"boom"}'),
        ]);
        $this->expectException(ApiException::class);
        try {
            $client->call('get_account_info', []);
            $this->fail('ApiException was not thrown');
        } catch (ApiException $e) {
            $this->assertInstanceOf(
                RequestException::class,
                $e->getPrevious()
            );
            throw $e;
        }
    }

    public function testConnectionError()
    {
        $client = $this->mockClient([
            new ConnectException(
                'cURL error 6: could not resolve host',
                new Request('POST', 'get_account_info')
            ),
        ]);
        $this->expectException(ApiException::class);
        try {
            $client->call('get_account_info', []);
            $this->fail('ApiException was not thrown');
        } catch (ApiException $e) {
            $this->assertInstanceOf(
                ConnectException::class,
                $e->getPrevious()
            );
            throw $e;
        }
    }
}
