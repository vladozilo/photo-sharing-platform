<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Like;
use App\Entity\Photo;
use App\Entity\User;

interface LikeRepositoryInterface
{
    public function unlikePhoto(User $user, Photo $photo): void;

    public function hasUserLikedPhoto(User $user, Photo $photo): bool;

    public function createLike(User $user, Photo $photo): Like;

    public function updatePhotoCounter(Photo $photo, int $increment): void;

    /**
     * @param list<int> $photoIds
     * @return list<int> photo IDs liked by the user
     */
    public function findLikedPhotoIds(User $user, array $photoIds): array;
}
