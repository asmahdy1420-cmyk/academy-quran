<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Platform\Models\Academy;

/**
 * The demo academy ("demo", Arabic first), filled by DemoAcademySeeder: every
 * account at demo.test, every password "password".
 *
 * Runs once: a server that already has the demo only catches up (DemoCatchUpSeeder).
 */
class DatabaseSeeder extends Seeder
{
    public const PASSWORD = DemoAcademySeeder::PASSWORD;

    public function run(DemoAcademySeeder $demo): void
    {
        if (Academy::query()->where('slug', 'demo')->exists()) {
            $this->call(DemoCatchUpSeeder::class);

            return;
        }

        $academy = DemoAcademySeeder::createAcademy(['slug' => 'demo', 'name_ar' => 'أكاديمية النور للقرآن', 'name_en' => 'Al-Noor Quran Academy']);
        $demo->fill($academy);

        $this->command?->info('Seeded academy "demo". Sign in as owner@demo.test / '.self::PASSWORD);
    }
}
