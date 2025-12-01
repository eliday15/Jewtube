<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class ClearFirebaseCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'firebase:clear-cache';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear Firebase user cache to fetch fresh data';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Clearing Firebase user cache...');
        
        // Clear all Firebase related caches
        Cache::forget('firebase_users_list');
        Cache::forget('firebase_user_count');
        
        $this->info('Firebase cache cleared successfully!');
        $this->info('The next request will fetch fresh user data from Firebase.');
        
        return 0;
    }
}