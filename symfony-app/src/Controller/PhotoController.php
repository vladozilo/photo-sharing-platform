<?php

declare(strict_types=1);

namespace App\Controller;

use App\Likes\LikeRepositoryInterface;
use App\Likes\LikeService;
use App\Repository\PhotoRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class PhotoController extends AbstractController
{
    public function __construct(
        private readonly LikeRepositoryInterface $likeRepository,
        private readonly LikeService $likeService,
        private readonly UserRepository $userRepository,
        private readonly PhotoRepository $photoRepository,
    ) {}

    #[Route('/photo/{id}/like', name: 'photo_like', methods: ['POST'])]
    public function like(int $id, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('like-photo-' . $id, $request->request->getString('_token'))) {
            $this->addFlash('error', 'Invalid CSRF token.');
            return $this->redirectToRoute('home');
        }

        $userId = $request->getSession()->get('user_id');

        if (!$userId) {
            $this->addFlash('error', 'You must be logged in to like photos.');
            return $this->redirectToRoute('home');
        }

        $user = $this->userRepository->find($userId);
        if (!$user) {
            $request->getSession()->clear();
            return $this->redirectToRoute('home');
        }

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
