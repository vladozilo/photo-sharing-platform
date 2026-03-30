<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Photo;
use App\Entity\User;
use App\Repository\LikeRepositoryInterface;
use Doctrine\ORM\EntityManagerInterface;

readonly class LikeService
{
    public function __construct(
        private LikeRepositoryInterface $likeRepository,
        private EntityManagerInterface  $entityManager,
    ) {}

    public function execute(User $user, Photo $photo): void
    {
        $this->entityManager->wrapInTransaction(function () use ($user, $photo): void {
            $this->likeRepository->createLike($user, $photo);
            $this->likeRepository->updatePhotoCounter($photo, 1);
        });
    }
}
