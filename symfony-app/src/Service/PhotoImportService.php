<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Photo;
use App\Entity\User;
use App\Exception\PhoenixApiException;
use Doctrine\ORM\EntityManagerInterface;

readonly class PhotoImportService
{
    public function __construct(
        private PhoenixApiClientInterface $phoenixApiClient,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return int number of imported photos
     *
     * @throws PhoenixApiException
     */
    public function importForUser(User $user): int
    {
        $token = $user->getPhoenixApiToken();

        if (!$token) {
            throw new \InvalidArgumentException('User has no Phoenix API token configured.');
        }

        $response = $this->phoenixApiClient->fetchPhotos($token);

        $count = 0;
        foreach ($response->photos as $phoenixPhoto) {
            $photo = new Photo();
            $photo->setImageUrl($phoenixPhoto->photoUrl)
                ->setUser($user);

            $this->entityManager->persist($photo);
            $count++;
        }

        $this->entityManager->flush();

        return $count;
    }
}
