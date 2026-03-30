<?php

declare(strict_types=1);

namespace App\Repository;

use App\Dto\PhotoFilterDto;
use App\Entity\Photo;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Photo> */
class PhotoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Photo::class);
    }

    /** @return list<Photo> */
    public function findAllWithUsers(?PhotoFilterDto $filter = null): array
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.user', 'u')
            ->addSelect('u')
            ->orderBy('p.id', 'ASC');

        if ($filter?->location) {
            $qb->andWhere('p.location LIKE :location')
                ->setParameter('location', '%' . $filter->location . '%');
        }

        if ($filter?->camera) {
            $qb->andWhere('p.camera LIKE :camera')
                ->setParameter('camera', '%' . $filter->camera . '%');
        }

        if ($filter?->description) {
            $qb->andWhere('p.description LIKE :description')
                ->setParameter('description', '%' . $filter->description . '%');
        }

        if ($filter?->takenFrom) {
            $qb->andWhere('p.takenAt >= :takenFrom')
                ->setParameter('takenFrom', $filter->takenFrom);
        }

        if ($filter?->takenTo) {
            $qb->andWhere('p.takenAt <= :takenTo')
                ->setParameter('takenTo', $filter->takenTo);
        }

        if ($filter?->username) {
            $qb->andWhere('u.username LIKE :username')
                ->setParameter('username', $filter->username . '%');
        }

        /** @var list<Photo> */
        return $qb->getQuery()->getResult();
    }
}
