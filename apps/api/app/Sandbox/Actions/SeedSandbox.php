<?php

namespace App\Sandbox\Actions;

use Carbon\CarbonImmutable;
use Database\Seeders\DemoAcademySeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Platform\Models\Academy;
use Throwable;

/**
 * A new sandbox, waiting to be claimed: an academy with a random slug (try-…), filled with the demo
 * (DemoAcademySeeder), every account at {slug}.{sandbox.email_domain} with a password nobody knows
 * (ClaimSandbox gives the four handed-out accounts their own). Half made is never left behind, nor ever claimed: it is
 * marked taken while it is filled, and only then put in the pool ($forPool) or kept for the visitor who asked.
 */
final class SeedSandbox
{
    public function __construct(
        private readonly DemoAcademySeeder $demo,
        private readonly PurgeSandbox $purge,
    ) {}

    public function handle(bool $forPool = true): Academy
    {
        $started = microtime(true);
        do {
            $slug = config('sandbox.slug_prefix', 'try-').Str::lower(Str::random(10));
        } while (Academy::query()->where('slug', $slug)->exists());

        $academy = DemoAcademySeeder::createAcademy([
            'slug' => $slug, 'name_ar' => 'أكاديمية النور التجريبية', 'name_en' => 'Al-Noor Sandbox Academy', 'is_sandbox' => true,
            'sandbox_claimed_at' => CarbonImmutable::now(),
        ], 'A sandbox from the landing page');

        try {
            $this->demo->fill($academy, self::domain($slug), [], Hash::make(Str::password(40)));
        } catch (Throwable $e) {
            $this->purge->handle($academy);

            throw $e;
        }

        if ($forPool) {
            $academy->forceFill(['sandbox_claimed_at' => null])->save();
        }
        Log::info('Sandbox seeded.', ['slug' => $slug, 'seconds' => round(microtime(true) - $started, 2)]);

        return $academy;
    }

    /** Where a sandbox's accounts end. */
    public static function domain(string $slug): string
    {
        return $slug.'.'.config('sandbox.email_domain', 'sandbox.test');
    }
}
