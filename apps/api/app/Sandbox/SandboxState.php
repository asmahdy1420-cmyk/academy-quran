<?php

namespace App\Sandbox;

use Carbon\CarbonImmutable;

/** A sandbox's clock: claimed (handed to a visitor) or waiting in the pool, and its last signed-in request (for stats only). */
final readonly class SandboxState
{
    public function __construct(
        public ?CarbonImmutable $claimedAt,
        public ?CarbonImmutable $lastAccessAt,
    ) {}

    /** Handed out more than ttl hours ago (fixed: using it never extends it). A sandbox waiting in the pool never expires. */
    public function expired(?CarbonImmutable $now = null): bool
    {
        $ends = $this->expiresAt();

        return $ends !== null && ! $ends->greaterThan($now ?? CarbonImmutable::now());
    }

    public function expiresAt(): ?CarbonImmutable
    {
        return $this->claimedAt?->addHours(Sandboxes::ttlHours());
    }
}
