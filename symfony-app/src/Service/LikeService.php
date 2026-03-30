<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\Photo;
use App\Entity\User;
use App\Repository\LikeRepository;
use Doctrine\ORM\EntityManagerInterface;

readonly class LikeService
{
    public function __construct(
        private LikeRepository $likeRepository,
        private EntityManagerInterface  $entityManager,
    ) {}

    /**
     * Toggle like state for a photo. Returns true if liked, false if unliked.
     */
    public function toggle(User $user, Photo $photo): bool
    {
        if ($this->likeRepository->hasUserLikedPhoto($user, $photo)) {
            $this->likeRepository->unlikePhoto($user, $photo);
            return false;
        }

        $this->entityManager->wrapInTransaction(function () use ($user, $photo): void {
            $this->likeRepository->createLike($user, $photo);
            $this->likeRepository->updatePhotoCounter($photo, 1);
        });

        return true;
    }
}
