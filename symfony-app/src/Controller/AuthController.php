<?php

declare(strict_types=1);

namespace App\Controller;

use App\Repository\AuthTokenRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController
{
    #[Route('/auth/{username}/{token}', name: 'auth_login')]
    public function login(
        string $username,
        string $token,
        AuthTokenRepository $authTokenRepository,
        Request $request,
    ): Response {
        $authToken = $authTokenRepository->findOneBy(['token' => $token]);

        if (!$authToken || $authToken->getUser()->getUsername() !== $username) {
            return new Response('Invalid credentials', Response::HTTP_UNAUTHORIZED);
        }

        $user = $authToken->getUser();

        $session = $request->getSession();
        $session->set('user_id', $user->getId());
        $session->set('username', $user->getUsername());

        $this->addFlash('success', 'Welcome back, ' . $user->getUsername() . '!');

        return $this->redirectToRoute('home');
    }

    #[Route('/logout', name: 'logout')]
    public function logout(Request $request): Response
    {
        $session = $request->getSession();
        $session->clear();

        $this->addFlash('info', 'You have been logged out successfully.');

        return $this->redirectToRoute('home');
    }
}
