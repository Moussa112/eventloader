<?php

declare(strict_types=1);

namespace App\Service;

use App\Contract\RateLimiterInterface;

final class InMemoryRateLimiter implements RateLimiterInterface
{
    /**
     * @var array<string, float>
     */
    private array $lastRequest = [];

    public function wait(string $key): void
    {
        $now = microtime(true);

        if (isset($this->lastRequest[$key])) {

            $elapsed = $now - $this->lastRequest[$key];

            $remaining = 0.2 - $elapsed;

            if ($remaining > 0) {
                usleep((int) ($remaining * 1_000_000));
            }
        }

        $this->lastRequest[$key] = microtime(true);
    }
}
