<?php

declare(strict_types=1);

namespace App\Likes;

use App\Entity\Photo;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class LikeService
{
    public function __construct(
        private readonly LikeRepositoryInterface $likeRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function execute(User $user, Photo $photo): void
    {
        $this->entityManager->wrapInTransaction(function () use ($user, $photo): void {
            $this->likeRepository->createLike($user, $photo);
            $this->likeRepository->updatePhotoCounter($photo, 1);
        });
    }
}
