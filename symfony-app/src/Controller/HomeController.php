<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\PhotoFilterDto;
use App\Entity\User;
use App\Repository\LikeRepositoryInterface;
use App\Repository\PhotoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

class HomeController extends AbstractController
{
    public function __construct(
        private readonly PhotoRepository $photoRepository,
        private readonly LikeRepositoryInterface $likeRepository,
    ) {}

    #[Route('/', name: 'home')]
    public function index(#[MapQueryString] ?PhotoFilterDto $filter = null): Response
    {
        $photos = $this->photoRepository->findAllWithUsers($filter);

        /** @var User|null $currentUser */
        $currentUser = $this->getUser();
        $userLikes = [];

        if ($currentUser) {
            $photoIds = array_values(array_filter(array_map(fn ($photo) => $photo->getId(), $photos)));
            $likedIds = $this->likeRepository->findLikedPhotoIds($currentUser, $photoIds);

            foreach ($photos as $photo) {
                $userLikes[$photo->getId()] = in_array($photo->getId(), $likedIds, true);
            }
        }

        return $this->render('home/index.html.twig', [
            'photos' => $photos,
            'currentUser' => $currentUser,
            'userLikes' => $userLikes,
            'filter' => $filter,
        ]);
    }
}
