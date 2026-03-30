<?php

declare(strict_types=1);

namespace App\Dto;

use Symfony\Component\Serializer\Attribute\SerializedName;

readonly class PhoenixPhotoDto
{
    public function __construct(
        public int    $id,
        #[SerializedName('photo_url')]
        public string $photoUrl,
    ) {}
}
