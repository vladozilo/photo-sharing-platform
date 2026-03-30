<?php

declare(strict_types=1);

namespace App\Security;

use App\Repository\AuthTokenRepository;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

class TokenAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly AuthTokenRepository $authTokenRepository,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {}

    public function supports(Request $request): ?bool
    {
        return $request->attributes->get('_route') === 'auth_login';
    }

    public function authenticate(Request $request): Passport
    {
        $token = $request->attributes->get('token', '');
        $username = $request->attributes->get('username', '');

        $authToken = $this->authTokenRepository->findOneBy(['token' => $token]);

        if (!$authToken || $authToken->getUser()->getUsername() !== $username) {
            throw new CustomUserMessageAuthenticationException('Invalid credentials.');
        }

        if ($authToken->isExpired()) {
            throw new CustomUserMessageAuthenticationException('Token has expired.');
        }

        return new SelfValidatingPassport(
            new UserBadge($username)
        );
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        return new RedirectResponse($this->urlGenerator->generate('home'));
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        return new Response($exception->getMessageKey(), Response::HTTP_UNAUTHORIZED);
    }
}
