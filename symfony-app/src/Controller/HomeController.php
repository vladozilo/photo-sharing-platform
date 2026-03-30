<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\User;
use App\Likes\LikeRepositoryInterface;
use App\Repository\PhotoRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    public function __construct(
        private readonly PhotoRepository $photoRepository,
        private readonly LikeRepositoryInterface $likeRepository,
        private readonly UserRepository $userRepository,
    ) {}

    #[Route('/', name: 'home')]
    public function index(Request $request): Response
    {
        $photos = $this->photoRepository->findAllWithUsers();

        $currentUser = $this->getCurrentUser($request);
        $userLikes = [];

        if ($currentUser) {
            $photoIds = array_filter(array_map(fn ($photo) => $photo->getId(), $photos));
            $likedIds = $this->likeRepository->findLikedPhotoIds($currentUser, $photoIds);

            foreach ($photos as $photo) {
                $userLikes[$photo->getId()] = in_array($photo->getId(), $likedIds, true);
            }
        }

        return $this->render('home/index.html.twig', [
            'photos' => $photos,
            'currentUser' => $currentUser,
            'userLikes' => $userLikes,
        ]);
    }

    private function getCurrentUser(Request $request): ?User
    {
        $userId = $request->getSession()->get('user_id');

        if (!$userId) {
            return null;
        }

        return $this->userRepository->find($userId);
    }
}
