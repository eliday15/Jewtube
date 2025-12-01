# Server-Side Fix for AWS S3 Signed URLs

## Problem
The server is generating AWS S3 signed URLs with only 5 minutes (300 seconds) expiration time, causing 403 Forbidden errors when:
1. Thumbnails are displayed after 5 minutes
2. Videos take longer than 5 minutes to download
3. Users browse courses and come back later

## Server API Endpoints to Fix

### 1. Episode Thumbnail URLs
**Endpoint:** `/api/episodes/fetch/{courseId}`

**Current Issue:** Thumbnail URLs expire in 5 minutes
**Fix Required:** 
```php
// In your Laravel controller or service that generates thumbnail URLs
$s3Client->createPresignedRequest(
    $command,
    '+24 hours'  // Instead of '+5 minutes'
);

// Or if using AWS SDK directly:
$cmd = $s3Client->getCommand('GetObject', [
    'Bucket' => 'jewtube-courses',
    'Key'    => 'episodes/thumbnails/' . $thumbnailKey,
]);

$request = $s3Client->createPresignedRequest($cmd, '+24 hours');
$thumbnailUrl = (string) $request->getUri();
```

### 2. Video Download URLs
**Endpoint:** `/api/episodes/generateVideoUrl`

**Current Issue:** Video URLs expire in 5 minutes (X-Amz-Expires=300)
**Fix Required:**
```php
// For video downloads, use at least 1 hour
$cmd = $s3Client->getCommand('GetObject', [
    'Bucket' => 'jewtube-courses',
    'Key'    => 'episodes/videos/' . $videoKey,
]);

// Check if it's for download (you can pass a parameter)
$expiration = $request->get('forDownload') ? '+3 hours' : '+1 hour';

$request = $s3Client->createPresignedRequest($cmd, $expiration);
$videoUrl = (string) $request->getUri();
```

### 3. Course Thumbnail URLs
**Endpoint:** `/api/courses/fetch`

**Current Issue:** Course thumbnails also expire in 5 minutes
**Fix Required:**
```php
// Course thumbnails should last even longer as they're cached
$request = $s3Client->createPresignedRequest($cmd, '+7 days');
```

## Recommended Expiration Times

| Content Type | Current | Recommended | Reason |
|-------------|---------|-------------|---------|
| Episode Thumbnails | 5 min | 24 hours | Users browse episodes over time |
| Course Thumbnails | 5 min | 7 days | Rarely change, heavily cached |
| Video Streaming | 5 min | 1 hour | Enough for playback |
| Video Downloads | 5 min | 3 hours | Large files, slow connections |
| Course Trailers | 5 min | 30 min | Quick preview |

## Security Considerations

To maintain security while extending expiration times:

1. **Add User Validation**: Include user ID in the signed URL generation
```php
$cmd = $s3Client->getCommand('GetObject', [
    'Bucket' => 'jewtube-courses',
    'Key'    => 'episodes/videos/' . $videoKey,
    'ResponseContentDisposition' => 'inline; filename="' . $fileName . '"',
    'ResponseCacheControl' => 'no-cache',
    // Add metadata to track usage
    'Metadata' => [
        'user_id' => $userId,
        'course_id' => $courseId,
        'generated_at' => time(),
    ]
]);
```

2. **Implement CloudFront Signed URLs**: For better security and performance
```php
use Aws\CloudFront\CloudFrontClient;

$cloudFront = new CloudFrontClient([
    'region' => 'us-east-2',
    'version' => 'latest',
]);

$resourceKey = 'https://your-cloudfront-domain.cloudfront.net/' . $key;
$expires = time() + 86400; // 24 hours

$signedUrl = $cloudFront->getSignedUrl([
    'url' => $resourceKey,
    'expires' => $expires,
    'private_key' => '/path/to/private-key.pem',
    'key_pair_id' => 'YOUR_KEY_PAIR_ID'
]);
```

3. **Add IP Restriction** (Optional):
```php
// Restrict URL to user's IP
$customPolicy = [
    'Statement' => [[
        'Resource' => $resourceKey,
        'Condition' => [
            'DateLessThan' => ['AWS:EpochTime' => $expires],
            'IpAddress' => ['AWS:SourceIp' => $request->ip() . '/32']
        ]
    ]]
];
```

## Alternative Solution: Public Thumbnails with Security

Instead of signed URLs for thumbnails, consider:

1. **Make thumbnails public-read** but with obfuscated paths:
```php
// Generate random path for security through obscurity
$thumbnailPath = 'thumbnails/' . hash('sha256', $courseId . $episodeId) . '.jpg';
```

2. **Use CloudFront with origin access identity**:
- Thumbnails are not directly accessible from S3
- Only accessible through CloudFront
- Can add WAF rules for additional protection

## Implementation Priority

1. **Immediate Fix**: Increase expiration to 24 hours for thumbnails
2. **Short Term**: Implement different expiration times based on content type
3. **Long Term**: Move to CloudFront signed URLs for better control

## Example Laravel Implementation

```php
// app/Services/AwsService.php
namespace App\Services;

use Aws\S3\S3Client;
use Carbon\Carbon;

class AwsService
{
    private $s3Client;
    
    public function __construct()
    {
        $this->s3Client = new S3Client([
            'version' => 'latest',
            'region' => env('AWS_DEFAULT_REGION'),
            'credentials' => [
                'key' => env('AWS_ACCESS_KEY_ID'),
                'secret' => env('AWS_SECRET_ACCESS_KEY'),
            ],
        ]);
    }
    
    public function generateSignedUrl(string $key, string $type = 'thumbnail'): string
    {
        // Different expiration times based on content type
        $expirations = [
            'thumbnail' => '+24 hours',
            'video' => '+1 hour',
            'download' => '+3 hours',
            'course_thumbnail' => '+7 days',
        ];
        
        $expiration = $expirations[$type] ?? '+1 hour';
        
        $cmd = $this->s3Client->getCommand('GetObject', [
            'Bucket' => env('AWS_BUCKET'),
            'Key' => $key,
        ]);
        
        $request = $this->s3Client->createPresignedRequest($cmd, $expiration);
        
        return (string) $request->getUri();
    }
}
```

## Testing the Fix

After implementing:
1. Generate a thumbnail URL
2. Wait 10 minutes
3. Try to access it - should work
4. Check download functionality
5. Monitor CloudWatch for 403 errors

## Contact Server Team

Share this document with your backend team to implement these fixes. The changes are minimal but will greatly improve user experience.