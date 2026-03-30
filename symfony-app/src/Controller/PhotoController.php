<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Repository\LikeRepositoryInterface;
use App\Service\LikeService;
use App\Repository\PhotoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Enum\UserRole;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class PhotoController extends AbstractController
{
    public function __construct(
        private readonly LikeRepositoryInterface $likeRepository,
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

        if ($this->likeRepository->hasUserLikedPhoto($user, $photo)) {
            $this->likeRepository->unlikePhoto($user, $photo);
            $this->addFlash('info', 'Photo unliked!');
        } else {
            $this->likeService->execute($user, $photo);
            $this->addFlash('success', 'Photo liked!');
        }

        return $this->redirectToRoute('home');
    }
}
