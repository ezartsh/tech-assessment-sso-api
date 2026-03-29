<?php

namespace App\Exceptions;

use Exception;

class SocialAuthException extends Exception
{
    public function __construct(string $provider, string $message = '')
    {
        parent::__construct($message ?: "Social authentication failed for provider: {$provider}.", 401);
    }
}
