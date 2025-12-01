# Laravel Authentication - Files Location Index

Quick reference for finding authentication-related code in the JewTube Laravel panel.

## Core Authentication Files

### Configuration
- **`config/auth.php`**
  - Guard definitions (web, admin, platform)
  - User provider configuration
  - Password reset settings
  - Location: Lines 38-51 (guards), Lines 70-88 (providers)

### Service Providers
- **`app/Providers/FirebaseAuthServiceProvider.php`**
  - Registers custom Firebase user provider
  - Sets up `Auth::provider('firebase', ...)`
  - Lines 14-17: Provider registration

- **`app/Providers/FirebaseCredentialsProvider.php`**
  - Loads Firebase credentials
  - Handles environment variables
  - Must load first in provider order

- **`bootstrap/providers.php`**
  - Application service providers list
  - Determines loading order
  - Lines 4-6: Provider loading order

## Route Protection

- **`routes/web.php`** (Main routing file)
  - Lines 152-171: First auth group (upload, profile, channel management)
  - Lines 174-191: Second auth group (user actions, including download-audio)
  - Line 179: Audio download route (already protected)

## Controllers Using Authentication

### Controllers with Constructor Middleware

- **`app/Http/Controllers/Platform/UploadController.php`**
  - Lines 20-25: Constructor with `$this->middleware('auth:platform')`
  - All upload-related methods protected

- **`app/Http/Controllers/Platform/ProfileController.php`**
  - Lines 19-23: Constructor with `$this->middleware('auth:platform')`
  - All profile-related methods protected

### Controllers with Manual Auth Checks

- **`app/Http/Controllers/Platform/VideoController.php`**
  - Lines 253-262: Manual auth check in `downloadAudio()`
  - Lines 109-119: Manual auth check in `like()`
  - Lines 181-190: Manual auth check in `dislike()`
  - Returns 401 JSON when not authenticated

- **`app/Http/Controllers/Platform/AuthController.php`**
  - Lines 22-52: Login method (authenticates user)
  - Line 32: `Auth::guard('platform')->attempt($credentials)`
  - Line 33: `$request->session()->regenerate()`
  - Lines 55-69: Logout method

## Authentication Models

- **`app/Models/PlatformUser.php`**
  - Firebase-backed user model
  - Used by 'platform_users' provider
  - Extends FirebaseModel

- **`app/Auth/FirebaseUserProvider.php`**
  - Custom authentication provider
  - Handles Firebase token validation
  - Implements Laravel's UserProvider interface

## Key Authentication Flows

### Login Flow
```
Request to POST /auth/login
├─ AuthController::login()
├─ Auth::guard('platform')->attempt($credentials)
├─ FirebaseAuthServiceProvider (provider lookup)
├─ FirebaseUserProvider (validates token)
├─ Session created with session()->regenerate()
└─ Returns 200 with success message
```

### Protected Route Request Flow
```
Request to POST /video/{id}/download-audio
├─ Route matched in routes/web.php
├─ auth:platform middleware runs
│  └─ Checks if session exists and user authenticated
├─ If not authenticated: Returns 401 (middleware stops)
├─ If authenticated:
│  ├─ VideoController::downloadAudio() instantiated
│  ├─ Manual auth check: Auth::guard('platform')->check()
│  └─ If passes: Convert and upload audio
└─ Response returned
```

## Configuration Locations

### Session Configuration
- **`.env`** (application root)
  - `SESSION_DRIVER=file`
  - `SESSION_LIFETIME=120`
  - `COOKIE_SECURE=false` (dev), `true` (production)
  - `COOKIE_HTTP_ONLY=true`
  - `COOKIE_SAME_SITE=lax`

### Firebase Configuration
- **`.env`** (application root)
  - `FIREBASE_PROJECT=app`
  - `FIREBASE_CREDENTIALS` (path or JSON)
  - `GOOGLE_APPLICATION_CREDENTIALS` (fallback)

- **`config/firebase.php`** (lines 1-245)
  - Full Firebase SDK configuration
  - Lines 59: Credentials loading
  - Lines 77-89: Firestore config
  - Line 232: Transport mode (REST)

## Testing/Debugging Files

- **`storage/framework/sessions/`**
  - Where session files are stored
  - Check if session created after login

- **`storage/logs/laravel.log`**
  - Application error logs
  - Debug auth issues

## Summary Table

| Purpose | File | Lines |
|---------|------|-------|
| Define guards/providers | `config/auth.php` | 38-88 |
| Register auth provider | `app/Providers/FirebaseAuthServiceProvider.php` | 14-17 |
| Protected routes | `routes/web.php` | 174-191 |
| Download auth route | `routes/web.php` | 179 |
| Download auth check | `app/Http/Controllers/Platform/VideoController.php` | 253-262 |
| Login logic | `app/Http/Controllers/Platform/AuthController.php` | 22-52 |
| Logout logic | `app/Http/Controllers/Platform/AuthController.php` | 55-69 |
| Upload auth | `app/Http/Controllers/Platform/UploadController.php` | 20-25 |
| Profile auth | `app/Http/Controllers/Platform/ProfileController.php` | 19-23 |
| User model | `app/Models/PlatformUser.php` | - |
| Custom provider | `app/Auth/FirebaseUserProvider.php` | - |
| Session storage | `storage/framework/sessions/` | - |
| Logs | `storage/logs/laravel.log` | - |

## Quick Navigation

**To understand audio download protection:**
1. Start: `routes/web.php` line 179
2. Check: `config/auth.php` lines 38-88
3. Understand: `app/Http/Controllers/Platform/VideoController.php` lines 253-262
4. Debug: `app/Http/Controllers/Platform/AuthController.php` lines 22-52

**To understand full auth flow:**
1. Configuration: `config/auth.php`
2. Providers: `app/Providers/FirebaseAuthServiceProvider.php`
3. Authentication: `app/Auth/FirebaseUserProvider.php`
4. Controllers: `app/Http/Controllers/Platform/AuthController.php`
5. Protected routes: `routes/web.php`

**To troubleshoot 401 errors:**
1. Check login succeeds: `app/Http/Controllers/Platform/AuthController.php`
2. Check session created: `storage/framework/sessions/`
3. Check route protected: `routes/web.php` line 179
4. Check frontend sends cookies: Browser DevTools > Network > Cookies
5. Check logs: `storage/logs/laravel.log`

