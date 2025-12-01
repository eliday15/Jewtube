<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Api\FirebaseAuthRestService;

class TestFirebasePagination extends Command
{
    protected $signature = 'firebase:test-pagination';
    protected $description = 'Test Firebase pagination to see if we can get more than 500 users';

    protected $firebaseAuthRestService;

    public function __construct(FirebaseAuthRestService $firebaseAuthRestService)
    {
        parent::__construct();
        $this->firebaseAuthRestService = $firebaseAuthRestService;
    }

    public function handle()
    {
        $this->info('Testing Firebase pagination...');
        
        $allUsers = [];
        $pageToken = null;
        $iteration = 0;
        
        do {
            $iteration++;
            $this->info("\nIteration $iteration:");
            $this->info("Fetching with pageToken: " . ($pageToken ?? 'null'));
            
            // Try different page sizes
            $pageSize = $iteration == 1 ? 100 : 500; // Start small to test pagination
            $result = $this->firebaseAuthRestService->listUsers($pageSize, $pageToken);
            
            $users = $result['users'] ?? [];
            $nextToken = $result['nextPageToken'] ?? null;
            
            $this->info("Got " . count($users) . " users");
            $this->info("Next page token: " . ($nextToken ?? 'null'));
            
            if (count($users) > 0) {
                $firstUser = $users[0];
                $lastUser = $users[count($users) - 1];
                $this->info("First user: " . ($firstUser['email'] ?? $firstUser['localId'] ?? 'unknown'));
                $this->info("Last user: " . ($lastUser['email'] ?? $lastUser['localId'] ?? 'unknown'));
            }
            
            $allUsers = array_merge($allUsers, $users);
            $pageToken = $nextToken;
            
            if ($iteration >= 10) {
                $this->warn("Stopping after 10 iterations for safety");
                break;
            }
            
        } while ($pageToken);
        
        $this->info("\n" . str_repeat('=', 50));
        $this->info("Total users fetched: " . count($allUsers));
        $this->info("Total iterations: $iteration");
        
        // Check for duplicates
        $uniqueIds = [];
        foreach ($allUsers as $user) {
            $id = $user['localId'] ?? $user['uid'] ?? null;
            if ($id) {
                $uniqueIds[$id] = true;
            }
        }
        $this->info("Unique user IDs: " . count($uniqueIds));
        
        return 0;
    }
}