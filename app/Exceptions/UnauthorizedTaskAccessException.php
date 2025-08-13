<?php

namespace App\Exceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

class UnauthorizedTaskAccessException extends Exception
{
    protected $message = 'You are not authorized to access this task';
    protected $code = Response::HTTP_FORBIDDEN;

    public function __construct(string $message = null, int $code = null)
    {
        parent::__construct($message ?? $this->message, $code ?? $this->code);
    }
}