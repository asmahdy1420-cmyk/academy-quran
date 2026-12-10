<?php

namespace Modules\Identity\Contracts;

use Modules\SharedKernel\Authorization\Ability;

/** What other modules may ask Identity (lite: the platform's IdentityApi, only what this app uses). */
interface IdentityApi
{
    /** The academy a plain API token belongs to (null when unknown or expired). */
    public function academyIdForToken(string $plainTextToken): ?string;

    /** @return list<string> active users holding the ability, by name */
    public function usersWithAbility(Ability $ability): array;
}
