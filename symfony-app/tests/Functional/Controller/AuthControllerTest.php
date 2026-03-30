<?php

declare(strict_types=1);

namespace App\Tests\Functional\Controller;

use App\Entity\AuthToken;
use App\Entity\User;
use App\Repository\AuthTokenRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AuthControllerTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
    }

    public function testLoginWithValidToken(): void
    {
        [$user, $authToken] = $this->createUserWithToken('auth_test_user');

        $this->client->request('GET', '/auth/' . $user->getUsername() . '/' . $authToken->getToken());

        $this->assertResponseRedirects('/');
    }

    public function testLoginWithInvalidToken(): void
    {
        $this->client->request('GET', '/auth/anyone/invalid-token-value');

        $this->assertResponseStatusCodeSame(401);
    }

    public function testLoginWithWrongUsername(): void
    {
        [, $authToken] = $this->createUserWithToken('real_user_auth');

        $this->client->request('GET', '/auth/wrong_user/' . $authToken->getToken());

        $this->assertResponseStatusCodeSame(401);
    }

    public function testLoginWithExpiredToken(): void
    {
        [$user, $authToken] = $this->createUserWithToken('expired_user');
        $authToken->setExpiresAt(new \DateTime('-1 hour'));
        $this->em->flush();

        $this->client->request('GET', '/auth/' . $user->getUsername() . '/' . $authToken->getToken());

        $this->assertResponseStatusCodeSame(401);
    }

    public function testLogoutRedirectsToHome(): void
    {
        $this->client->request('GET', '/logout');

        $this->assertResponseRedirects('/');
    }

    /**
     * @return array{User, AuthToken}
     */
    private function createUserWithToken(string $username, string $ttl = '24 hours'): array
    {
        $user = new User();
        $user->setUsername($username)->setEmail($username . '@test.com');
        $this->em->persist($user);

        $authToken = new AuthToken($ttl);
        $authToken->setUser($user);
        $this->em->persist($authToken);

        $this->em->flush();

        return [$user, $authToken];
    }

    protected function tearDown(): void
    {
        $this->em->createQuery('DELETE FROM App\Entity\AuthToken')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\User')->execute();

        parent::tearDown();
    }
}
