<?php

declare(strict_types=1);

namespace App\Tests\Integration\Service;

use App\Entity\Photo;
use App\Entity\User;
use App\Service\LikeService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class LikeServiceTest extends KernelTestCase
{
    private LikeService $service;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->service = self::getContainer()->get(LikeService::class);
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testToggleLikesPhoto(): void
    {
        [$user, $photo] = $this->createUserWithPhoto();

        $result = $this->service->toggle($user, $photo);

        $this->assertTrue($result);
        $this->em->refresh($photo);
        $this->assertSame(1, $photo->getLikeCounter());
    }

    public function testToggleUnlikesAlreadyLikedPhoto(): void
    {
        [$user, $photo] = $this->createUserWithPhoto();

        $this->service->toggle($user, $photo);
        $result = $this->service->toggle($user, $photo);

        $this->assertFalse($result);
        $this->em->refresh($photo);
        $this->assertSame(0, $photo->getLikeCounter());
    }

    public function testToggleByDifferentUsersIncrementsCounter(): void
    {
        [$user1, $photo] = $this->createUserWithPhoto();

        $user2 = new User();
        $user2->setUsername('like_u2_' . uniqid())->setEmail('u2_' . uniqid() . '@test.com');
        $this->em->persist($user2);
        $this->em->flush();

        $this->service->toggle($user1, $photo);
        $this->service->toggle($user2, $photo);

        $this->em->refresh($photo);
        $this->assertSame(2, $photo->getLikeCounter());
    }

    /**
     * @return array{User, Photo}
     */
    private function createUserWithPhoto(): array
    {
        $user = new User();
        $user->setUsername('like_test_' . uniqid())->setEmail('like_' . uniqid() . '@test.com');
        $this->em->persist($user);

        $photo = new Photo();
        $photo->setImageUrl('https://example.com/1.jpg')->setUser($user);
        $this->em->persist($photo);
        $this->em->flush();

        return [$user, $photo];
    }

    protected function tearDown(): void
    {
        $this->em->createQuery('DELETE FROM App\Entity\Like')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\Photo')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\User')->execute();

        parent::tearDown();
    }
}
