<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\Photo;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

class PhotoFixtures extends Fixture implements DependentFixtureInterface
{
    private const array PHOTOS = [
        [
            'imageUrl' => 'https://picsum.photos/seed/forest1/800/600',
            'location' => 'Olympic National Park, Washington',
            'description' => 'Misty morning in the ancient forest. The towering trees create a magical atmosphere.',
            'camera' => 'Canon EOS R5',
            'takenAt' => '2024-03-15 07:30:00',
            'user' => 'nature_lover',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/mountain1/800/600',
            'location' => 'Swiss Alps',
            'description' => 'Breathtaking view of snow-capped peaks at sunrise.',
            'camera' => 'Sony A7R IV',
            'takenAt' => '2024-01-22 06:15:00',
            'user' => 'landscape_dreams',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/deer1/800/600',
            'location' => 'Yellowstone National Park',
            'description' => 'A majestic deer in its natural habitat, grazing peacefully.',
            'camera' => 'Nikon D850',
            'takenAt' => '2024-05-10 17:45:00',
            'user' => 'wildlife_pro',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/ocean1/800/600',
            'location' => 'Big Sur, California',
            'description' => 'Where the ocean meets the rugged coastline. Nature at its finest.',
            'camera' => 'Fujifilm X-T4',
            'takenAt' => '2024-04-08 18:20:00',
            'user' => 'landscape_dreams',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/bird1/800/600',
            'location' => 'Amazon Rainforest, Brazil',
            'description' => 'Vibrant tropical bird perched on a branch, showcasing nature\'s colors.',
            'camera' => 'Canon EOS R6',
            'takenAt' => '2024-02-14 09:30:00',
            'user' => 'animal_eyes',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/lake1/800/600',
            'location' => 'Lake Louise, Canada',
            'description' => 'Crystal clear mountain lake reflecting the surrounding peaks.',
            'camera' => 'Sony A7 III',
            'takenAt' => '2024-06-25 11:00:00',
            'user' => 'nature_lover',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/fox1/800/600',
            'location' => 'Scottish Highlands',
            'description' => 'A curious fox exploring the moorlands at dawn.',
            'camera' => 'Nikon Z7 II',
            'takenAt' => '2024-07-03 05:45:00',
            'user' => 'animal_eyes',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/waterfall1/800/600',
            'location' => 'Iceland',
            'description' => 'Powerful waterfall cascading down volcanic rocks.',
            'camera' => 'Canon EOS 5D Mark IV',
            'takenAt' => '2024-08-19 14:30:00',
            'user' => 'landscape_dreams',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/bear1/800/600',
            'location' => 'Alaska',
            'description' => 'Brown bear fishing for salmon in a pristine river.',
            'camera' => 'Nikon D6',
            'takenAt' => '2024-09-05 16:00:00',
            'user' => 'wildlife_pro',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/sunset1/800/600',
            'location' => 'Serengeti, Tanzania',
            'description' => 'Golden hour on the African savanna. Nature\'s perfect lighting.',
            'camera' => 'Sony A1',
            'takenAt' => '2024-10-12 19:15:00',
            'user' => 'nature_lover',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/wolf1/800/600',
            'location' => 'Canadian Rockies',
            'description' => 'A lone wolf surveying its territory from a rocky outcrop.',
            'camera' => 'Canon EOS-1D X Mark III',
            'takenAt' => '2024-11-20 08:30:00',
            'user' => 'wildlife_pro',
        ],
        [
            'imageUrl' => 'https://picsum.photos/seed/meadow1/800/600',
            'location' => 'Alps, Austria',
            'description' => 'Wildflower meadow in full bloom during spring.',
            'camera' => 'Fujifilm GFX 100',
            'takenAt' => '2024-05-18 13:20:00',
            'user' => 'landscape_dreams',
        ],
    ];

    public function load(ObjectManager $manager): void
    {
        foreach (self::PHOTOS as $photoData) {
            /** @var User $user */
            $user = $this->getReference('user_' . $photoData['user'], User::class);

            $photo = new Photo();
            $photo->setImageUrl($photoData['imageUrl'])
                ->setLocation($photoData['location'])
                ->setDescription($photoData['description'])
                ->setCamera($photoData['camera'])
                ->setTakenAt(new \DateTimeImmutable($photoData['takenAt']))
                ->setUser($user);

            $manager->persist($photo);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [UserFixtures::class];
    }
}
