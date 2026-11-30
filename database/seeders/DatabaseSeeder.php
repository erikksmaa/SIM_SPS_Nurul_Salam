<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * php artisan db:seed            → data inti + data demo
     * php artisan db:seed --class=CoreSeeder → hanya data inti (untuk produksi)
     */
    public function run(): void
    {
        $this->call([
            CoreSeeder::class,
            DemoSeeder::class,
        ]);
    }
}
