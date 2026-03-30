<?php

declare(strict_types=1);

namespace App\Tests\Integration\Repository;

use App\Dto\PhotoFilterDto;
use App\Entity\Photo;
use App\Entity\User;
use App\Repository\PhotoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class PhotoRepositoryTest extends KernelTestCase
{
    private PhotoRepository $repository;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->repository = self::getContainer()->get(PhotoRepository::class);

        $this->loadTestData();
    }

    public function testFindAllWithUsersReturnsAllPhotos(): void
    {
        $photos = $this->repository->findAllWithUsers();

        $this->assertCount(3, $photos);
    }

    public function testFilterByLocation(): void
    {
        $filter = new PhotoFilterDto(location: 'Alaska');
        $photos = $this->repository->findAllWithUsers($filter);

        $this->assertCount(1, $photos);
        $this->assertSame('Alaska', $photos[0]->getLocation());
    }

    public function testFilterByCamera(): void
    {
        $filter = new PhotoFilterDto(camera: 'Canon');
        $photos = $this->repository->findAllWithUsers($filter);

        $this->assertCount(2, $photos);
    }

    public function testFilterByDescription(): void
    {
        $filter = new PhotoFilterDto(description: 'bear');
        $photos = $this->repository->findAllWithUsers($filter);

        $this->assertCount(1, $photos);
    }

    public function testFilterByUsername(): void
    {
        $filter = new PhotoFilterDto(username: 'nature');
        $photos = $this->repository->findAllWithUsers($filter);

        $this->assertCount(2, $photos);
    }

    public function testFilterByDateRange(): void
    {
        $filter = new PhotoFilterDto(
            takenFrom: new \DateTimeImmutable('2024-06-01'),
            takenTo: new \DateTimeImmutable('2024-12-31'),
        );
        $photos = $this->repository->findAllWithUsers($filter);

        $this->assertCount(1, $photos);
    }

    public function testCombinedFilters(): void
    {
        $filter = new PhotoFilterDto(location: 'Alaska', camera: 'Nikon');
        $photos = $this->repository->findAllWithUsers($filter);

        $this->assertCount(1, $photos);
    }

    public function testNoResults(): void
    {
        $filter = new PhotoFilterDto(location: 'Nonexistent');
        $photos = $this->repository->findAllWithUsers($filter);

        $this->assertCount(0, $photos);
    }

    public function testNullFilterReturnsAll(): void
    {
        $photos = $this->repository->findAllWithUsers(null);

        $this->assertCount(3, $photos);
    }

    private function loadTestData(): void
    {
        $user1 = new User();
        $user1->setUsername('nature_lover_test')
            ->setEmail('nature@test.com');

        $user2 = new User();
        $user2->setUsername('wildlife_test')
            ->setEmail('wildlife@test.com');

        $this->em->persist($user1);
        $this->em->persist($user2);

        $photo1 = new Photo();
        $photo1->setImageUrl('https://example.com/1.jpg')
            ->setLocation('Alaska')
            ->setDescription('Brown bear fishing')
            ->setCamera('Nikon D6')
            ->setTakenAt(new \DateTimeImmutable('2024-09-05'))
            ->setUser($user1);

        $photo2 = new Photo();
        $photo2->setImageUrl('https://example.com/2.jpg')
            ->setLocation('Swiss Alps')
            ->setDescription('Mountain sunrise')
            ->setCamera('Canon EOS R5')
            ->setTakenAt(new \DateTimeImmutable('2024-01-15'))
            ->setUser($user1);

        $photo3 = new Photo();
        $photo3->setImageUrl('https://example.com/3.jpg')
            ->setLocation('Iceland')
            ->setDescription('Waterfall')
            ->setCamera('Canon EOS R6')
            ->setTakenAt(new \DateTimeImmutable('2024-03-20'))
            ->setUser($user2);

        $this->em->persist($photo1);
        $this->em->persist($photo2);
        $this->em->persist($photo3);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $this->em->createQuery('DELETE FROM App\Entity\Photo')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\User')->execute();
    }
}
