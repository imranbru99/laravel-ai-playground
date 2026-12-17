<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AiProviderAndModelSeeder::class,
            PromptTemplateSeeder::class,
            ContentSeeder::class,
        ]);
    }
}
