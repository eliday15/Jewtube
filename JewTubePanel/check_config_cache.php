<?php
/**
 * Config Cache Diagnostic Script
 *
 * This script checks if Laravel's config is cached and shows the actual
 * values being used, which helps diagnose Firebase credential issues.
 *
 * Usage: php check_config_cache.php
 */

echo "═══════════════════════════════════════════\n";
echo "Config Cache Diagnostic\n";
echo "═══════════════════════════════════════════\n\n";

// Check if config is cached
$configCacheFile = __DIR__ . '/bootstrap/cache/config.php';
$isConfigCached = file_exists($configCacheFile);

echo "Config Cache Status:\n";
if ($isConfigCached) {
    echo "  ❌ CACHED - Config is using cached values\n";
    echo "  📄 Cache file: bootstrap/cache/config.php\n";
    echo "  📅 Last modified: " . date('Y-m-d H:i:s', filemtime($configCacheFile)) . "\n\n";

    echo "⚠️  WARNING: When config is cached, environment variables\n";
    echo "   (including those set by FirebaseCredentialsProvider) may be IGNORED!\n\n";

    echo "To clear cache, run:\n";
    echo "  php artisan config:clear\n";
    echo "  php artisan cache:clear\n";
    echo "  php artisan optimize:clear\n\n";
} else {
    echo "  ✓ NOT CACHED - Reading .env directly\n\n";
}

// Bootstrap Laravel to check actual config values
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "═══════════════════════════════════════════\n";
echo "Environment Variables\n";
echo "═══════════════════════════════════════════\n\n";

// Check FIREBASE_CREDENTIALS_JSON
$credentialsJson = env('FIREBASE_CREDENTIALS_JSON');
if ($credentialsJson) {
    echo "✓ FIREBASE_CREDENTIALS_JSON is set\n";
    echo "  Length: " . strlen($credentialsJson) . " characters\n";

    $decoded = json_decode($credentialsJson, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        echo "✓ JSON is valid\n";
        echo "  Project ID: " . ($decoded['project_id'] ?? 'NOT SET') . "\n";
        echo "  Type: " . ($decoded['type'] ?? 'NOT SET') . "\n";
        echo "  Has private_key: " . (isset($decoded['private_key']) ? 'Yes' : 'No') . "\n";

        if (isset($decoded['private_key'])) {
            $pk = $decoded['private_key'];
            $hasBegin = strpos($pk, '-----BEGIN PRIVATE KEY-----') !== false;
            $hasEnd = strpos($pk, '-----END PRIVATE KEY-----') !== false;
            $hasNewlines = strpos($pk, "\n") !== false;
            $hasEscapedNewlines = strpos($pk, '\\n') !== false;
            $hasDoubleEscapedNewlines = strpos($pk, '\\\\n') !== false;

            // Check for extra spaces in BEGIN line
            $firstLine = explode("\n", $pk)[0];
            $hasExtraSpaces = strpos($firstLine, '  ') !== false;

            echo "\n  Private Key Analysis:\n";
            echo "    - Has BEGIN marker: " . ($hasBegin ? 'Yes' : 'NO - INVALID') . "\n";
            echo "    - Has END marker: " . ($hasEnd ? 'Yes' : 'NO - INVALID') . "\n";
            echo "    - Has actual newlines (\\n): " . ($hasNewlines ? 'Yes' : 'No') . "\n";
            echo "    - Has escaped newlines (\\\\n): " . ($hasEscapedNewlines ? 'Yes' : 'No') . "\n";
            echo "    - Has double-escaped (\\\\\\\\n): " . ($hasDoubleEscapedNewlines ? 'Yes - WRONG' : 'No') . "\n";
            echo "    - Has extra spaces: " . ($hasExtraSpaces ? 'YES - CORRUPTED' : 'No') . "\n";

            if ($hasExtraSpaces) {
                echo "\n    ❌ ERROR: Private key has extra spaces!\n";
                echo "    First line: " . substr($firstLine, 0, 50) . "\n";
            }

            if (!$hasBegin || !$hasEnd) {
                echo "\n    ❌ CRITICAL: Private key format is INVALID!\n";
                echo "    Firebase SDK will reject this key.\n";
            }

            if ($hasDoubleEscapedNewlines) {
                echo "\n    ❌ ERROR: Private key has double-escaped newlines!\n";
                echo "    The FirebaseCredentialsProvider should fix this, but something went wrong.\n";
            }
        }
    } else {
        echo "✗ JSON DECODE FAILED\n";
        echo "  Error: " . json_last_error_msg() . "\n";
        echo "  First 100 chars: " . substr($credentialsJson, 0, 100) . "\n";
    }
} else {
    echo "✗ FIREBASE_CREDENTIALS_JSON is NOT set\n";
}

echo "\n";

// Check FIREBASE_CREDENTIALS (temp file path)
$credentialsFile = env('FIREBASE_CREDENTIALS');
if ($credentialsFile) {
    echo "✓ FIREBASE_CREDENTIALS is set\n";
    echo "  Path: $credentialsFile\n";

    if (file_exists($credentialsFile)) {
        echo "✓ File exists\n";
        echo "  Size: " . filesize($credentialsFile) . " bytes\n";
        echo "  Readable: " . (is_readable($credentialsFile) ? 'Yes' : 'NO - CHECK PERMISSIONS') . "\n";

        $fileContent = file_get_contents($credentialsFile);
        $fileDecoded = json_decode($fileContent, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($fileDecoded)) {
            echo "✓ File contains valid JSON\n";
            echo "  Project ID: " . ($fileDecoded['project_id'] ?? 'NOT SET') . "\n";

            if (isset($fileDecoded['private_key'])) {
                $pk = $fileDecoded['private_key'];
                $hasBegin = strpos($pk, '-----BEGIN PRIVATE KEY-----') !== false;
                $hasEnd = strpos($pk, '-----END PRIVATE KEY-----') !== false;

                echo "\n  File Private Key Analysis:\n";
                echo "    - Has BEGIN marker: " . ($hasBegin ? 'Yes' : 'NO - INVALID') . "\n";
                echo "    - Has END marker: " . ($hasEnd ? 'Yes' : 'NO - INVALID') . "\n";

                if (!$hasBegin || !$hasEnd) {
                    echo "\n    ❌ CRITICAL: File private key is INVALID!\n";
                    echo "    This will cause Firebase Auth to fail.\n";
                }
            }
        } else {
            echo "✗ File contains INVALID JSON\n";
            echo "  Error: " . json_last_error_msg() . "\n";
        }
    } else {
        echo "✗ File does NOT exist\n";
        echo "  ❌ This will cause Firebase Auth to fail!\n";
        echo "  FirebaseCredentialsProvider should create this file.\n";
    }
} else {
    echo "✗ FIREBASE_CREDENTIALS is NOT set\n";
    echo "  This means FirebaseCredentialsProvider may not have run yet.\n";
}

echo "\n";

// Check GOOGLE_APPLICATION_CREDENTIALS
$googleCreds = env('GOOGLE_APPLICATION_CREDENTIALS');
if ($googleCreds) {
    echo "✓ GOOGLE_APPLICATION_CREDENTIALS is set\n";
    echo "  Path: $googleCreds\n";

    if (file_exists($googleCreds)) {
        echo "✓ File exists\n";
    } else {
        echo "✗ File does NOT exist\n";
    }
} else {
    echo "ℹ  GOOGLE_APPLICATION_CREDENTIALS is NOT set (optional)\n";
}

echo "\n═══════════════════════════════════════════\n";
echo "Config File Values (what Laravel sees)\n";
echo "═══════════════════════════════════════════\n\n";

try {
    $firebaseConfig = config('firebase');

    echo "Firebase Config:\n";
    echo "  Default project: " . ($firebaseConfig['default'] ?? 'NOT SET') . "\n";

    if (isset($firebaseConfig['projects']['app'])) {
        $appConfig = $firebaseConfig['projects']['app'];
        echo "  Credentials path: " . ($appConfig['credentials'] ?? 'NOT SET') . "\n";

        $credsPath = $appConfig['credentials'] ?? null;
        if ($credsPath) {
            if (file_exists($credsPath)) {
                echo "  ✓ Credentials file exists at config path\n";
            } else {
                echo "  ✗ Credentials file DOES NOT EXIST at config path\n";
                echo "    ❌ This is the problem! Laravel is looking for a file that doesn't exist.\n";
            }
        }
    }
} catch (Exception $e) {
    echo "✗ Failed to read config: " . $e->getMessage() . "\n";
}

echo "\n═══════════════════════════════════════════\n";
echo "Diagnosis Summary\n";
echo "═══════════════════════════════════════════\n\n";

$issues = [];
$recommendations = [];

if ($isConfigCached) {
    $issues[] = "Config is CACHED - env changes may be ignored";
    $recommendations[] = "Run: php artisan config:clear";
}

if (!$credentialsJson) {
    $issues[] = "FIREBASE_CREDENTIALS_JSON not set";
    $recommendations[] = "Set FIREBASE_CREDENTIALS_JSON in Coolify/env";
} else {
    $decoded = json_decode($credentialsJson, true);
    if (!$decoded) {
        $issues[] = "FIREBASE_CREDENTIALS_JSON contains invalid JSON";
        $recommendations[] = "Fix JSON formatting in Coolify/env";
    } elseif (isset($decoded['private_key'])) {
        $pk = $decoded['private_key'];
        $hasBegin = strpos($pk, '-----BEGIN PRIVATE KEY-----') !== false;
        $hasEnd = strpos($pk, '-----END PRIVATE KEY-----') !== false;
        $firstLine = explode("\n", $pk)[0];
        $hasExtraSpaces = strpos($firstLine, '  ') !== false;

        if (!$hasBegin || !$hasEnd) {
            $issues[] = "Private key missing BEGIN/END markers";
            $recommendations[] = "Replace FIREBASE_CREDENTIALS_JSON with clean JSON from source file";
        }

        if ($hasExtraSpaces) {
            $issues[] = "Private key has extra spaces (corrupted)";
            $recommendations[] = "Use: cat firebase.json | jq -c . to get clean JSON";
        }
    }
}

if (!$credentialsFile) {
    $issues[] = "FIREBASE_CREDENTIALS not set (temp file not created)";
    $recommendations[] = "Check if FirebaseCredentialsProvider is registered in config/app.php";
} elseif (!file_exists($credentialsFile)) {
    $issues[] = "FIREBASE_CREDENTIALS file doesn't exist";
    $recommendations[] = "Check storage/app/firebase/ directory permissions";
}

if (empty($issues)) {
    echo "✅ No issues detected!\n";
    echo "   Firebase credentials appear to be configured correctly.\n\n";
    echo "   If you're still having issues, check:\n";
    echo "   - Laravel logs: storage/logs/laravel.log\n";
    echo "   - Run: php check_firebase_connection.php\n";
} else {
    echo "❌ Issues Found: " . count($issues) . "\n\n";

    foreach ($issues as $i => $issue) {
        echo ($i + 1) . ". $issue\n";
    }

    echo "\n📋 Recommendations:\n\n";
    foreach ($recommendations as $i => $rec) {
        echo ($i + 1) . ". $rec\n";
    }
}

echo "\n═══════════════════════════════════════════\n";
echo "Quick Fix Commands\n";
echo "═══════════════════════════════════════════\n\n";

echo "# Clear all caches:\n";
echo "php artisan config:clear && php artisan cache:clear && php artisan optimize:clear\n\n";

echo "# Check credentials JSON format:\n";
echo "php check_firebase_credentials_json.php\n\n";

echo "# Test Firebase connection:\n";
echo "php check_firebase_connection.php\n\n";

echo "# View Laravel logs:\n";
echo "tail -100 storage/logs/laravel.log | grep -i firebase\n\n";
