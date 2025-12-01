# CloudFront Implementation Guide for JewTube

## Overview
CloudFront will solve your 403 errors, improve performance, and reduce costs by caching content at edge locations worldwide.

## Step 1: AWS Console Setup

### 1.1 Create CloudFront Distribution

1. Go to AWS CloudFront Console
2. Click "Create Distribution"
3. Choose "Web" distribution

### 1.2 Origin Settings

```yaml
Origin Domain: jewtube-courses.s3.us-east-2.amazonaws.com
Origin Path: /
Origin ID: S3-jewtube-courses
Origin Access: Origin Access Identity (OAI)  # IMPORTANT for security

# Create new OAI:
- Click "Create new OAI"
- Name: jewtube-courses-oai
- Comment: OAI for JewTube courses bucket
- Update bucket policy: Yes
```

### 1.3 Default Cache Behavior

```yaml
Viewer Protocol Policy: Redirect HTTP to HTTPS
Allowed HTTP Methods: GET, HEAD, OPTIONS
Cached HTTP Methods: GET, HEAD, OPTIONS
Cache Policy: Create Custom Policy

Custom Cache Policy:
  Name: JewTube-Course-Cache-Policy
  TTL Settings:
    - Minimum TTL: 0
    - Maximum TTL: 31536000 (1 year)
    - Default TTL: 86400 (24 hours)
  
  Cache Keys:
    - Headers: None
    - Query Strings: All (for signed URLs)
    - Cookies: None
```

### 1.4 Distribution Settings

```yaml
Price Class: Use Only US, Canada, Europe, Asia
Alternate Domain Names (CNAMEs): cdn.jewtube.com  # Optional
SSL Certificate: Default CloudFront Certificate
Security Policy: TLSv1.2_2021
```

## Step 2: Configure S3 Bucket Policy

Update your S3 bucket policy to allow CloudFront OAI:

```json
{
    "Version": "2012-10-17",
    "Statement": [
        {
            "Sid": "AllowCloudFrontOAI",
            "Effect": "Allow",
            "Principal": {
                "AWS": "arn:aws:iam::cloudfront:user/CloudFront Origin Access Identity YOUR_OAI_ID"
            },
            "Action": "s3:GetObject",
            "Resource": "arn:aws:s3:::jewtube-courses/*"
        },
        {
            "Sid": "DenyDirectS3Access",
            "Effect": "Deny",
            "Principal": "*",
            "Action": "s3:*",
            "Resource": [
                "arn:aws:s3:::jewtube-courses/*",
                "arn:aws:s3:::jewtube-courses"
            ],
            "Condition": {
                "StringNotEquals": {
                    "AWS:SourceArn": "arn:aws:cloudfront::YOUR_ACCOUNT_ID:distribution/YOUR_DISTRIBUTION_ID"
                }
            }
        }
    ]
}
```

## Step 3: Implement CloudFront Signed URLs in Laravel

### 3.1 Install AWS SDK

```bash
composer require aws/aws-sdk-php
```

### 3.2 Create CloudFront Service

```php
<?php
// app/Services/CloudFrontService.php

namespace App\Services;

use Aws\CloudFront\CloudFrontClient;
use Carbon\Carbon;

class CloudFrontService
{
    private $cloudFront;
    private $distributionDomain;
    private $keyPairId;
    private $privateKeyPath;
    
    public function __construct()
    {
        $this->cloudFront = new CloudFrontClient([
            'version' => 'latest',
            'region' => env('AWS_DEFAULT_REGION', 'us-east-2'),
        ]);
        
        $this->distributionDomain = env('CLOUDFRONT_DOMAIN'); // e.g., d1234567890.cloudfront.net
        $this->keyPairId = env('CLOUDFRONT_KEY_PAIR_ID');
        $this->privateKeyPath = storage_path('keys/cloudfront-private-key.pem');
    }
    
    /**
     * Generate signed URL for different content types
     */
    public function generateSignedUrl(string $path, string $type = 'video'): string
    {
        // Different expiration times based on content type
        $expirations = [
            'thumbnail' => Carbon::now()->addDays(7)->timestamp,      // 7 days for thumbnails
            'course_thumbnail' => Carbon::now()->addDays(30)->timestamp, // 30 days for course images
            'video' => Carbon::now()->addHours(6)->timestamp,         // 6 hours for video streaming
            'download' => Carbon::now()->addHours(12)->timestamp,     // 12 hours for downloads
            'trailer' => Carbon::now()->addHours(2)->timestamp,       // 2 hours for trailers
        ];
        
        $expires = $expirations[$type] ?? Carbon::now()->addHours(1)->timestamp;
        
        $resourceUrl = "https://{$this->distributionDomain}/{$path}";
        
        // Create signed URL
        $signedUrl = $this->cloudFront->getSignedUrl([
            'url' => $resourceUrl,
            'expires' => $expires,
            'private_key' => file_get_contents($this->privateKeyPath),
            'key_pair_id' => $this->keyPairId,
        ]);
        
        return $signedUrl;
    }
    
    /**
     * Generate signed URL with custom policy (IP restriction, etc.)
     */
    public function generateSecureSignedUrl(string $path, string $userIp = null): string
    {
        $resourceUrl = "https://{$this->distributionDomain}/{$path}";
        $expires = Carbon::now()->addHours(6)->timestamp;
        
        // Custom policy with IP restriction
        $customPolicy = [
            'Statement' => [[
                'Resource' => $resourceUrl,
                'Condition' => [
                    'DateLessThan' => ['AWS:EpochTime' => $expires],
                ]
            ]]
        ];
        
        // Add IP restriction if provided
        if ($userIp) {
            $customPolicy['Statement'][0]['Condition']['IpAddress'] = [
                'AWS:SourceIp' => $userIp . '/32'
            ];
        }
        
        $policyJson = json_encode($customPolicy);
        
        return $this->cloudFront->getSignedUrl([
            'url' => $resourceUrl,
            'policy' => $policyJson,
            'private_key' => file_get_contents($this->privateKeyPath),
            'key_pair_id' => $this->keyPairId,
        ]);
    }
    
    /**
     * Generate signed cookies for multiple resources
     */
    public function generateSignedCookies(string $domain = '*', int $hoursValid = 24): array
    {
        $expires = Carbon::now()->addHours($hoursValid)->timestamp;
        
        $customPolicy = [
            'Statement' => [[
                'Resource' => "https://{$this->distributionDomain}/*",
                'Condition' => [
                    'DateLessThan' => ['AWS:EpochTime' => $expires],
                ]
            ]]
        ];
        
        $policy = base64_encode(json_encode($customPolicy));
        
        return $this->cloudFront->getSignedCookie([
            'policy' => $policy,
            'private_key' => file_get_contents($this->privateKeyPath),
            'key_pair_id' => $this->keyPairId,
        ]);
    }
}
```

### 3.3 Update Course Controller

```php
<?php
// app/Http/Controllers/CourseController.php

namespace App\Http\Controllers;

use App\Services\CloudFrontService;

class CourseController extends Controller
{
    private $cloudFront;
    
    public function __construct(CloudFrontService $cloudFront)
    {
        $this->cloudFront = $cloudFront;
    }
    
    public function fetchEpisodes($courseId)
    {
        $episodes = Episode::where('course_id', $courseId)->get();
        
        // Transform episodes with CloudFront URLs
        $episodes->transform(function ($episode) {
            // Generate CloudFront URL for thumbnail
            $episode->thumbnailUrl = $this->cloudFront->generateSignedUrl(
                "episodes/thumbnails/{$episode->thumbnail_path}",
                'thumbnail'
            );
            
            return $episode;
        });
        
        return response()->json(['episodes' => $episodes]);
    }
    
    public function generateVideoUrl(Request $request)
    {
        $courseId = $request->get('course_id');
        $episodeId = $request->get('episode_id');
        $forDownload = $request->get('for_download', false);
        
        $episode = Episode::where('id', $episodeId)
            ->where('course_id', $courseId)
            ->firstOrFail();
        
        // Check if user has access
        $this->authorize('view', $episode);
        
        // Generate appropriate URL type
        $type = $forDownload ? 'download' : 'video';
        
        $url = $this->cloudFront->generateSignedUrl(
            "episodes/videos/{$episode->video_path}",
            $type
        );
        
        // Log the access
        VideoAccess::create([
            'user_id' => auth()->id(),
            'episode_id' => $episodeId,
            'access_type' => $type,
            'ip_address' => $request->ip(),
        ]);
        
        return response()->json(['url' => $url]);
    }
}
```

## Step 4: Environment Configuration

Add to your `.env` file:

```env
# CloudFront Configuration
CLOUDFRONT_DOMAIN=d1234567890abc.cloudfront.net
CLOUDFRONT_KEY_PAIR_ID=APKAEIBAERJR2EXAMPLE
```

## Step 5: Generate CloudFront Key Pair

1. Go to AWS Console → Account → Security Credentials
2. Under "CloudFront key pairs", create new key pair
3. Download private key and save as `storage/keys/cloudfront-private-key.pem`
4. Set proper permissions: `chmod 600 storage/keys/cloudfront-private-key.pem`

## Step 6: Flutter App Updates

### 6.1 Update Course Service

```dart
// lib/core/services/courses/course_service.dart

class CourseService {
  final String baseUrl = CoursesData.courseServerBaseUrl;
  
  // URLs now come from CloudFront, no need to handle S3 directly
  Future<String> generateVideoUrl(int courseId, int episodeId, {bool forDownload = false}) async {
    final email = FirebaseAuth.instance.currentUser?.email;
    final queryParams = {
      'email': email,
      'course_id': courseId.toString(),
      'episode_id': episodeId.toString(),
      'for_download': forDownload.toString(),
    };
    
    final response = await getRequest(_generateVideoUrlEndpoint, queryParameters: queryParams);
    if (response.statusCode == 200) {
      final Map<String, dynamic> json = jsonDecode(response.body);
      final url = json['url'];
      
      // CloudFront URLs are already signed and ready to use
      print("CloudFront URL: $url");
      return url;
    } else {
      throw Exception('Error generating video URL: ${response.statusCode}');
    }
  }
}
```

## Step 7: Cache Invalidation

When content updates, invalidate CloudFront cache:

```php
// Invalidate specific path
$this->cloudFront->createInvalidation([
    'DistributionId' => env('CLOUDFRONT_DISTRIBUTION_ID'),
    'InvalidationBatch' => [
        'CallerReference' => uniqid(),
        'Paths' => [
            'Quantity' => 1,
            'Items' => ['/episodes/videos/video123.mp4'],
        ],
    ],
]);
```

## Benefits of CloudFront

1. **No More 403 Errors**: Longer expiration times (days/weeks instead of minutes)
2. **Better Performance**: Content cached at edge locations worldwide
3. **Reduced Costs**: Fewer S3 requests, cheaper bandwidth
4. **Enhanced Security**: Origin Access Identity prevents direct S3 access
5. **Scalability**: Handles traffic spikes automatically
6. **Analytics**: CloudFront provides detailed access logs

## Monitoring

Enable CloudFront logs to monitor:
- Cache hit ratio
- Popular content
- Geographic distribution
- Error rates

## Cost Optimization

1. **Set appropriate cache headers** for different content types
2. **Use CloudFront compression** for text files
3. **Configure proper TTLs** to maximize cache hits
4. **Use Origin Shield** for popular content

## Migration Strategy

1. **Phase 1**: Set up CloudFront distribution (no downtime)
2. **Phase 2**: Update server to return CloudFront URLs
3. **Phase 3**: Test with small group of users
4. **Phase 4**: Roll out to all users
5. **Phase 5**: Block direct S3 access

## Troubleshooting

Common issues and solutions:

1. **403 Errors**: Check key pair, expiration time, and signature
2. **Slow Performance**: Verify cache settings and TTLs
3. **High Costs**: Review cache hit ratio and adjust TTLs
4. **CORS Issues**: Configure CloudFront to forward Origin header