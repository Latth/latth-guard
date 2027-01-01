<?php

namespace Database\Seeders;

use App\Models\PredefinedEvent;
use Illuminate\Database\Seeder;

/** Metinler İngilizcedir; sayfalarda çeviri dosyasından geçer. */
class PredefinedEventSeeder extends Seeder
{
    public function run(): void
    {
        $events = [
            [
                'title' => 'Buy 5 games, get 1 free',
                'description' => 'Customers who add 5 games to their account get a free game key. The claim button appears on its own.',
                'icon' => 'fa-solid fa-gift',
                'color' => 'emerald',
                'reward_threshold' => 5,
            ],
            [
                'title' => '20% off your first purchase',
                'description' => 'First time buying from us? Mention this campaign when you order and get 20% off.',
                'icon' => 'fa-solid fa-tags',
                'color' => 'indigo',
                'reward_threshold' => null,
            ],
            [
                'title' => 'Invite a friend, get a free game',
                'description' => 'When a friend you invited completes their first purchase, you get a free game. Contact us for details.',
                'icon' => 'fa-solid fa-user-group',
                'color' => 'violet',
                'reward_threshold' => null,
            ],
            [
                'title' => 'Weekend deals',
                'description' => 'Special prices on selected games every weekend.',
                'icon' => 'fa-solid fa-fire-flame-curved',
                'color' => 'amber',
                'reward_threshold' => null,
            ],
            [
                'title' => 'Loyal customer reward',
                'description' => 'Customers who bought 10 or more games get a surprise discount on their next purchase.',
                'icon' => 'fa-solid fa-crown',
                'color' => 'rose',
                'reward_threshold' => null,
            ],
        ];

        foreach ($events as $event) {
            PredefinedEvent::updateOrCreate(['title' => $event['title']], $event);
        }
    }
}
