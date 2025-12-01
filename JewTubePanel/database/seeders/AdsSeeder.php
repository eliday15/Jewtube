<?php

namespace Database\Seeders;

use App\Models\PlatformAd;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->command->info('🎯 Seeding sample ads...');

        $sampleAds = [
            [
                'firebase_id' => Str::uuid()->toString(),
                'title' => 'Welcome to JewTube',
                'image_url' => 'sample-ad-1.png', // Will use baseUrl/ads/avatar/ID.png
                'video_url' => null,
                'is_video' => false,
                'link_url' => '',
                'ad_type' => 'jewtube',
                'is_active' => true,
                'impression_count' => 0,
                'click_count' => 0,
                'start_date' => now()->subDays(30),
                'end_date' => now()->addDays(60),
            ],
            [
                'firebase_id' => Str::uuid()->toString(),
                'title' => 'Join Our WhatsApp Community',
                'image_url' => 'sample-ad-2.png',
                'video_url' => null,
                'is_video' => false,
                'link_url' => '+1234567890',
                'ad_type' => 'whatsapp',
                'is_active' => true,
                'impression_count' => 0,
                'click_count' => 0,
                'start_date' => now()->subDays(15),
                'end_date' => now()->addDays(45),
            ],
            [
                'firebase_id' => Str::uuid()->toString(),
                'title' => 'Follow Us on Instagram',
                'image_url' => 'sample-ad-3.png',
                'video_url' => null,
                'is_video' => false,
                'link_url' => 'jewtube_official',
                'ad_type' => 'instagram',
                'is_active' => true,
                'impression_count' => 0,
                'click_count' => 0,
                'start_date' => now()->subDays(10),
                'end_date' => now()->addDays(50),
            ],
            [
                'firebase_id' => Str::uuid()->toString(),
                'title' => 'Discover Torah Classes',
                'image_url' => 'sample-ad-4.png',
                'video_url' => null,
                'is_video' => false,
                'link_url' => 'https://jewtube.com/torah',
                'ad_type' => 'browser',
                'is_active' => true,
                'impression_count' => 0,
                'click_count' => 0,
                'start_date' => now()->subDays(5),
                'end_date' => now()->addDays(55),
            ],
            [
                'firebase_id' => Str::uuid()->toString(),
                'title' => 'Daily Dose of Inspiration',
                'image_url' => 'sample-ad-5.png',
                'video_url' => null,
                'is_video' => false,
                'link_url' => 'https://jewtube.com/daily',
                'ad_type' => 'browser',
                'is_active' => true,
                'impression_count' => 0,
                'click_count' => 0,
                'start_date' => now()->subDays(20),
                'end_date' => now()->addDays(40),
            ],
        ];

        foreach ($sampleAds as $adData) {
            $ad = PlatformAd::create($adData);
            $this->command->info("✅ Created ad: {$ad->title} (ID: {$ad->id})");
        }

        $this->command->newLine();
        $this->command->info('📊 Summary:');
        $this->command->info('   Total ads created: ' . count($sampleAds));
        $this->command->info('   Active ads: ' . PlatformAd::where('is_active', true)->count());
        $this->command->newLine();
        $this->command->warn('⚠️  NOTE: These are sample ads with placeholder images.');
        $this->command->warn('   To display properly, you need to:');
        $this->command->warn('   1. Upload actual ad images to CloudFront: {baseUrl}/ads/avatar/{ad_id}.png');
        $this->command->warn('   2. Or use the admin panel to create ads with real images');
    }
}
