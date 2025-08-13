<?php

namespace App\Exceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

class MfaException extends Exception
{
    protected $code = Response::HTTP_BAD_REQUEST;

    public static function alreadyEnabled(): self
    {
        return new self('MFA is already enabled');
    }

    public static function notEnabled(): self
    {
        return new self('MFA is not enabled');
    }

    public static function setupNotInitiated(): self
    {
        return new self('MFA setup not initiated');
    }

    public static function invalidCode(): self
    {
        return new self('Invalid MFA code', Response::HTTP_UNAUTHORIZED);
    }
}