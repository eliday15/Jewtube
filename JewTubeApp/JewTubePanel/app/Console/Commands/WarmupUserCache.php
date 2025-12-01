<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirebaseAuthService;

class WarmupUserCache extends Command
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
    protected $description = 'Warm up the Firebase users cache';

    protected $firebaseAuthService;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct(FirebaseAuthService $firebaseAuthService)
    {
        parent::__construct();
        $this->firebaseAuthService = $firebaseAuthService;
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Warming up user cache...');
        
        // Clear existing cache
        $this->firebaseAuthService->clearCache();
        
        // Fetch users (this will cache them)
        $users = $this->firebaseAuthService->getUsers();
        $count = count($users);
        
        // Also warm up the count
        $totalCount = $this->firebaseAuthService->getUserCount();
        
        $this->info("Cache warmed up successfully. Found {$count} users (total: {$totalCount})");
        
        return Command::SUCCESS;
    }
}