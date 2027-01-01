<?php

namespace Database\Seeders;

use App\Models\Platform;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Uygulamanın çalışması için gereken sabit veriler. Tekrar çalıştırılabilir.
     */
    public function run(): void
    {
        foreach (['steam' => 'Steam', 'rockstar' => 'Rockstar', 'ea' => 'EA App', 'ubisoft' => 'Ubisoft Connect', 'epic' => 'Epic Games', 'xbox' => 'Xbox', 'playstation' => 'PlayStation'] as $slug => $name) {
            Platform::firstOrCreate(['slug' => $slug], ['name' => $name]);
        }

        $this->call(PredefinedEventSeeder::class);
    }
}
