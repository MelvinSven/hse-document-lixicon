<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            // Order matters: UserSeeder attaches accounts to roles by slug.
            RoleSeeder::class,
            UserSeeder::class,
            PrototypeSeeder::class,
        ]);
    }
}
