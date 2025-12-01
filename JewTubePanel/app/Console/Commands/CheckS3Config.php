<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Aws\S3\S3Client;
use Aws\Exception\AwsException;

class CheckS3Config extends Command
{
    protected $signature = 's3:check';
    protected $description = 'Check S3 configuration and connectivity';

    public function handle()
    {
        $this->info('Checking S3 Configuration...');
        $this->newLine();

        // Check environment variables
        $configs = [
            'AWS_ACCESS_KEY_ID' => env('AWS_ACCESS_KEY_ID'),
            'AWS_SECRET_ACCESS_KEY' => env('AWS_SECRET_ACCESS_KEY'),
            'AWS_DEFAULT_REGION' => env('AWS_DEFAULT_REGION'),
            'AWS_BUCKET' => env('AWS_BUCKET'),
            'FILESYSTEM_DISK' => env('FILESYSTEM_DISK'),
        ];

        $hasError = false;

        // Check if all required configs are set
        foreach ($configs as $key => $value) {
            if (empty($value)) {
                $this->error("❌ $key is not configured!");
                $hasError = true;
            } else {
                if ($key === 'AWS_SECRET_ACCESS_KEY') {
                    $this->info("✅ $key: " . substr($value, 0, 4) . '...' . substr($value, -4));
                } else {
                    $this->info("✅ $key: $value");
                }
            }
        }

        if ($configs['FILESYSTEM_DISK'] !== 's3') {
            $this->error("❌ FILESYSTEM_DISK should be 's3' but is currently '{$configs['FILESYSTEM_DISK']}'");
            $hasError = true;
        }

        $this->newLine();

        if ($hasError) {
            $this->error('Please fix the configuration issues above.');
            return Command::FAILURE;
        }

        // Test S3 connection
        $this->info('Testing S3 Connection...');
        
        try {
            $s3Client = new S3Client([
                'version' => 'latest',
                'region' => env('AWS_DEFAULT_REGION'),
                'credentials' => [
                    'key' => env('AWS_ACCESS_KEY_ID'),
                    'secret' => env('AWS_SECRET_ACCESS_KEY'),
                ],
            ]);

            // Try to list objects in the bucket
            $result = $s3Client->listObjectsV2([
                'Bucket' => env('AWS_BUCKET'),
                'MaxKeys' => 1,
            ]);

            $this->info('✅ Successfully connected to S3 bucket: ' . env('AWS_BUCKET'));
            
            // Check if bucket has any objects
            $objectCount = $s3Client->listObjectsV2([
                'Bucket' => env('AWS_BUCKET'),
            ]);
            
            if (isset($objectCount['KeyCount'])) {
                $this->info('   Bucket contains ' . $objectCount['KeyCount'] . ' objects');
            }

            // Test write permissions
            $testKey = 'test/' . uniqid() . '.txt';
            $this->info('Testing write permissions...');
            
            try {
                $s3Client->putObject([
                    'Bucket' => env('AWS_BUCKET'),
                    'Key' => $testKey,
                    'Body' => 'Test file from S3 configuration check',
                ]);
                $this->info('✅ Write test successful');
                
                // Clean up test file
                $s3Client->deleteObject([
                    'Bucket' => env('AWS_BUCKET'),
                    'Key' => $testKey,
                ]);
                $this->info('✅ Delete test successful');
                
            } catch (AwsException $e) {
                $this->error('❌ Write/Delete test failed: ' . $e->getMessage());
            }

            $this->newLine();
            $this->info('🎉 S3 configuration is correct and working!');
            
            return Command::SUCCESS;
            
        } catch (AwsException $e) {
            $this->error('❌ Failed to connect to S3: ' . $e->getMessage());
            $this->newLine();
            $this->error('Please check your AWS credentials and bucket configuration.');
            
            return Command::FAILURE;
        }
    }
}