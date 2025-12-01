# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

JewTube is a comprehensive video-sharing platform ecosystem with multiple components:
- **Mobile App**: Flutter-based iOS/Android application (main platform)
- **Admin Panel**: Laravel-based web admin panel for content management
- **Cloud Functions**: Firebase/Node.js functions for serverless operations
- **Custom Libraries**: Modified versions of algolia, aws_s3_upload, and betterplayer packages

### Architecture Documentation

For detailed architectural analysis and patterns:
- **[Flutter App Architecture Analysis](docs/ai-context/flutter-app-architecture-analysis.md)**: Comprehensive architecture review, code organization, and recommendations
- **[Flutter App Patterns](docs/ai-context/flutter-app-patterns.md)**: Detailed guide to architectural patterns and coding standards used in the project

## Architecture Overview

### 1. Mobile Application (jewtubefirestore-abdullah_work/)

**Tech Stack**:
- Flutter (Dart) with Provider state management
- Firebase (Firestore, Auth, Messaging, Dynamic Links, Crashlytics)
- AWS S3 with CloudFront CDN for video storage
- Algolia for search functionality
- Stripe for payments
- Custom Better Player for video playback

**Core Structure**:
- `lib/core/`: Business logic, models, services, viewmodels
- `lib/screens/`: UI screens organized by feature
- `lib/widgets/`: Reusable UI components
- `lib/utils/`: Utilities, navigation, configuration

### 2. Admin Panel (JewTubePanel/)

Laravel-based web application for administrative controls:
- Firebase Firestore integration for data management
- Web interface for content moderation and user management
- YouTube and TorahAnytime content fetching

### 3. Cloud Functions

**Converter Server** (`Converter server/functions/`):
- Video processing and conversion
- AWS S3 integration

**Push Notifications** (`Push Notifications/functions/`):
- Firebase Cloud Messaging
- User notification handling

## Development Commands

### Flutter Mobile App

```bash
# Navigate to main app directory
cd jewtubefirestore-abdullah_work

# Install dependencies
flutter pub get

# Run in debug mode
flutter run

# Build for production
flutter build apk  # Android
flutter build ios  # iOS

# Run tests
flutter test
```

### Admin Panel (Laravel)

```bash
# Navigate to panel directory
cd JewTubePanel

# Install dependencies
composer install
npm install

# Start development servers
php artisan serve --port=8081  # Laravel server
npm run dev  # Vite dev server (in another terminal)

# Database operations
php artisan migrate

# Run tests
php artisan test

# Fetch content
php artisan youtube:fetch-latest
php artisan torahanytime:fetch-latest
```

### Firebase Functions

```bash
# For Converter Server
cd "Converter server/functions"
npm install
npm run deploy

# For Push Notifications
cd "Push Notifications/functions"
npm install
npm run deploy
```

## Key Features & Implementation

### Video System
- AWS S3 storage with CloudFront CDN distribution
- Custom Better Player with PIP (Picture-in-Picture) support
- Download capability for offline viewing
- Thumbnail generation and compression

### Channel System
- Channel creation with admin approval workflow
- Subscription management
- Push notifications for new uploads via Firebase Functions
- Channel-specific content filtering

### Search & Discovery
- Algolia-powered search with autocomplete suggestions
- Category-based content organization
- Real-time search with Firebase Firestore

### Authentication
- Social logins (Google, Apple)
- Email/password authentication
- Firebase Auth integration
- Auto-login functionality

### Mini-Player
- YouTube-style mini-player using nested navigation
- Smooth transition from full-screen to mini-player
- Continues playback while browsing

## Important Notes

### Firebase Configuration
- Each component has its own Firebase configuration files
- Mobile app: `jewtubefirestore-abdullah_work/android/app/google-services.json` and `ios/Runner/GoogleService-Info.plist`
- Admin panel uses Firebase Admin SDK

### Custom Package Modifications
The repository includes modified versions of several packages:
- `algolia/`: Custom Algolia Dart client
- `aws_s3_upload/`: Modified AWS S3 upload library
- `betterplayer/`: Customized video player

### Environment Variables
- Flutter app uses Firebase configuration files
- Laravel panel requires `.env` configuration for Firebase, AWS, and Stripe
- Cloud functions require environment configuration for AWS and Firebase

### Localization
- Mobile app supports English and Spanish (`lib/l10n/`)
- Admin panel supports English and Spanish (`resources/lang/`)

### Performance Optimizations
- Memory management utilities in Flutter app
- Optimized Firebase queries with pagination
- CloudFront CDN for video delivery
- Cached network images with memory optimization

## Testing & Debugging

### Flutter App Testing
- Test files in `jewtubefirestore-abdullah_work/test/`
- Testing utilities in `lib/testings/` for specific features
- Algolia filter testing scripts available

### Laravel Panel Testing
- Pest tests in `JewTubePanel/tests/`
- Run with `php artisan test`

### Debugging Tools
- Firebase Crashlytics for crash reporting
- Laravel Pail for log viewing (`php artisan pail`)
- Flutter DevTools for performance profiling
- Dont build apk every time