<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Enum\UserRole;
use App\Repository\PhotoRepository;
use App\Service\LikeService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PhotoController extends AbstractController
{
    public function __construct(
        private readonly LikeService $likeService,
        private readonly PhotoRepository $photoRepository,
    ) {}

    #[Route('/photo/{id}/like', name: 'photo_like', methods: ['POST'])]
    #[IsGranted(UserRole::User->value)]
    public function like(int $id, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('like-photo-' . $id, $request->request->getString('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('home');
        }

        /** @var User $user */
        $user = $this->getUser();

        $photo = $this->photoRepository->find($id);
        if (!$photo) {
            throw $this->createNotFoundException('Photo not found');
        }

        $liked = $this->likeService->toggle($user, $photo);
        $this->addFlash($liked ? 'success' : 'info', $liked ? 'Photo liked!' : 'Photo unliked!');

        return $this->redirectToRoute('home');
    }
}
