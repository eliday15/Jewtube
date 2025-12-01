# Firebase Credentials for Docker/Coolify Deployment

## Problem
When deploying to Docker containers (like Coolify), you cannot easily mount credential files. The solution is to pass Firebase credentials as a raw JSON string in an environment variable.

## Solution Implemented

The application now supports **two methods** for Firebase credentials:

### Method 1: JSON String in Environment Variable (Recommended for Docker/Coolify)
Set `FIREBASE_CREDENTIALS_JSON` with the raw JSON content

### Method 2: File Path (Traditional)
Set `FIREBASE_CREDENTIALS` with a file path

The application will try Method 1 first, then fall back to Method 2.

## Deployment Instructions for Coolify

### Step 1: Get Your Firebase Credentials JSON

From your local development environment:

```bash
cat JewTubePanel/storage/firebase/firebase_credentials.json
```

Copy the entire JSON output.

### Step 2: Prepare the JSON for Environment Variable

The JSON needs to be on a **single line** with escaped quotes. You have two options:

#### Option A: Manual Minification (Recommended)
```bash
# On Mac/Linux, use jq to minify and escape
cat storage/firebase/firebase_credentials.json | jq -c . | sed 's/"/\\"/g'
```

#### Option B: Online Tool
1. Copy your JSON content
2. Go to any JSON minifier (search "JSON minifier")
3. Minify the JSON (removes newlines and spaces)
4. Escape all double quotes by replacing `"` with `\"`

### Step 3: Set Environment Variable in Coolify

1. Go to your Coolify dashboard
2. Navigate to your application
3. Go to **Environment Variables** section
4. Add a new environment variable:

```
Name: FIREBASE_CREDENTIALS_JSON
Value: {"type":"service_account","project_id":"jewtube-77fb7",...}
```

**Important**: Paste the entire minified JSON as the value (it will be very long, that's normal!)

### Step 4: Also Set These Required Variables

Make sure these are also set in Coolify:

```env
FIREBASE_PROJECT_ID=jewtube-77fb7
FIREBASE_API_KEY=your_api_key_here
```

### Step 5: Deploy

1. Save the environment variables
2. Redeploy your application
3. The application will automatically use the JSON credentials

## How It Works

The application now uses `FirebaseCredentialsProvider` service provider:

1. **Runs early** in the Laravel bootstrap process (before kreait Firebase package loads)
2. **Checks for** `FIREBASE_CREDENTIALS_JSON` environment variable
   - If found, parses the JSON and writes it to a temporary file in `/tmp`
   - Sets `FIREBASE_CREDENTIALS` and `GOOGLE_APPLICATION_CREDENTIALS` environment variables to point to temp file
3. **Falls back** to traditional file path if no JSON env var is set
4. **Logs** credential loading status for debugging

This approach ensures the kreait Firebase package can always find credentials via file path, even when they're provided as JSON in environment variables.

## Files Modified

- `app/Providers/FirebaseCredentialsProvider.php` - **NEW**: Handles credential loading from JSON env var
- `bootstrap/providers.php` - Registered the new provider (must load first)
- `config/firebase.php` - Simplified to use standard file path (provider handles the rest)
- `app/Services/Api/FirestoreRestService.php` - Added JSON env support for custom REST API
- `app/Services/Api/FirebaseAuthRestService.php` - Added JSON env support for custom REST API

## Testing

After deployment, check your Laravel logs:

```bash
# In Coolify, view application logs
# Look for these messages:

# ✅ Success - no warnings about credentials
# ❌ Error - will log: "Firebase credentials not found" with hint
```

## Troubleshooting

### Error: "Failed to parse FIREBASE_CREDENTIALS_JSON"

**Cause**: Invalid JSON format

**Solution**: 
1. Validate your JSON at jsonlint.com
2. Make sure all quotes are properly escaped
3. Ensure the JSON is on a single line

### Error: "Firebase credentials not found"

**Cause**: Neither `FIREBASE_CREDENTIALS_JSON` nor `FIREBASE_CREDENTIALS` is set

**Solution**: Set `FIREBASE_CREDENTIALS_JSON` in Coolify environment variables

### Error: "Invalid Firebase credentials format"

**Cause**: The JSON is missing required fields like `client_email` or `private_key`

**Solution**: Make sure you copied the complete credentials JSON from Firebase Console

## Security Notes

✅ **Advantages of this method**:
- No files to manage in container
- Environment variables are encrypted in Coolify
- Credentials never touch the filesystem
- Easier to rotate credentials (just update env var)

⚠️ **Important**:
- Never commit `.env` with credentials to git
- Never expose environment variables in logs
- Rotate credentials immediately if exposed

## Example: Complete Minified JSON

Your `FIREBASE_CREDENTIALS_JSON` should look like this (one line):

```
{"type":"service_account","project_id":"your-project-id","private_key_id":"xxxxx","private_key":"-----BEGIN PRIVATE KEY-----\nYOUR_PRIVATE_KEY_CONTENT_HERE\n-----END PRIVATE KEY-----\n","client_email":"your-service-account@your-project.iam.gserviceaccount.com","client_id":"xxxxx","auth_uri":"https://accounts.google.com/o/oauth2/auth","token_uri":"https://oauth2.googleapis.com/token","auth_provider_x509_cert_url":"https://www.googleapis.com/oauth2/v1/certs","client_x509_cert_url":"xxxxx","universe_domain":"googleapis.com"}
```

**Note**: The `\n` in the private key must be preserved as literal `\n` characters, not actual newlines.

**⚠️ SECURITY WARNING**: Replace the example values with YOUR actual credentials from Firebase Console. Never commit real credentials to version control!

## Alternative: Base64 Encoding (If Escaping is Problematic)

If you have issues with escaping, you can Base64 encode the JSON:

```bash
# Encode
cat storage/firebase/firebase_credentials.json | base64

# Then in your code, decode it:
# $credentials = json_decode(base64_decode(env('FIREBASE_CREDENTIALS_BASE64')), true);
```

However, the current implementation uses direct JSON, which is simpler and more standard.
