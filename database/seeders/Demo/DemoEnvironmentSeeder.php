<?php

namespace Database\Seeders\Demo;

use Illuminate\Database\Seeder;
use RuntimeException;

class DemoEnvironmentSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('DemoEnvironmentSeeder can only run in local or testing environments.');
        }

        $this->call([
            DemoBusinessSeeder::class,
            DemoUsersSeeder::class,
            DemoContactsSeeder::class,
            DemoProductsSeeder::class,
            DemoInventorySeeder::class,
        ]);
    }
}
