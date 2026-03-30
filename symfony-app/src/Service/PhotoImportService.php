<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Photo;
use App\Entity\User;
use App\Exception\PhotoProviderException;
use Doctrine\ORM\EntityManagerInterface;

readonly class PhotoImportService
{
    public function __construct(
        private PhotoProviderInterface $photoProvider,
        private EntityManagerInterface $entityManager,
    ) {}

    /**
     * @return int number of imported photos
     *
     * @throws PhotoProviderException
     */
    public function importForUser(User $user): int
    {
        $token = $user->getPhoenixApiToken();

        if (!$token) {
            throw new \InvalidArgumentException('User has no Phoenix API token configured.');
        }

        $importedPhotos = $this->photoProvider->fetchPhotos($token);

        foreach ($importedPhotos as $importedPhoto) {
            $photo = new Photo();
            $photo->setImageUrl($importedPhoto->imageUrl)
                ->setUser($user);

            $this->entityManager->persist($photo);
        }

        $this->entityManager->flush();

        return count($importedPhotos);
    }
}
