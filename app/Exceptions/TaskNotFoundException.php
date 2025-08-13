<?php

namespace App\Exceptions;

use Exception;
use Symfony\Component\HttpFoundation\Response;

class TaskNotFoundException extends Exception
{
    protected $message = 'Task not found';
    protected $code = Response::HTTP_NOT_FOUND;

    public function __construct(string $message = null, int $code = null)
    {
        parent::__construct($message ?? $this->message, $code ?? $this->code);
    }
}