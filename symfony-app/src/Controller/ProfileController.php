<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use App\Exception\PhoenixApiException;
use App\Service\PhotoImportService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted(UserRole::User->value)]
class ProfileController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly PhotoImportService $photoImportService,
    ) {}

    #[Route('/profile', name: 'profile')]
    public function profile(): Response
    {
        return $this->render('profile/index.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/profile/phoenix-token', name: 'profile_save_phoenix_token', methods: ['POST'])]
    public function savePhoenixToken(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('phoenix-token', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('profile');
        }

        /** @var User $user */
        $user = $this->getUser();
        $token = trim($request->request->getString('phoenix_api_token'));

        $user->setPhoenixApiToken($token ?: null);
        $this->entityManager->flush();

        $this->addFlash('success', 'Phoenix API token saved.');

        return $this->redirectToRoute('profile');
    }

    #[Route('/profile/import-photos', name: 'profile_import_photos', methods: ['POST'])]
    public function importPhotos(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('import-photos', $request->request->getString('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('profile');
        }

        /** @var User $user */
        $user = $this->getUser();

        if (!$user->getPhoenixApiToken()) {
            $this->addFlash('error', 'Please set your Phoenix API token first.');
            return $this->redirectToRoute('profile');
        }

        try {
            $count = $this->photoImportService->importForUser($user);
            $this->addFlash('success', sprintf('Successfully imported %d photos.', $count));
        } catch (PhoenixApiException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('profile');
    }
}
