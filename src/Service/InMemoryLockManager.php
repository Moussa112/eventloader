<?php

declare(strict_types=1);

namespace App\Service;

use App\Contract\LockManagerInterface;

final class InMemoryLockManager implements LockManagerInterface
{
    /**
     * @var array<string, bool>
     */
    private array $locks = [];

    public function acquire(string $key): bool
    {
        if (($this->locks[$key] ?? false) === true) {
            return false;
        }

        $this->locks[$key] = true;

        return true;
    }

    public function release(string $key): void
    {
        unset($this->locks[$key]);
    }
}
