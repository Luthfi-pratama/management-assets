<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Activitylog\Support\ActivityLogStatus;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Audit logging is paused so seed data does not appear as user actions in the audit log.
     */
    public function run(): void
    {
        $logStatus = app(ActivityLogStatus::class);
        $logStatus->disable();

        try {
            $this->call([
                RoleSeeder::class,
                MasterDataSeeder::class,
                DemoSeeder::class,
            ]);
        } finally {
            $logStatus->enable();
        }
    }
}
