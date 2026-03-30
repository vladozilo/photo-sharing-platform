<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Like;
use App\Entity\Photo;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Like> */
final class LikeRepository extends ServiceEntityRepository
{
    private EntityManagerInterface $em;

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Like::class);
        $this->em = $this->getEntityManager();
    }

    public function unlikePhoto(User $user, Photo $photo): void
    {
        /** @var Like|null $like */
        $like = $this->createQueryBuilder('l')
            ->where('l.user = :user')
            ->andWhere('l.photo = :photo')
            ->setParameter('user', $user)
            ->setParameter('photo', $photo)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        if (!$like) {
            return;
        }

        $this->em->wrapInTransaction(function () use ($like, $photo): void {
            $this->em->remove($like);
            $photo->setLikeCounter($photo->getLikeCounter() - 1);
        });
    }

    public function hasUserLikedPhoto(User $user, Photo $photo): bool
    {
        $count = $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->where('l.user = :user')
            ->andWhere('l.photo = :photo')
            ->setParameter('user', $user)
            ->setParameter('photo', $photo)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    public function createLike(User $user, Photo $photo): Like
    {
        $like = new Like();
        $like->setUser($user);
        $like->setPhoto($photo);

        $this->em->persist($like);
        $this->em->flush();

        return $like;
    }

    /**
     * @param list<int> $photoIds
     * @return list<int>
     */
    public function findLikedPhotoIds(User $user, array $photoIds): array
    {
        if (empty($photoIds)) {
            return [];
        }

        /** @var list<array{photoId: int}> $results */
        $results = $this->createQueryBuilder('l')
            ->select('IDENTITY(l.photo) AS photoId')
            ->where('l.user = :user')
            ->andWhere('l.photo IN (:photoIds)')
            ->setParameter('user', $user)
            ->setParameter('photoIds', $photoIds)
            ->getQuery()
            ->getScalarResult();

        return array_column($results, 'photoId');
    }

    public function updatePhotoCounter(Photo $photo, int $increment): void
    {
        $photo->setLikeCounter($photo->getLikeCounter() + $increment);
        $this->em->persist($photo);
        $this->em->flush();
    }
}
