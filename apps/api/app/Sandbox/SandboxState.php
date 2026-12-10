<?php

namespace App\Sandbox;

use Carbon\CarbonImmutable;

/** A sandbox's clock: claimed (handed to a visitor) or waiting in the pool, and its last signed-in request. */
final readonly class SandboxState
{
    public function __construct(
        public ?CarbonImmutable $claimedAt,
        public ?CarbonImmutable $lastAccessAt,
    ) {}

    /** Handed out, and nobody signed in to it for the last ttl hours. A sandbox waiting in the pool never expires. */
    public function expired(?CarbonImmutable $now = null): bool
    {
        if ($this->claimedAt === null) {
            return false;
        }
        $last = $this->lastAccessAt ?? $this->claimedAt;

        return $last->addHours(Sandboxes::ttlHours())->lessThan($now ?? CarbonImmutable::now());
    }

    public function expiresAt(): ?CarbonImmutable
    {
        return ($this->lastAccessAt ?? $this->claimedAt)?->addHours(Sandboxes::ttlHours());
    }
}
