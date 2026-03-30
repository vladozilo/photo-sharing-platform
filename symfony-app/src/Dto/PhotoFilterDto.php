<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;
use Symfony\Component\Validator\Constraints as Assert;

readonly class PhotoFilterDto
{
    public function __construct(
        #[Assert\Length(max: 255)]
        public ?string $location = null,
        #[Assert\Length(max: 255)]
        public ?string $camera = null,
        #[Assert\Length(max: 255)]
        public ?string $description = null,
        #[SerializedName('taken_from')]
        public ?\DateTimeImmutable $takenFrom = null,
        #[SerializedName('taken_to')]
        public ?\DateTimeImmutable $takenTo = null,
        #[Assert\Length(max: 180)]
        public ?string $username = null,
    ) {}
}
