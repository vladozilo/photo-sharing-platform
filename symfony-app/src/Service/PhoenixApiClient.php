<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\ImportedPhotoDto;
use App\Dto\PhoenixPhotosResponseDto;
use App\Exception\PhoenixApiException;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

readonly class PhoenixApiClient implements PhotoProviderInterface
{
    public function __construct(
        private HttpClientInterface $phoenixApiClient,
        private SerializerInterface $serializer,
    ) {}

    public function fetchPhotos(string $accessToken): array
    {
        try {
            $response = $this->phoenixApiClient->request('GET', '/api/photos', [
                'headers' => [
                    'access-token' => $accessToken,
                ],
            ]);

            $statusCode = $response->getStatusCode();

            if ($statusCode === 401) {
                throw PhoenixApiException::invalidToken();
            }

            if ($statusCode !== 200) {
                throw PhoenixApiException::unexpectedResponse($statusCode);
            }

            $dto = $this->serializer->deserialize(
                $response->getContent(),
                PhoenixPhotosResponseDto::class,
                'json',
            );

            return array_map(
                fn ($photo) => new ImportedPhotoDto($photo->photoUrl),
                $dto->photos,
            );
        } catch (PhoenixApiException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw PhoenixApiException::connectionFailed($e);
        }
    }
}
