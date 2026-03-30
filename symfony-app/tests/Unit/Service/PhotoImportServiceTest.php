<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Dto\PhoenixPhotoDto;
use App\Dto\PhoenixPhotosResponseDto;
use App\Entity\Photo;
use App\Entity\User;
use App\Exception\PhoenixApiException;
use App\Service\PhoenixApiClientInterface;
use App\Service\PhotoImportService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

class PhotoImportServiceTest extends TestCase
{
    public function testImportCreatesPhotosForUser(): void
    {
        $user = $this->createUser('test_user', 'valid-token');

        $response = new PhoenixPhotosResponseDto([
            new PhoenixPhotoDto(1, 'https://example.com/1.jpg'),
            new PhoenixPhotoDto(2, 'https://example.com/2.jpg'),
        ]);

        $apiClient = $this->createMock(PhoenixApiClientInterface::class);
        $apiClient->expects($this->once())
            ->method('fetchPhotos')
            ->with('valid-token')
            ->willReturn($response);

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->exactly(2))
            ->method('persist')
            ->with($this->isInstanceOf(Photo::class));
        $em->expects($this->once())
            ->method('flush');

        $service = new PhotoImportService($apiClient, $em);
        $count = $service->importForUser($user);

        $this->assertSame(2, $count);
    }

    public function testImportReturnsZeroWhenNoPhotos(): void
    {
        $user = $this->createUser('test_user', 'valid-token');

        $apiClient = $this->createMock(PhoenixApiClientInterface::class);
        $apiClient->method('fetchPhotos')
            ->willReturn(new PhoenixPhotosResponseDto([]));

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('persist');

        $service = new PhotoImportService($apiClient, $em);
        $count = $service->importForUser($user);

        $this->assertSame(0, $count);
    }

    public function testImportSetsCorrectPhotoData(): void
    {
        $user = $this->createUser('test_user', 'valid-token');

        $response = new PhoenixPhotosResponseDto([
            new PhoenixPhotoDto(1, 'https://example.com/photo.jpg'),
        ]);

        $apiClient = $this->createMock(PhoenixApiClientInterface::class);
        $apiClient->method('fetchPhotos')->willReturn($response);

        $persistedPhotos = [];
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('persist')
            ->willReturnCallback(function (object $entity) use (&$persistedPhotos): void {
                if ($entity instanceof Photo) {
                    $persistedPhotos[] = $entity;
                }
            });

        $service = new PhotoImportService($apiClient, $em);
        $service->importForUser($user);

        $this->assertCount(1, $persistedPhotos);
        $this->assertSame('https://example.com/photo.jpg', $persistedPhotos[0]->getImageUrl());
        $this->assertSame($user, $persistedPhotos[0]->getUser());
    }

    public function testImportThrowsWhenNoToken(): void
    {
        $user = $this->createUser('test_user', null);

        $apiClient = $this->createMock(PhoenixApiClientInterface::class);
        $apiClient->expects($this->never())->method('fetchPhotos');

        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('flush');

        $service = new PhotoImportService($apiClient, $em);

        $this->expectException(\InvalidArgumentException::class);
        $service->importForUser($user);
    }

    public function testImportPropagatesApiException(): void
    {
        $user = $this->createUser('test_user', 'bad-token');

        $apiClient = $this->createMock(PhoenixApiClientInterface::class);
        $apiClient->method('fetchPhotos')
            ->willThrowException(PhoenixApiException::invalidToken());

        $em = $this->createMock(EntityManagerInterface::class);

        $service = new PhotoImportService($apiClient, $em);

        $this->expectException(PhoenixApiException::class);
        $service->importForUser($user);
    }

    private function createUser(string $username, ?string $token): User
    {
        $user = new User();
        $user->setUsername($username)
            ->setEmail($username . '@test.com')
            ->setPhoenixApiToken($token);

        return $user;
    }
}
