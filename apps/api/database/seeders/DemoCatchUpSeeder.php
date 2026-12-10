<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Modules\Platform\Contracts\TenantDirectory;
use Modules\Quran\Database\Seeders\DemoHifzSeeder;
use Modules\Quran\Database\Seeders\DemoMistakesSeeder;
use Modules\Quran\Database\Seeders\DemoQuranPlansSeeder;
use Modules\Quran\Database\Seeders\DemoQuranSeeder;
use Modules\SharedKernel\Tenancy\TenantContext;

/**
 * A server that already has the demo, on every deploy: what came since it
 * was made (the Quran's programs, plans and history once the server has the
 * Quran's text; the teachers' reports and homework). Each seeder does its
 * part only once, so this changes nothing the second time.
 */
final class DemoCatchUpSeeder extends Seeder
{
    public function run(TenantDirectory $academies, TenantContext $tenants): void
    {
        $demo = $academies->bySlug('demo');
        if ($demo === null) {
            return;
        }
        $tenants->run($demo, function () {
            $this->call([DemoQuranSeeder::class, DemoHifzSeeder::class, DemoQuranPlansSeeder::class]);
            app(DemoAcademySeeder::class)->reports(CarbonImmutable::now());
            $this->call(DemoMistakesSeeder::class);
        });
    }
}
