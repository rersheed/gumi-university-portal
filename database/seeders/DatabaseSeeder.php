<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * `php artisan migrate --seed` loads reference data and the SAGU structure.
     * Demo people (students, applicants, staff with sample results) are added outside production only.
     */
    public function run(): void
    {
        $this->call([
            ReferenceSeeder::class,
            AcademicStructureSeeder::class,
            FeeSeeder::class,
            ContentSeeder::class,
            FormSectionSeeder::class,
            PublicContentSeeder::class,
        ]);

        // Demo accounts share a known password, so they never go into production.
        // On a live server, create the first administrator with: php artisan portal:create-admin
        if (! app()->isProduction()) {
            $this->call([StaffSeeder::class, DemoDataSeeder::class]);
        }
    }
}
