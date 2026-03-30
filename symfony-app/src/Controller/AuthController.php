<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController
{
    #[Route('/auth/{username}/{token}', name: 'auth_login')]
    public function login(): Response
    {
        // Authentication is handled by TokenAuthenticator.
        // This action is only reached if the authenticator succeeds and doesn't redirect.
        return $this->redirectToRoute('home');
    }

    #[Route('/logout', name: 'logout')]
    public function logout(): never
    {
        // Intercepted by the Symfony Security logout handler.
        throw new \LogicException('This should never be reached.');
    }
}
