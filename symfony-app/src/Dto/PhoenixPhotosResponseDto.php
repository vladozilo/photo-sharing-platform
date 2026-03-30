<?php

declare(strict_types=1);

namespace App\Dto;

readonly class PhoenixPhotosResponseDto
{
    /**
     * @param list<PhoenixPhotoDto> $photos
     */
    public function __construct(
        public array $photos,
    ) {}
}
