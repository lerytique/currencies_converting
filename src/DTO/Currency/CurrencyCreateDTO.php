<?php

namespace App\DTO\Currency;

use Symfony\Component\Validator\Constraints as Assert;

class CurrencyCreateDTO
{
    #[Assert\NotBlank(message: 'Currency code is required')]
    #[Assert\Length(min: 3, max: 3, exactMessage: 'Currency code must be exactly 3 characters')]
    public ?string $code = null;

    #[Assert\NotBlank(message: 'Currency name is required')]
    #[Assert\Length(max: 100)]
    public ?string $name = null;

    #[Assert\Length(max: 10)]
    public ?string $symbol = null;

    public function __construct(?array $data = null)
    {
        if ($data !== null) {
            $this->code = $data['code'] ?? null;
            $this->name = $data['name'] ?? null;
            $this->symbol = $data['symbol'] ?? null;
        }
    }
}

