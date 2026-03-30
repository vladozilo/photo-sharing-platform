<?php

declare(strict_types=1);

namespace App\Dto;

readonly class ImportedPhotoDto
{
    public function __construct(
        public string $imageUrl,
    ) {}
}
