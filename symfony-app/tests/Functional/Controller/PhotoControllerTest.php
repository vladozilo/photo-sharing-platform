<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\AuthToken;
use App\Entity\Photo;
use App\Entity\User;
use App\Repository\PhotoRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PhotoControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testLikeRequiresAuthentication(): void
    {
        $photo = $this->createPhoto($this->createUser('owner'));

        $this->client->request('POST', '/photo/' . $photo->getId() . '/like');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testLikeWithValidCsrf(): void
    {
        $user = $this->createAndLoginUser();
        $photo = $this->createPhoto($user);

        $csrfToken = $this->getCsrfTokenForPhoto($photo);

        $this->client->request('POST', '/photo/' . $photo->getId() . '/like', [
            '_token' => $csrfToken,
        ]);

        $this->assertResponseRedirects('/');
    }

    public function testLikeWithInvalidCsrf(): void
    {
        $this->createAndLoginUser();
        $photo = $this->createPhoto($this->createUser('owner'));

        $this->client->request('POST', '/photo/' . $photo->getId() . '/like', [
            '_token' => 'invalid-csrf-token',
        ]);

        $this->assertResponseRedirects('/');
        $this->client->followRedirect();
        $this->assertSelectorTextContains('.flash-message', 'Invalid CSRF token');
    }

    public function testLikeIncreasesCounter(): void
    {
        $user = $this->createAndLoginUser();
        $photo = $this->createPhoto($user);

        $this->assertSame(0, $photo->getLikeCounter());

        $csrfToken = $this->getCsrfTokenForPhoto($photo);

        $this->client->request('POST', '/photo/' . $photo->getId() . '/like', [
            '_token' => $csrfToken,
        ]);

        $updatedPhoto = self::getContainer()->get(PhotoRepository::class)->find($photo->getId());
        $this->assertSame(1, $updatedPhoto->getLikeCounter());
    }

    public function testUnlikeDecrementsCounter(): void
    {
        $user = $this->createAndLoginUser();
        $photo = $this->createPhoto($user);

        // Like
        $csrfToken = $this->getCsrfTokenForPhoto($photo);
        $this->client->request('POST', '/photo/' . $photo->getId() . '/like', [
            '_token' => $csrfToken,
        ]);

        // Unlike
        $csrfToken = $this->getCsrfTokenForPhoto($photo);
        $this->client->request('POST', '/photo/' . $photo->getId() . '/like', [
            '_token' => $csrfToken,
        ]);

        $updatedPhoto = self::getContainer()->get(PhotoRepository::class)->find($photo->getId());
        $this->assertSame(0, $updatedPhoto->getLikeCounter());
    }

    private function getCsrfTokenForPhoto(Photo $photo): string
    {
        $crawler = $this->client->request('GET', '/');
        $form = $crawler->filter('form[action*="/photo/' . $photo->getId() . '/like"]');

        return $form->filter('input[name="_token"]')->attr('value');
    }

    private function createAndLoginUser(): User
    {
        $user = $this->createUser('photo_test_' . uniqid());

        $authToken = new AuthToken();
        $authToken->setUser($user);
        $this->em->persist($authToken);
        $this->em->flush();

        $this->client->request('GET', '/auth/' . $user->getUsername() . '/' . $authToken->getToken());

        return $user;
    }

    private function createUser(string $username): User
    {
        $user = new User();
        $user->setUsername($username . '_' . uniqid())
            ->setEmail($username . '_' . uniqid() . '@test.com');
        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    private function createPhoto(User $user): Photo
    {
        $photo = new Photo();
        $photo->setImageUrl('https://example.com/test.jpg')->setUser($user);
        $this->em->persist($photo);
        $this->em->flush();

        return $photo;
    }

    protected function tearDown(): void
    {
        $this->em->createQuery('DELETE FROM App\Entity\Like')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\AuthToken')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\Photo')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\User')->execute();

        parent::tearDown();
    }
}
