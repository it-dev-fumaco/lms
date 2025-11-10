<?php

declare(strict_types=1);

namespace App\Data;

use Spatie\LaravelData\Data;

class CurrentUserData extends Data
{
    public function __construct(
        public string $name,
        public string $username,
        public string $userGroup,
    ) {}
}
