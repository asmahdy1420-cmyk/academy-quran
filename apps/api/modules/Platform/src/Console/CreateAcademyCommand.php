<?php

namespace Modules\Platform\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Identity\Enums\Role;
use Modules\Identity\Models\User;
use Modules\Platform\Actions\Plans\ChangeAcademyPlan;
use Modules\Platform\Models\Academy;
use Modules\Platform\Models\SaasPlan;
use Modules\SharedKernel\Tenancy\TenantContext;

/** A new academy with its owner: php artisan academy:create noor "أكاديمية النور" "Noor Academy" owner@noor.example */
final class CreateAcademyCommand extends Command
{
    protected $signature = 'academy:create {slug} {name_ar} {name_en} {owner_email} {--owner-name=} {--timezone=Africa/Cairo} {--plan=}';

    protected $description = 'Create an academy, put it on a plan and give it an owner (who gets a password to change).';

    public function handle(ChangeAcademyPlan $plans, TenantContext $tenants): int
    {
        $slug = Str::lower((string) $this->argument('slug'));
        if (! preg_match('/^[a-z][a-z0-9-]{1,40}$/', $slug) || in_array($slug, config('platform.reserved_slugs'), true)) {
            $this->error('The slug is lower-case letters, digits and dashes, and not a reserved word.');

            return self::FAILURE;
        }
        if (Academy::query()->where('slug', $slug)->exists()) {
            $this->error("There is already an academy called {$slug}.");

            return self::FAILURE;
        }

        $academy = Academy::query()->create([
            'slug' => $slug, 'name_ar' => $this->argument('name_ar'), 'name_en' => $this->argument('name_en'),
            'default_timezone' => $this->option('timezone'), 'default_locale' => 'ar',
        ]);
        $plan = $this->option('plan') ? SaasPlan::query()->where('code', $this->option('plan'))->firstOrFail() : SaasPlan::default();
        if ($plan !== null) {
            $plans->handle($academy->id, $plan->id, 'A new academy');
        }

        $password = Str::password(16, symbols: false);
        $tenants->run($academy->toTenantRef(), function () use ($password) {
            DB::transaction(function () use ($password) {
                $owner = User::query()->create([
                    'name' => $this->option('owner-name') ?: (string) $this->argument('name_ar'),
                    'email' => $this->argument('owner_email'), 'password' => $password,
                ]);
                $owner->assignRole(Role::Owner);
            });
        });

        $this->info("Academy {$slug} is ready. Owner: {$this->argument('owner_email')}  password: {$password}");

        return self::SUCCESS;
    }
}
