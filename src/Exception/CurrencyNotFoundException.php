<?php

namespace App\Exception;

use RuntimeException;

class CurrencyNotFoundException extends RuntimeException
{
    public function __construct(int $id)
    {
        parent::__construct(sprintf('Currency with id %d not found', $id));
    }
}

