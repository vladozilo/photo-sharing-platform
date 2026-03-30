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
    public function testFetchPhotosReturnsDeserializedResponse(): void
    {
        $json = '{"photos":[{"id":1,"photo_url":"https://example.com/1.jpg"}]}';

        $httpClient = new MockHttpClient([
            new MockResponse($json, ['http_code' => 200]),
        ]);

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->method('deserialize')
            ->willReturn(new PhoenixPhotosResponseDto([
                new PhoenixPhotoDto(1, 'https://example.com/1.jpg'),
            ]));

        $client = new PhoenixApiClient($httpClient, $serializer);
        $result = $client->fetchPhotos('valid-token');

        $this->assertCount(1, $result->photos);
        $this->assertSame(1, $result->photos[0]->id);
        $this->assertSame('https://example.com/1.jpg', $result->photos[0]->photoUrl);
    }

    public function testFetchPhotosThrowsOnInvalidToken(): void
    {
        $httpClient = new MockHttpClient([
            new MockResponse('', ['http_code' => 401]),
        ]);

        $serializer = $this->createMock(SerializerInterface::class);

        $client = new PhoenixApiClient($httpClient, $serializer);

        $this->expectException(PhoenixApiException::class);
        $this->expectExceptionMessage('Invalid Phoenix API token.');

        $client->fetchPhotos('bad-token');
    }

    public function testFetchPhotosThrowsOnUnexpectedStatusCode(): void
    {
        $httpClient = new MockHttpClient([
            new MockResponse('', ['http_code' => 500]),
        ]);

        $serializer = $this->createMock(SerializerInterface::class);

        $client = new PhoenixApiClient($httpClient, $serializer);

        $this->expectException(PhoenixApiException::class);
        $this->expectExceptionMessage('unexpected status code: 500');

        $client->fetchPhotos('some-token');
    }

    public function testFetchPhotosThrowsOnConnectionFailure(): void
    {
        $httpClient = new MockHttpClient([
            new MockResponse('', ['error' => 'Connection refused']),
        ]);

        $serializer = $this->createMock(SerializerInterface::class);

        $client = new PhoenixApiClient($httpClient, $serializer);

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

        $serializer = $this->createMock(SerializerInterface::class);
        $serializer->method('deserialize')
            ->willReturn(new PhoenixPhotosResponseDto([]));

        $client = new PhoenixApiClient($httpClient, $serializer);
        $result = $client->fetchPhotos('valid-token');

        $this->assertCount(0, $result->photos);
    }
}
