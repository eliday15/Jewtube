# Master Sync Command - Quick Reference Guide

## Current Pipeline Structure

```
migrate:all-to-mysql
├── Step 1: migrate:users-to-mysql
│   └── No dependencies
├── Step 2: migrate:channels-to-mysql  
│   └── Depends on: users
├── Step 3: migrate:categories-to-mysql
│   └── Depends on: channels
├── Step 4: migrate:videos-to-mysql
│   └── Depends on: channels, categories
├── Step 5: migrate:comments-to-mysql
│   └── Depends on: videos, users
├── Step 6: migrate:video-urls
│   └── Depends on: videos
├── Step 7: firestore:migrate-timestamps
│   └── No dependencies
└── [NEW] Step 8: scout:index-algolia  (RECOMMENDED)
    └── Depends on: videos, channels
```

---

## Algolia Integration - Key Points

### Where to Add
- **File**: `app/Console/Commands/MigrateAllToMySQL.php`
- **Location**: Add as 8th step in migrations array
- **Position**: AFTER all data migrations complete

### What to Add

#### 1. New Migration Definition (in MigrateAllToMySQL.php)

```php
protected $migrations = [
    // ... existing migrations ...
    'algolia' => [
        'command' => 'scout:index-algolia',
        'description' => 'Index videos and channels to Algolia',
        'depends_on' => ['videos', 'channels'],
        'skip_option' => 'skip-algolia',
        'limit_option' => null,
        'default_limit' => null,
    ],
];
```

#### 2. Add CLI Option (in MigrateAllToMySQL.php signature)

```php
protected $signature = 'migrate:all-to-mysql
    // ... existing options ...
    {--skip-algolia : Skip Algolia indexing}';
```

#### 3. Create New Command (IndexAlgoliaFromMySQL.php)

```bash
Location: app/Console/Commands/IndexAlgoliaFromMySQL.php
Command: php artisan scout:index-algolia
```

---

## Migration Definition Fields Explained

| Field | Purpose | Example |
|-------|---------|---------|
| `command` | Artisan command to execute | `migrate:users-to-mysql` |
| `description` | Human-readable name | `Migrate users from Firebase to MySQL` |
| `depends_on` | Array of step keys that must complete first | `['users', 'channels']` |
| `skip_option` | CLI flag name to skip this step | `skip-users` |
| `limit_option` | CLI option for batch size (or null) | `users-limit` |
| `default_limit` | Default batch size (or null) | `500` |

---

## Dependency Rules

1. **Must declare all dependencies** for data consistency
2. **Master validates** before execution
3. **Missing dependencies** prevent step execution
4. **Empty array** means no dependencies: `'depends_on' => []`

### Current Dependencies

```
users → channels ┐
                 ├→ videos → video-urls
categories ──────┘
                 
users ──┬────────→ comments
        │
videos ─┘

timestamps (independent, no deps)
```

---

## Command Options Pattern

For a new migration step, follow this format:

```php
protected $signature = 'command:name
    {--dry-run : Preview without making changes}
    {--limit=0 : Limit records to process (0 = all)}
    {--skip=0 : Skip first N records}';
```

---

## Return Codes

All commands must return proper exit codes:

| Code | Meaning | Usage |
|------|---------|-------|
| `Command::SUCCESS` (0) | All succeeded | `return Command::SUCCESS;` |
| `Command::FAILURE` (1) | Some failed | `return Command::FAILURE;` |
| Any non-zero | Treated as failure | `return 1;` |

---

## Essential Pattern: Progress Bar

Used in all migration commands:

```php
$bar = $this->output->createProgressBar($count);
$bar->start();

foreach ($items as $item) {
    // Process item
    $bar->advance();
}

$bar->finish();
$this->newLine();
```

---

## Essential Pattern: Error Tracking

Track errors for detailed reporting:

```php
protected int $migrated = 0;
protected int $skipped = 0;
protected int $errors = 0;
protected array $errorLog = [];

// In processing loop:
try {
    // Process
    $this->migrated++;
} catch (\Exception $e) {
    $this->errors++;
    $this->errorLog[] = "Item X: " . $e->getMessage();
}

// In summary:
$this->info("✅ Migrated: {$this->migrated}");
$this->error("❌ Errors: {$this->errors}");
```

---

## Scout Model Requirements

Models that can be indexed must have:

```php
use Laravel\Scout\Searchable;

class MyModel extends Model
{
    use Searchable;  // ← Required trait

    // ← Required method: what fields to index
    public function toSearchableArray()
    {
        return [
            'objectID' => $this->id,  // ← Always required for Algolia
            'field_name' => $this->field_name,
            // ... other fields ...
        ];
    }

    // ← Required method: what Algolia index name
    public function searchableAs()
    {
        return 'index_name';  // Must match scout config
    }

    // ← Optional: which records should be indexed
    public function shouldBeSearchable()
    {
        return $this->is_public;  // Only public records
    }
}
```

---

## Current Searchable Models

### PlatformVideo
- **Index**: `all_videos`
- **Searchable if**: `is_public && !is_deleted`
- **Fields indexed**: title, description, channel_name, view_count, created_at, etc.

### PlatformChannel
- **Index**: `all_channels`
- **Searchable if**: `status === 'approved'`
- **Fields indexed**: channel_name, description, subscriber_count, etc.

---

## Common Usage Commands

### Full migration with Algolia
```bash
php artisan migrate:all-to-mysql
```

### Full migration without Algolia
```bash
php artisan migrate:all-to-mysql --skip-algolia
```

### Just Algolia indexing
```bash
php artisan scout:index-algolia
```

### Preview without changes
```bash
php artisan migrate:all-to-mysql --dry-run
php artisan scout:index-algolia --dry-run
```

### Custom batch sizes
```bash
php artisan migrate:all-to-mysql \
    --users-limit=1000 \
    --videos-limit=2000
```

---

## Files to Modify

```
1. MigrateAllToMySQL.php
   └── Add 'algolia' to migrations array
   └── Add {--skip-algolia} to signature

2. Create IndexAlgoliaFromMySQL.php (NEW FILE)
   └── app/Console/Commands/IndexAlgoliaFromMySQL.php

3. Scout Config (review only - already configured)
   └── config/scout.php (no changes needed)
```

---

## Testing Checklist

- [ ] New command runs independently: `php artisan scout:index-algolia`
- [ ] Dry-run mode works: `php artisan scout:index-algolia --dry-run`
- [ ] Master sync includes it: `php artisan migrate:all-to-mysql --dry-run`
- [ ] Can skip it: `php artisan migrate:all-to-mysql --skip-algolia`
- [ ] Dependency checking works
- [ ] Progress bar displays
- [ ] Error handling is clear
- [ ] Summary shows correct counts

---

## Algolia Scout Configuration (Ready to Use)

```php
// config/scout.php - Already configured!

'algolia' => [
    'id' => env('ALGOLIA_APP_ID'),
    'secret' => env('ALGOLIA_SECRET'),
    'index-settings' => [
        'all_videos' => [
            'searchableAttributes' => ['video_title', 'description', 'channel_name'],
            'attributesForFaceting' => ['filterOnly(category_id)', ...],
            'customRanking' => ['desc(view_count)', 'desc(created_at)'],
        ],
        'all_channels' => [
            'searchableAttributes' => ['channel_name', 'description'],
            'attributesForFaceting' => ['filterOnly(is_approved)'],
            'customRanking' => ['desc(subscriber_count)'],
        ],
    ],
],
```

Just ensure `.env` has:
```
SCOUT_DRIVER=algolia
ALGOLIA_APP_ID=your_app_id
ALGOLIA_SECRET=your_secret_key
```

---

## Key Files Reference

| File | Purpose |
|------|---------|
| `MigrateAllToMySQL.php` | Master orchestrator - Modify this |
| `IndexAlgoliaFromMySQL.php` | New indexing command - Create this |
| `PlatformVideo.php` | Already has Searchable trait |
| `PlatformChannel.php` | Already has Searchable trait |
| `config/scout.php` | Algolia settings - Already configured |

