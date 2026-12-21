<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Local development: full demo data. On the live site the installer creates only courses and the admin account. */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
