<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\Photo;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class HomeControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->loadTestData();
    }

    public function testHomepageReturnsOk(): void
    {
        $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
    }

    public function testHomepageShowsEmptyState(): void
    {
        $this->em->createQuery('DELETE FROM App\Entity\Photo')->execute();

        $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(0, '.photo-card');
        $this->assertSelectorTextContains('.empty-state', 'No photos yet');
    }

    public function testHomepageShowsAllPhotos(): void
    {
        $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(2, '.photo-card');
    }

    public function testFilterByLocation(): void
    {
        $this->client->request('GET', '/', ['location' => 'Alaska']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, '.photo-card');
        $this->assertSelectorTextContains('.photo-card', 'Alaska');
    }

    public function testFilterByUsernameNoResults(): void
    {
        $this->client->request('GET', '/', ['username' => 'nonexistent']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(0, '.photo-card');
    }

    public function testFilterFormRetainsValues(): void
    {
        $crawler = $this->client->request('GET', '/', ['camera' => 'Canon']);

        $this->assertResponseIsSuccessful();
        $input = $crawler->filter('input[name="camera"]');
        $this->assertSame('Canon', $input->attr('value'));
    }

    public function testFilterByDateRange(): void
    {
        $this->client->request('GET', '/', ['taken_from' => '2024-06-01']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorCount(1, '.photo-card');
    }

    private function loadTestData(): void
    {
        $user = new User();
        $user->setUsername('test_user_home')
            ->setEmail('home@test.com');

        $this->em->persist($user);

        $photo1 = new Photo();
        $photo1->setImageUrl('https://example.com/1.jpg')
            ->setLocation('Alaska')
            ->setCamera('Nikon D6')
            ->setTakenAt(new \DateTimeImmutable('2024-09-05'))
            ->setUser($user);

        $photo2 = new Photo();
        $photo2->setImageUrl('https://example.com/2.jpg')
            ->setLocation('Iceland')
            ->setCamera('Canon EOS R5')
            ->setTakenAt(new \DateTimeImmutable('2024-01-15'))
            ->setUser($user);

        $this->em->persist($photo1);
        $this->em->persist($photo2);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $this->em->createQuery('DELETE FROM App\Entity\Photo')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\User')->execute();

        parent::tearDown();
    }
}
