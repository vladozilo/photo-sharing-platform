<?php

declare(strict_types=1);

namespace App\Service;

use App\Dto\PhoenixPhotosResponseDto;
use App\Exception\PhoenixApiException;

interface PhoenixApiClientInterface
{
    /**
     * @throws PhoenixApiException
     */
    public function fetchPhotos(string $accessToken): PhoenixPhotosResponseDto;
}
