<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\AuthToken;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

class UserFixtures extends Fixture
{
    private const array USERS = [
        [
            'username' => 'nature_lover',
            'email' => 'nature@example.com',
            'name' => 'Emma',
            'lastName' => 'Wilson',
            'age' => 28,
            'bio' => 'Passionate about wildlife and nature photography. Exploring the world one photo at a time.',
        ],
        [
            'username' => 'wildlife_pro',
            'email' => 'wildlife@example.com',
            'name' => 'James',
            'lastName' => 'Anderson',
            'age' => 35,
            'bio' => 'Professional wildlife photographer with 10 years of experience.',
        ],
        [
            'username' => 'landscape_dreams',
            'email' => 'landscape@example.com',
            'name' => 'Sofia',
            'lastName' => 'Martinez',
            'age' => 31,
            'bio' => 'Capturing the beauty of landscapes around the globe.',
        ],
        [
            'username' => 'animal_eyes',
            'email' => 'animals@example.com',
            'name' => 'Michael',
            'lastName' => 'Brown',
            'age' => 42,
            'bio' => 'Specializing in close-up animal photography.',
        ],
    ];

    public function __construct(
        #[Autowire('%auth_token_ttl%')]
        private readonly string $authTokenTtl,
    ) {}

    public function load(ObjectManager $manager): void
    {
        foreach (self::USERS as $userData) {
            $user = new User();
            $user->setUsername($userData['username'])
                ->setEmail($userData['email'])
                ->setName($userData['name'])
                ->setLastName($userData['lastName'])
                ->setAge($userData['age'])
                ->setBio($userData['bio']);

            $manager->persist($user);

            $authToken = new AuthToken($this->authTokenTtl);
            $authToken->setUser($user);

            $manager->persist($authToken);

            $this->addReference('user_' . $userData['username'], $user);
        }

        $manager->flush();
    }
}
