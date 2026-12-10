<?php

namespace App\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\User;
use Modules\People\Contracts\PeopleApi;

/**
 * Someone new in the academy, from the office: a teacher, a student (with
 * their birth date, and a guardian found or added by email), or a guardian.
 * The email is their sign-in in this academy; they change the password the
 * office gives them.
 */
final class AddPerson
{
    public const ROLES = ['teacher', 'student', 'guardian'];

    public function __construct(private readonly PeopleApi $people) {}

    /** @param  array{name: string, email: string, password: string, role: string, timezone?: ?string, birth_date?: ?string, guardian_name?: ?string, guardian_email?: ?string}  $data */
    public function handle(array $data): User
    {
        $data = Validator::make($data, [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:120'],
            'role' => ['required', Rule::in(self::ROLES)],
            'timezone' => ['nullable', 'timezone:all'],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'guardian_name' => ['nullable', 'string', 'min:2', 'max:120'],
            'guardian_email' => ['nullable', 'email', 'max:190', 'different:email'],
        ])->validate();

        return DB::transaction(function () use ($data): User {
            $user = User::query()->create([
                'name' => trim($data['name']), 'email' => mb_strtolower(trim($data['email'])), 'password' => $data['password'],
                'timezone' => $data['timezone'] ?? null, 'locale' => app()->getLocale(),
            ]);
            $user->assignRole(Role::from($data['role']));

            if ($data['role'] === 'student') {
                $this->people->saveStudentProfile($user->id, isset($data['birth_date']) ? CarbonImmutable::parse($data['birth_date']) : null, null);
                if (! empty($data['guardian_email'])) {
                    $email = mb_strtolower(trim($data['guardian_email']));
                    $guardian = User::query()->where('email', $email)->first() ?? tap(User::query()->create([
                        'name' => trim($data['guardian_name'] ?? '') ?: $email, 'email' => $email, 'password' => $data['password'],
                        'timezone' => $data['timezone'] ?? null, 'locale' => app()->getLocale(),
                    ]), fn (User $g) => $g->assignRole(Role::Guardian));
                    $this->people->linkGuardian($guardian->id, $user->id, askConsent: false);
                }
            }

            return $user;
        });
    }
}
