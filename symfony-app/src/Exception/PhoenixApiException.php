<?php

declare(strict_types=1);

namespace App\Exception;

class PhoenixApiException extends PhotoProviderException
{
    public static function invalidToken(): self
    {
        return new self('Invalid Phoenix API token.');
    }

    public static function unexpectedResponse(int $statusCode): self
    {
        return new self(sprintf('Phoenix API returned unexpected status code: %d', $statusCode));
    }

    public static function connectionFailed(\Throwable $previous): self
    {
        return new self('Failed to connect to Phoenix API.', 0, $previous);
    }
}
