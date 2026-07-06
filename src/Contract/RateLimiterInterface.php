<?php

declare(strict_types=1);

namespace App\Contract;

interface RateLimiterInterface
{
    public function wait(string $key): void;
}
