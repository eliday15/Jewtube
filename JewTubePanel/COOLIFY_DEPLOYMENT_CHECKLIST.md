# Coolify Deployment Checklist for Firebase Credentials

## Issue
Laravel caches configuration files, so changes to `config/firebase.php` won't take effect until the cache is cleared.

## Required Steps in Coolify

### 1. Set Environment Variable

In Coolify dashboard > Your Application > Environment Variables:

```
FIREBASE_CREDENTIALS_JSON={"type":"service_account","project_id":"your-project-id","private_key_id":"xxxxx","private_key":"-----BEGIN PRIVATE KEY-----\nYOUR_PRIVATE_KEY_HERE\n-----END PRIVATE KEY-----\n","client_email":"your-service-account@your-project.iam.gserviceaccount.com","client_id":"xxxxx","auth_uri":"https://accounts.google.com/o/oauth2/auth","token_uri":"https://oauth2.googleapis.com/token","auth_provider_x509_cert_url":"https://www.googleapis.com/oauth2/v1/certs","client_x509_cert_url":"xxxxx","universe_domain":"googleapis.com"}
```

**⚠️ SECURITY NOTE: Use YOUR actual Firebase credentials JSON from your Firebase Console > Project Settings > Service Accounts. Never commit real credentials to git!**

**Also set these**:
```
FIREBASE_PROJECT_ID=your-project-id
FIREBASE_API_KEY=your_api_key_here
```

### 2. Add Post-Deployment Command

In Coolify dashboard > Your Application > Post-Deployment Command:

```bash
php artisan config:clear && php artisan cache:clear && php artisan view:clear && php artisan route:clear
```

**Why?** Laravel caches configuration files in production. Without clearing the cache, your `config/firebase.php` changes won't be loaded.

### 3. Redeploy

After setting the environment variables and post-deployment command, trigger a new deployment.

## Verification

After deployment, check the logs to ensure:

1. ✅ Post-deployment command executed successfully
2. ✅ No "Firebase credentials not found" warnings
3. ✅ No "SplFileObject::__construct" errors
4. ✅ Application loads without 500 errors

## Troubleshooting

### Still getting "No such file or directory" error?

**Check 1: Is the environment variable set?**
- In Coolify, verify `FIREBASE_CREDENTIALS_JSON` is in the environment variables list
- Make sure it's the complete JSON (very long string)

**Check 2: Is the config cache cleared?**
- Check deployment logs for "Configuration cache cleared"
- If missing, add the post-deployment command above

**Check 3: Is the JSON valid?**
- The JSON must be on one line
- All quotes must be properly escaped
- The `\n` in the private key must be literal `\n` characters

**Check 4: View current config in production**
SSH into your Coolify container and run:
```bash
php artisan tinker
>>> config('firebase.projects.app.credentials')
```

This should show your credentials array, not a file path.

### Alternative: Base64 Encoding

If JSON escaping is problematic, use Base64:

```bash
# Locally, encode the credentials
cat storage/firebase/firebase_credentials.json | base64 -w 0
```

Set in Coolify:
```
FIREBASE_CREDENTIALS_BASE64=[base64 string here]
```

Then modify `config/firebase.php`:
```php
'credentials' => (function() {
    // Try Base64 first
    $base64 = env('FIREBASE_CREDENTIALS_BASE64');
    if ($base64) {
        $decoded = json_decode(base64_decode($base64), true);
        if (is_array($decoded)) return $decoded;
    }
    
    // Try JSON
    $json = env('FIREBASE_CREDENTIALS_JSON');
    if ($json) {
        $decoded = json_decode($json, true);
        if (is_array($decoded)) return $decoded;
    }
    
    // Fall back to file
    return env('FIREBASE_CREDENTIALS');
})(),
```

## Summary

**Critical Steps**:
1. ✅ Set `FIREBASE_CREDENTIALS_JSON` environment variable
2. ✅ Add post-deployment command to clear Laravel caches
3. ✅ Redeploy

Without step 2, Laravel will keep using the old cached config that expects a file path!
