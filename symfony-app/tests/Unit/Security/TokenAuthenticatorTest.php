<?php

declare(strict_types=1);

namespace App\Tests\Unit\Security;

use App\Entity\AuthToken;
use App\Entity\User;
use App\Repository\AuthTokenRepository;
use App\Security\TokenAuthenticator;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

class TokenAuthenticatorTest extends TestCase
{
    private AuthTokenRepository $authTokenRepository;
    private TokenAuthenticator $authenticator;

    protected function setUp(): void
    {
        $this->authTokenRepository = $this->createMock(AuthTokenRepository::class);
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/');
        $this->authenticator = new TokenAuthenticator($this->authTokenRepository, $urlGenerator);
    }

    public function testSupportsAuthLoginRoute(): void
    {
        $request = new Request();
        $request->attributes->set('_route', 'auth_login');

        $this->assertTrue($this->authenticator->supports($request));
    }

    public function testDoesNotSupportOtherRoutes(): void
    {
        $request = new Request();
        $request->attributes->set('_route', 'home');

        $this->assertFalse($this->authenticator->supports($request));
    }

    public function testAuthenticateThrowsOnInvalidToken(): void
    {
        $this->authTokenRepository->method('findOneBy')->willReturn(null);

        $request = new Request();
        $request->attributes->set('token', 'bad-token');
        $request->attributes->set('username', 'anyone');

        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->expectExceptionMessage('Invalid credentials.');

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticateThrowsOnWrongUsername(): void
    {
        $user = new User();
        $user->setUsername('real_user')->setEmail('test@test.com');

        $authToken = new AuthToken('24 hours');
        $authToken->setUser($user);

        $this->authTokenRepository->method('findOneBy')->willReturn($authToken);

        $request = new Request();
        $request->attributes->set('token', 'valid-token');
        $request->attributes->set('username', 'wrong_user');

        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->expectExceptionMessage('Invalid credentials.');

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticateThrowsOnExpiredToken(): void
    {
        $user = new User();
        $user->setUsername('test_user')->setEmail('test@test.com');

        $authToken = new AuthToken();
        $authToken->setUser($user);
        $authToken->setExpiresAt(new \DateTimeImmutable('-1 hour'));

        $this->authTokenRepository->method('findOneBy')->willReturn($authToken);

        $request = new Request();
        $request->attributes->set('token', 'expired-token');
        $request->attributes->set('username', 'test_user');

        $this->expectException(CustomUserMessageAuthenticationException::class);
        $this->expectExceptionMessage('Token has expired.');

        $this->authenticator->authenticate($request);
    }

    public function testOnAuthenticationSuccessRedirects(): void
    {
        $request = new Request();
        $token = $this->createMock(\Symfony\Component\Security\Core\Authentication\Token\TokenInterface::class);

        $response = $this->authenticator->onAuthenticationSuccess($request, $token, 'main');

        $this->assertSame(302, $response->getStatusCode());
    }

    public function testOnAuthenticationFailureReturns401(): void
    {
        $request = new Request();
        $exception = new CustomUserMessageAuthenticationException('Invalid credentials.');

        $response = $this->authenticator->onAuthenticationFailure($request, $exception);

        $this->assertSame(401, $response->getStatusCode());
    }
}
