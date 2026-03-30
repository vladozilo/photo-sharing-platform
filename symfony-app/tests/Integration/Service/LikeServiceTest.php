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

    public function testExecuteCreatesLikeAndIncrementsCounter(): void
    {
        $user = new User();
        $user->setUsername('like_test_' . uniqid())->setEmail('like_' . uniqid() . '@test.com');
        $this->em->persist($user);

        $photo = new Photo();
        $photo->setImageUrl('https://example.com/1.jpg')->setUser($user);
        $this->em->persist($photo);
        $this->em->flush();

        $this->assertSame(0, $photo->getLikeCounter());

        $this->service->execute($user, $photo);

        $this->em->refresh($photo);
        $this->assertSame(1, $photo->getLikeCounter());
    }

    public function testExecuteTwiceIncrementsCounterTwice(): void
    {
        $user1 = new User();
        $user1->setUsername('like_u1_' . uniqid())->setEmail('u1_' . uniqid() . '@test.com');
        $this->em->persist($user1);

        $user2 = new User();
        $user2->setUsername('like_u2_' . uniqid())->setEmail('u2_' . uniqid() . '@test.com');
        $this->em->persist($user2);

        $photo = new Photo();
        $photo->setImageUrl('https://example.com/1.jpg')->setUser($user1);
        $this->em->persist($photo);
        $this->em->flush();

        $this->service->execute($user1, $photo);
        $this->service->execute($user2, $photo);

        $this->em->refresh($photo);
        $this->assertSame(2, $photo->getLikeCounter());
    }

    protected function tearDown(): void
    {
        $this->em->createQuery('DELETE FROM App\Entity\Like')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\Photo')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\User')->execute();

        parent::tearDown();
    }
}
