# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

JewTube is a video-sharing Flutter application specifically designed for Jewish creators and viewers. It features a comprehensive video platform with channels, subscriptions, downloads, courses, payment processing, and administrative controls.

## Technology Stack

- **Frontend**: Flutter (Dart) with Provider state management
- **Backend**: Firebase (Firestore, Auth, Functions, Crashlytics, Dynamic Links)
- **Video Storage**: AWS S3 with CloudFront CDN
- **Search**: Algolia integration with autocomplete
- **Payment**: Stripe integration for courses and subscriptions
- **Video Player**: Custom Better Player implementation with PIP support
- **Downloads**: Flutter Downloader for offline viewing
- **Platform**: iOS and Android native builds

## Development Commands

### Flutter Commands
```bash
# Install dependencies
flutter pub get

# Run the app (debug mode)
flutter run

# Build for Android
flutter build apk

# Build for iOS
flutter build ios

# Check Flutter installation
flutter doctor

# Generate localization files
flutter packages pub run intl_translation:extract_to_arb --output-dir=lib/l10n lib/main.dart
flutter packages pub run intl_translation:generate_from_arb --output-dir=lib/generated/intl --no-use-deferred-loading lib/main.dart lib/l10n/intl_*.arb
```

### Firebase Functions
```bash
# Navigate to functions directory
cd firebasefunctions/functions

# Install dependencies
npm install

# Deploy functions
npm run deploy

# Local development
npm run serve

# View logs
npm run logs
```

## Architecture Overview

### Core Structure

**lib/core/**: Contains the business logic layer
- `model/`: Data models (User, Video, Channel, Comment, etc.)
- `services/`: Business logic services (Firestore, Download, Notification, etc.)
- `viewmodels/`: Provider-based view models for state management
- `enum/`: Application enums (AuthStatus, ChannelStatus, etc.)

**lib/screens/**: UI layer organized by feature
- `auth/`: Authentication screens (signin, signup)
- `home/`: Main feed and home navigation
- `video_player_2/`: Advanced video player with controls
- `channel/`: Channel creation and management
- `courses/`: Course system with payments
- `admin/`: Administrative controls

**lib/utils/**: Utilities and configuration
- `router/`: Navigation routing system
- `constant/`: App constants and paths
- `locator.dart`: Dependency injection with GetIt

### State Management

The app uses Provider pattern with multiple ViewModels:
- `FirebaseAuthViewModel`: Authentication state
- `HomeViewModel`: Home feed data
- `VideoPlayViewModel`: Video playback state
- `ChannelViewModel`: Channel data management
- `DownloadViewModel`: Download progress tracking

### Navigation Architecture

Nested navigation system enabling:
- Mini-player functionality (like YouTube)
- Picture-in-Picture (PIP) mode
- Deep linking with Firebase Dynamic Links
- Custom page transitions with fade effects

### Key Features Implementation

**Video System**:
- AWS S3 storage with CloudFront CDN
- Custom video player with Better Player
- Download capability for offline viewing
- Thumbnail generation and compression

**Channel System**:
- Channel creation with admin approval
- Subscription management
- Push notifications for new uploads
- Channel-specific content filtering

**Search & Discovery**:
- Algolia-powered search with autocomplete
- Category-based content organization
- Recommendation engine
- Real-time search suggestions

**Payment Integration**:
- Stripe payment processing
- Course purchases and subscriptions
- Apple Pay and Google Pay support
- JewTube coins virtual currency

## File Structure Patterns

- Model files follow `lib/core/model/[entity].dart` pattern
- ViewModels are in `lib/core/viewmodels/[feature]/[name]_view_model.dart`
- Screens follow `lib/screens/[feature]/[screen_name].dart`
- Local widgets are in `lib/screens/[feature]/local_widgets/`
- Shared widgets are in `lib/widgets/`

## Important Implementation Notes

- The app supports both light and dark themes with persistent storage
- Localization is implemented for English and Spanish
- All video operations go through AWS S3 with proper CDN caching
- Push notifications are handled through Firebase Functions
- Admin panel requires special user privileges in Firestore
- Download functionality works on both iOS and Android
- Mini-player state is managed through nested navigation

## Testing

The project includes test files in the `lib/testings/` directory for specific features like downloads and dynamic links.

## Deployment

- iOS: Uses Xcode with proper signing certificates and provisioning profiles
- Android: Uses Gradle build system with release signing configuration
- Firebase Functions: Deployed separately to handle backend operations
- Environment-specific configurations for development and production