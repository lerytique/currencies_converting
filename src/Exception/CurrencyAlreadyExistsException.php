<?php

namespace App\Exception;

use RuntimeException;

class CurrencyAlreadyExistsException extends RuntimeException
{
    public function __construct(string $code)
    {
        parent::__construct(sprintf("Currency with code '%s' already exists", $code));
    }
}

