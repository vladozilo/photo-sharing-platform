<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Dto\PhoenixPhotoDto;
use App\Dto\PhoenixPhotosResponseDto;
use App\Exception\PhoenixApiException;
use App\Service\PhoenixApiClient;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use Symfony\Component\Serializer\SerializerInterface;

class PhoenixApiClientTest extends TestCase
{
    private SerializerInterface $serializer;

    protected function setUp(): void
    {
        $this->serializer = $this->createMock(SerializerInterface::class);
    }

    public function testFetchPhotosReturnsDeserializedResponse(): void
    {
        $json = '{"photos":[{"id":1,"photo_url":"https://example.com/1.jpg"}]}';

        $httpClient = new MockHttpClient([
            new MockResponse($json, ['http_code' => 200]),
        ]);

        $this->serializer->method('deserialize')
            ->willReturn(new PhoenixPhotosResponseDto([
                new PhoenixPhotoDto(1, 'https://example.com/1.jpg'),
            ]));

        $client = new PhoenixApiClient($httpClient, $this->serializer);
        $result = $client->fetchPhotos('valid-token');

        $this->assertCount(1, $result);
        $this->assertInstanceOf(\App\Dto\ImportedPhotoDto::class, $result[0]);
        $this->assertSame('https://example.com/1.jpg', $result[0]->imageUrl);
    }

    public function testFetchPhotosThrowsOnInvalidToken(): void
    {
        $httpClient = new MockHttpClient([
            new MockResponse('', ['http_code' => 401]),
        ]);

        $client = new PhoenixApiClient($httpClient, $this->serializer);

        $this->expectException(PhoenixApiException::class);
        $this->expectExceptionMessage('Invalid Phoenix API token.');

        $client->fetchPhotos('bad-token');
    }

    public function testFetchPhotosThrowsOnUnexpectedStatusCode(): void
    {
        $httpClient = new MockHttpClient([
            new MockResponse('', ['http_code' => 500]),
        ]);

        $client = new PhoenixApiClient($httpClient, $this->serializer);

        $this->expectException(PhoenixApiException::class);
        $this->expectExceptionMessage('unexpected status code: 500');

        $client->fetchPhotos('some-token');
    }

    public function testFetchPhotosThrowsOnConnectionFailure(): void
    {
        $httpClient = new MockHttpClient([
            new MockResponse('', ['error' => 'Connection refused']),
        ]);

        $client = new PhoenixApiClient($httpClient, $this->serializer);

        $this->expectException(PhoenixApiException::class);
        $this->expectExceptionMessage('Failed to connect to Phoenix API.');

        $client->fetchPhotos('some-token');
    }

    public function testFetchPhotosReturnsEmptyList(): void
    {
        $json = '{"photos":[]}';

        $httpClient = new MockHttpClient([
            new MockResponse($json, ['http_code' => 200]),
        ]);

        $this->serializer->method('deserialize')
            ->willReturn(new PhoenixPhotosResponseDto([]));

        $client = new PhoenixApiClient($httpClient, $this->serializer);
        $result = $client->fetchPhotos('valid-token');

        $this->assertCount(0, $result);
    }
}
