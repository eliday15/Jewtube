<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class FixStorage extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'storage:fix';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fix storage directories and permissions';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Fixing storage setup...');
        
        // Define directories to create
        $directories = [
            'episodes/thumbnails',
            'episodes/videos',
            'courses/thumbnails',
            'courses/inside_thumbnails',
            'courses/trailers',
        ];
        
        $storagePath = storage_path('app/public');
        
        // Create directories
        foreach ($directories as $dir) {
            $fullPath = $storagePath . '/' . $dir;
            if (!File::exists($fullPath)) {
                File::makeDirectory($fullPath, 0755, true);
                $this->info("Created directory: $dir");
            } else {
                $this->info("Directory already exists: $dir");
            }
        }
        
        // Check symlink
        $linkPath = public_path('storage');
        $targetPath = storage_path('app/public');
        
        if (File::exists($linkPath)) {
            if (is_link($linkPath)) {
                $currentTarget = readlink($linkPath);
                if ($currentTarget === $targetPath) {
                    $this->info('Storage symlink is correctly configured.');
                } else {
                    $this->warn("Storage symlink points to: $currentTarget");
                    $this->warn("Expected: $targetPath");
                    $this->warn('Run "php artisan storage:link" to fix this.');
                }
            } else {
                $this->error('public/storage exists but is not a symlink!');
                $this->error('Remove it manually and run "php artisan storage:link"');
            }
        } else {
            $this->warn('Storage symlink does not exist.');
            $this->info('Run "php artisan storage:link" to create it.');
        }
        
        // Check permissions
        $this->info('');
        $this->info('Checking permissions...');
        
        $storagePerms = substr(sprintf('%o', fileperms($storagePath)), -4);
        $this->info("Storage directory permissions: $storagePerms");
        
        if ($storagePerms !== '0755' && $storagePerms !== '0775') {
            $this->warn('Consider setting storage permissions to 755 or 775');
        }
        
        $this->info('');
        $this->info('Storage fix complete!');
        $this->info('');
        $this->info('If you still have issues:');
        $this->info('1. Ensure web server user (www-data, apache, nginx) owns the storage directory');
        $this->info('2. Run: sudo chown -R www-data:www-data storage bootstrap/cache');
        $this->info('3. Check your web server configuration');
        
        return Command::SUCCESS;
    }
}