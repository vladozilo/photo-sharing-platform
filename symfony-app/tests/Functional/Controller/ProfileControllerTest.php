<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\AuthToken;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ProfileControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testProfileRequiresAuthentication(): void
    {
        $this->client->request('GET', '/profile');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testProfileShowsUserData(): void
    {
        $user = $this->createAndLoginUser();

        $this->client->request('GET', '/profile');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.profile-handle', '@' . $user->getUsername());
    }

    public function testSavePhoenixToken(): void
    {
        $user = $this->createAndLoginUser();

        $crawler = $this->client->request('GET', '/profile');
        $form = $crawler->selectButton('Save')->form([
            'phoenix_token[phoenixApiToken]' => 'my-api-token-123',
        ]);

        $this->client->submit($form);

        $this->assertResponseRedirects('/profile');

        $updatedUser = self::getContainer()->get(UserRepository::class)->find($user->getId());
        $this->assertSame('my-api-token-123', $updatedUser->getPhoenixApiToken());
    }

    public function testSaveEmptyTokenSetsNull(): void
    {
        $user = $this->createAndLoginUser();

        // First save a token
        $crawler = $this->client->request('GET', '/profile');
        $form = $crawler->selectButton('Save')->form([
            'phoenix_token[phoenixApiToken]' => 'temp-token',
        ]);
        $this->client->submit($form);

        // Then clear it
        $crawler = $this->client->request('GET', '/profile');
        $form = $crawler->selectButton('Save')->form([
            'phoenix_token[phoenixApiToken]' => '',
        ]);
        $this->client->submit($form);

        $updatedUser = self::getContainer()->get(UserRepository::class)->find($user->getId());
        $this->assertNull($updatedUser->getPhoenixApiToken());
    }

    public function testSaveTokenWithInvalidCsrfDoesNotPersist(): void
    {
        $user = $this->createAndLoginUser();

        $this->client->request('POST', '/profile/phoenix-token', [
            'phoenix_token' => [
                'phoenixApiToken' => 'should-not-save',
                '_token' => 'invalid-csrf',
            ],
        ]);

        $this->assertResponseRedirects('/profile');

        $updatedUser = self::getContainer()->get(UserRepository::class)->find($user->getId());
        $this->assertNull($updatedUser->getPhoenixApiToken());
    }

    public function testImportButtonHiddenWithoutToken(): void
    {
        $this->createAndLoginUser();

        $crawler = $this->client->request('GET', '/profile');

        $this->assertSame(0, $crawler->filter('form[action*="import-photos"]')->count());
    }

    private function createAndLoginUser(): User
    {
        $user = new User();
        $user->setUsername('profile_test_' . uniqid())
            ->setEmail('profile_' . uniqid() . '@test.com');
        $this->em->persist($user);

        $authToken = new AuthToken();
        $authToken->setUser($user);
        $this->em->persist($authToken);

        $this->em->flush();

        $this->client->request('GET', '/auth/' . $user->getUsername() . '/' . $authToken->getToken());

        return $user;
    }

    protected function tearDown(): void
    {
        $this->em->createQuery('DELETE FROM App\Entity\AuthToken')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\Photo')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\User')->execute();

        parent::tearDown();
    }
}
