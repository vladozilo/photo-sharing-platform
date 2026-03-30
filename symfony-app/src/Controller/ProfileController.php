<?php

declare(strict_types=1);

namespace App\Controller;

use App\Dto\PhoenixTokenDto;
use App\Entity\User;
use App\Enum\UserRole;
use App\Exception\PhotoProviderException;
use App\Form\ImportPhotosType;
use App\Form\PhoenixTokenType;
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
        /** @var User $user */
        $user = $this->getUser();

        $tokenForm = $this->createForm(PhoenixTokenType::class, new PhoenixTokenDto($user->getPhoenixApiToken()), [
            'action' => $this->generateUrl('profile_save_phoenix_token'),
        ]);

        $importForm = null;
        if ($user->getPhoenixApiToken()) {
            $importForm = $this->createForm(ImportPhotosType::class, null, [
                'action' => $this->generateUrl('profile_import_photos'),
            ]);
        }

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'tokenForm' => $tokenForm,
            'importForm' => $importForm,
        ]);
    }

    #[Route('/profile/phoenix-token', name: 'profile_save_phoenix_token', methods: ['POST'])]
    public function savePhoenixToken(Request $request): Response
    {
        $form = $this->createForm(PhoenixTokenType::class, new PhoenixTokenDto());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var PhoenixTokenDto $dto */
            $dto = $form->getData();

            /** @var User $user */
            $user = $this->getUser();
            $user->setPhoenixApiToken($dto->phoenixApiToken);
            $this->entityManager->flush();

            $this->addFlash('success', 'Phoenix API token saved.');
        }

        return $this->redirectToRoute('profile');
    }

    #[Route('/profile/import-photos', name: 'profile_import_photos', methods: ['POST'])]
    public function importPhotos(Request $request): Response
    {
        $form = $this->createForm(ImportPhotosType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted() || !$form->isValid()) {
            return $this->redirectToRoute('profile');
        }

        /** @var User $user */
        $user = $this->getUser();

        try {
            $count = $this->photoImportService->importForUser($user);
            $this->addFlash('success', sprintf('Successfully imported %d photos.', $count));
        } catch (PhotoProviderException|\InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('profile');
    }
}
