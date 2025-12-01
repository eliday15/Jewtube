<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirebaseAuthService;

class WarmupUsersCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:warmup-users';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Warm up the Firebase users cache by fetching all users';

    protected $firebaseAuthService;

    /**
     * Create a new command instance.
     */
    public function __construct(FirebaseAuthService $firebaseAuthService)
    {
        parent::__construct();
        $this->firebaseAuthService = $firebaseAuthService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting to fetch all Firebase users...');
        
        // Clear cache first to ensure fresh data
        \Illuminate\Support\Facades\Cache::forget('firebase_users_list');
        \Illuminate\Support\Facades\Cache::forget('firebase_user_count');
        
        $this->info('Cache cleared. Fetching fresh user data...');
        
        // Monitor the fetch progress
        $startTime = microtime(true);
        
        // Fetch all users (this will populate the cache)
        $users = $this->firebaseAuthService->getUsers();
        
        $endTime = microtime(true);
        $duration = round($endTime - $startTime, 2);
        
        $totalUsers = count($users);
        $this->info("Successfully cached {$totalUsers} users from Firebase in {$duration} seconds!");
        
        // Show some sample users
        if ($totalUsers > 0) {
            $this->info("\nFirst 5 users:");
            $shown = 0;
            foreach ($users as $user) {
                if ($shown >= 5) break;
                $this->info("  - {$user->displayName} ({$user->email})");
                $shown++;
            }
        }
        
        // Also get and cache the count
        $count = $this->firebaseAuthService->getUserCount();
        $this->info("\nUser count cached: {$count}");
        
        if ($count != $totalUsers) {
            $this->warn("Warning: Count mismatch! getUserCount() returned {$count} but getUsers() returned {$totalUsers} users.");
        }
        
        return 0;
    }
}