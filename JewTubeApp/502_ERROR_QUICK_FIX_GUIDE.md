# 502 Error - Quick Fix Guide

## The Problem
URL: `https://mercadoprotest1.bluemango.com.mx/api/v1/channels/{id}` returns **502 Bad Gateway**

## Most Likely Cause
**Missing Firebase credentials in Coolify** - The API requires Firebase authentication, and if credentials aren't configured, the backend crashes.

---

## IMMEDIATE FIX (5 minutes)

### Step 1: Access Coolify Dashboard
1. Go to your Coolify dashboard
2. Find your application (JewTubePanel)
3. Click on **Environment Variables**

### Step 2: Add/Update Firebase Variables

**Check if these exist. If not, add them:**

```
FIREBASE_CREDENTIALS_JSON={"type":"service_account","project_id":"jewtube-77fb7",...}
FIREBASE_PROJECT_ID=jewtube-77fb7
FIREBASE_API_KEY=AIzaSyDu8Dxk43zOGXA1VG9djYbyTh7yZg7ku1U
```

**⚠️ Getting the JSON Value:**
- Go to Firebase Console: https://console.firebase.google.com
- Select "jewtube-77fb7" project
- Go to **Project Settings** → **Service Accounts**
- Click **Generate New Private Key**
- Copy the entire JSON

**The JSON should be ONE CONTINUOUS LINE** (not multiple lines)

### Step 3: Add Post-Deployment Command

In Coolify Application Settings → **Post-Deployment Command**:

```bash
php artisan config:clear && php artisan cache:clear
```

This is **CRITICAL** - Laravel caches the old config without this.

### Step 4: Redeploy

1. In Coolify, click **Deploy**
2. Wait for deployment to complete
3. Check application logs for errors

### Step 5: Test the Fix

Using curl or Postman:
```bash
curl -X GET "https://mercadoprotest1.bluemango.com.mx/api/v1/channels/[channel-id]" \
  -H "Authorization: Bearer [firebase-token]"
```

Should return **200** with channel data, not **502**.

---

## If Still Getting 502 (Troubleshooting)

### Check 1: Database Connection

SSH into Coolify container:
```bash
docker exec <container-id> php artisan tinker
>>> DB::connection()->getPdo();
```

**If it hangs**: Database server not responding
- Check `DB_HOST` is correct (not `127.0.0.1` in Docker)
- Check MySQL container is running
- Check database credentials

**Fix**:
```env
DB_HOST=mysql  # Use container name, not localhost
DB_USERNAME=root
DB_PASSWORD=[correct-password]
DB_DATABASE=presentacionesv2
```

### Check 2: Firebase Credentials

```bash
docker exec <container-id> php artisan tinker
>>> config('firebase.projects.app.credentials');
```

**Should return an array, NOT a file path**

If it shows a file path like `/var/www/html/storage/...`:
- The `FIREBASE_CREDENTIALS_JSON` env var is NOT being read
- Make sure you saved the variable in Coolify
- Make sure the JSON is valid (test with jsonlint.com)
- Redeploy

### Check 3: PHP Memory/Timeout

Add to environment variables:
```
PHP_MEMORY_LIMIT=512M
PHP_EXECUTION_TIME=60
```

### Check 4: Review Logs

```bash
# Inside Coolify container
tail -50 /var/www/html/storage/logs/laravel.log

# Look for errors related to:
# - Firebase
# - Database
# - Timeout
# - Memory
```

---

## Verify Everything is Working

### 1. Health Check
```bash
curl https://mercadoprotest1.bluemango.com.mx/api/v1/channels/test-id \
  -H "Authorization: Bearer [token]" \
  -i
```

**Look for**:
- ✅ Status: `200` or `404` (not 502)
- ✅ Response contains JSON

### 2. Database Check
```bash
docker exec <container> mysql -h mysql -u root -p -D presentacionesv2 -e "SELECT COUNT(*) FROM platform_channels;"
```

**Should return**: `1` or more (not error)

### 3. Firebase Check
```bash
docker exec <container> curl https://www.googleapis.com/oauth2/v1/certs
```

**Should return**: JSON response (not error)

---

## Common Environment Variable Mistakes

### ❌ Wrong - Missing Quotes or Malformed
```
FIREBASE_CREDENTIALS_JSON={type:service_account...}  # Bad
FIREBASE_CREDENTIALS_JSON='{"type":"service_account"...}'  # Bad if wrapped in quotes
```

### ✅ Correct
```
FIREBASE_CREDENTIALS_JSON={"type":"service_account","project_id":"jewtube-77fb7",...}
```

### ❌ Wrong - Using Localhost in Docker
```
DB_HOST=127.0.0.1
DB_HOST=localhost
```

### ✅ Correct
```
DB_HOST=mysql  # Or your database container name
```

---

## Still Stuck?

### Collect Debug Info

Run this and share the output:

```bash
# Get application logs
docker exec <container> tail -100 /var/www/html/storage/logs/laravel.log

# Check environment variables are set
docker exec <container> env | grep -i firebase

# Check database connection
docker exec <container> php artisan tinker -c "DB::connection()->getPdo();"

# Check Laravel config
docker exec <container> php artisan tinker -c "config('firebase.projects.app')"
```

### Ask for Help With:
1. Full error from Laravel logs
2. Output of `env | grep -i firebase`
3. Output of `config('firebase.projects.app.credentials')`
4. Current `.env` settings (redact secrets)

---

## Prevention Going Forward

✅ Always set Firebase credentials **before** deploying  
✅ Always add post-deployment command to clear cache  
✅ Test API endpoint after each deployment  
✅ Monitor application logs regularly  
✅ Keep database indexes updated  

---

## Reference: Route Being Called

**Endpoint**: `/api/v1/channels/{id}`
**Method**: GET  
**Authentication**: Firebase ID Token (Authorization: Bearer ...)
**Response**: JSON with channel details

**Relevant Files**:
- Route: `routes/api.php` (line 171)
- Controller: `app/Http/Controllers/Api/V1/ChannelController.php`
- Middleware: `app/Http/Middleware/AuthenticateFirebaseToken.php`
- Model: `app/Models/PlatformChannel.php`

---

**Last Updated**: 2025-11-06  
**Status**: QUICK FIX GUIDE
