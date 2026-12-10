<?php

namespace Modules\Identity;

use Modules\Identity\Authorization\AbilityMatrix;
use Modules\Identity\Contracts\IdentityApi;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\PersonalAccessToken;
use Modules\Identity\Models\User;
use Modules\SharedKernel\Authorization\Ability;

final class IdentityService implements IdentityApi
{
    public function academyIdForToken(string $plainTextToken): ?string
    {
        $token = PersonalAccessToken::findToken($plainTextToken);
        if ($token === null || ($token->expires_at !== null && $token->expires_at->isPast())) {
            return null;
        }

        return $token->academy_id;
    }

    public function usersWithAbility(Ability $ability): array
    {
        $roles = array_map(fn (Role $r) => $r->value, AbilityMatrix::rolesFor($ability));

        return User::query()->where('status', 'active')
            ->whereHas('roleRecords', fn ($q) => $q->whereIn('role', $roles))
            ->orderBy('name')->pluck('id')->all();
    }
}
