<?php

namespace App\Services;

use Carbon\Carbon;

class CloudFrontService
{
    private $cloudFrontDomain;
    
    public function __construct()
    {
        // Your CloudFront distribution domain
        $this->cloudFrontDomain = 'd35puzil64mk4m.cloudfront.net';
    }
    
    /**
     * Generate CloudFront URL for different content types
     * Since CloudFront is configured with OAC, these URLs don't need signing for public content
     */
    public function generateUrl(string $path, string $type = 'video'): string
    {
        // Clean the path
        $path = ltrim($path, '/');
        
        // Return CloudFront URL
        return "https://{$this->cloudFrontDomain}/{$path}";
    }
    
    /**
     * Generate URL for episode thumbnails
     */
    public function getEpisodeThumbnailUrl(?string $thumbnailPath): ?string
    {
        if (!$thumbnailPath) {
            return null;
        }
        
        // If it's already a CloudFront URL, return as is
        if (str_contains($thumbnailPath, $this->cloudFrontDomain)) {
            return $thumbnailPath;
        }
        
        // If it's already a full URL (old S3 URL), extract the path
        if (str_contains($thumbnailPath, 's3.amazonaws.com')) {
            $parts = parse_url($thumbnailPath);
            $thumbnailPath = ltrim($parts['path'] ?? '', '/');
            // Remove bucket name if present
            $thumbnailPath = preg_replace('/^[^\/]+\//', '', $thumbnailPath);
        }
        
        // If path doesn't start with episodes/thumbnails, add it
        if (!str_starts_with($thumbnailPath, 'episodes/thumbnails/')) {
            $thumbnailPath = "episodes/thumbnails/{$thumbnailPath}";
        }
        
        return $this->generateUrl($thumbnailPath, 'thumbnail');
    }
    
    /**
     * Generate URL for course thumbnails
     */
    public function getCourseThumbnailUrl(?string $thumbnailPath): ?string
    {
        if (!$thumbnailPath) {
            return null;
        }
        
        // If it's already a CloudFront URL, return as is
        if (str_contains($thumbnailPath, $this->cloudFrontDomain)) {
            return $thumbnailPath;
        }
        
        // If it's already a full URL (old S3 URL), extract the path
        if (str_contains($thumbnailPath, 's3.amazonaws.com')) {
            $parts = parse_url($thumbnailPath);
            $thumbnailPath = ltrim($parts['path'] ?? '', '/');
            // Remove bucket name if present
            $thumbnailPath = preg_replace('/^[^\/]+\//', '', $thumbnailPath);
        }
        
        // If path doesn't start with courses/thumbnails, add it
        if (!str_starts_with($thumbnailPath, 'courses/thumbnails/')) {
            $thumbnailPath = "courses/thumbnails/{$thumbnailPath}";
        }
        
        return $this->generateUrl($thumbnailPath, 'course_thumbnail');
    }
    
    /**
     * Generate URL for videos
     */
    public function getVideoUrl(string $videoPath, bool $forDownload = false): string
    {
        // If it's already a full URL (old S3 URL), extract the path
        if (str_contains($videoPath, 's3.amazonaws.com')) {
            $parts = parse_url($videoPath);
            $videoPath = ltrim($parts['path'] ?? '', '/');
            // Remove bucket name if present
            $videoPath = preg_replace('/^[^\/]+\//', '', $videoPath);
        }
        
        // If path doesn't start with episodes/videos, add it
        if (!str_starts_with($videoPath, 'episodes/videos/')) {
            $videoPath = "episodes/videos/{$videoPath}";
        }
        
        $type = $forDownload ? 'download' : 'video';
        return $this->generateUrl($videoPath, $type);
    }
    
    /**
     * Generate URL for course trailers
     */
    public function getTrailerUrl(string $trailerPath): string
    {
        // If it's already a full URL (old S3 URL), extract the path
        if (str_contains($trailerPath, 's3.amazonaws.com')) {
            $parts = parse_url($trailerPath);
            $trailerPath = ltrim($parts['path'] ?? '', '/');
            // Remove bucket name if present
            $trailerPath = preg_replace('/^[^\/]+\//', '', $trailerPath);
        }
        
        // If path doesn't start with courses/trailers, add it
        if (!str_starts_with($trailerPath, 'courses/trailers/')) {
            $trailerPath = "courses/trailers/{$trailerPath}";
        }
        
        return $this->generateUrl($trailerPath, 'trailer');
    }
    
    /**
     * Convert old S3 URL to CloudFront URL
     */
    public function convertS3UrlToCloudFront(string $s3Url): string
    {
        // Extract path from S3 URL
        if (str_contains($s3Url, 's3.amazonaws.com') || str_contains($s3Url, 's3.us-east-2.amazonaws.com')) {
            $parts = parse_url($s3Url);
            $path = ltrim($parts['path'] ?? '', '/');
            
            // Remove bucket name if present in path
            $path = preg_replace('/^jewtube-courses\//', '', $path);
            
            return "https://{$this->cloudFrontDomain}/{$path}";
        }
        
        // If it's already a CloudFront URL, return as is
        if (str_contains($s3Url, $this->cloudFrontDomain)) {
            return $s3Url;
        }
        
        // Otherwise, assume it's a path and convert
        return "https://{$this->cloudFrontDomain}/" . ltrim($s3Url, '/');
    }
    
    /**
     * Check if URL needs migration from S3 to CloudFront
     */
    public function needsMigration(string $url): bool
    {
        return str_contains($url, 's3.amazonaws.com') || 
               str_contains($url, 's3.us-east-2.amazonaws.com');
    }
}