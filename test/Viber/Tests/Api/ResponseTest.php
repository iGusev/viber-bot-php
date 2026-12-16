<?php

namespace Viber\Tests\Api;

use Viber\Tests\TestCase;
use Viber\Api\Signature;
use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\Utils;

/**
 * @author Novikov Bogdan <hcbogdan@gmail.com>
 */
class ResponseTest extends TestCase
{
    public function testEmptyBody()
    {
        $this->expectException(\Viber\Api\Exception\ApiException::class);
        $this->expectExceptionMessageMatches('|.*body.*|');
        \Viber\Api\Response::create(
            new Response(200, [], '')
        );
    }

    public function testWhenErrorStatus()
    {
        $responseData = json_encode([
            'status' => 1,
        ]);
        $this->expectException(\Viber\Api\Exception\ApiException::class);
        $this->expectExceptionMessageMatches('|Remote error.*|');
        \Viber\Api\Response::create(
            new Response(200, [], $responseData)
        );
    }

    public function testInvalidJson()
    {
        $responseData = json_encode([
            'no_status' => 'no_status'
        ]);
        $this->expectException(\Viber\Api\Exception\ApiException::class);
        $this->expectExceptionMessageMatches('|.*json.*|');
        \Viber\Api\Response::create(
            new Response(200, [], $responseData)
        );
    }

    /**
     * Any PSR-7 response implementation is accepted, not only
     * the one shipped with GuzzleHttp\Psr7
     */
    public function testCreateFromAnyPsr7Response()
    {
        $responseData = json_encode([
            'status' => 0,
            'status_message' => 'ok',
            'name' => 'account name',
        ]);
        $response = new class(Utils::streamFor($responseData)) implements \Psr\Http\Message\ResponseInterface {
            private $body;

            public function __construct($body)
            {
                $this->body = $body;
            }

            public function getProtocolVersion(): string
            {
                return '1.1';
            }

            public function withProtocolVersion(string $version): \Psr\Http\Message\MessageInterface
            {
                return $this;
            }

            public function getHeaders(): array
            {
                return [];
            }

            public function hasHeader(string $header): bool
            {
                return false;
            }

            public function getHeader(string $header): array
            {
                return [];
            }

            public function getHeaderLine(string $header): string
            {
                return '';
            }

            public function withHeader(string $header, $value): \Psr\Http\Message\MessageInterface
            {
                return $this;
            }

            public function withAddedHeader(string $header, $value): \Psr\Http\Message\MessageInterface
            {
                return $this;
            }

            public function withoutHeader(string $header): \Psr\Http\Message\MessageInterface
            {
                return $this;
            }

            public function getBody(): \Psr\Http\Message\StreamInterface
            {
                return $this->body;
            }

            public function withBody(\Psr\Http\Message\StreamInterface $body): \Psr\Http\Message\MessageInterface
            {
                return $this;
            }

            public function getStatusCode(): int
            {
                return 200;
            }

            public function withStatus(int $code, string $reasonPhrase = ''): \Psr\Http\Message\ResponseInterface
            {
                return $this;
            }

            public function getReasonPhrase(): string
            {
                return 'OK';
            }
        };

        $apiResponse = \Viber\Api\Response::create($response);

        $this->assertEquals(
            json_decode($responseData, true),
            $apiResponse->getData()
        );
    }
}
