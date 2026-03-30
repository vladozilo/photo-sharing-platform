<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\ImportedPhotoDto;
use App\Exception\PhotoProviderException;

interface PhotoProviderInterface
{
    /**
     * @return list<ImportedPhotoDto>
     *
     * @throws PhotoProviderException
     */
    public function fetchPhotos(string $accessToken): array;
}
