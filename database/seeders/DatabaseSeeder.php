<?php

namespace Database\Seeders;

use App\Domains\Reference\ImportReferenceData;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        app(ImportReferenceData::class)->run();
    }
}
