<?php

namespace App\Exceptions;

use Exception;

class SocialEmailMissingException extends Exception
{
    public function __construct(string $provider)
    {
        parent::__construct("Email not provided by {$provider}. Please ensure email permission is granted.", 422);
    }
}
