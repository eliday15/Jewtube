# Firebase Migration - Quick Reference Index

This document provides quick access to all Firebase-related files and their migration priority.

## Main Analysis Document

**[FIREBASE_MIGRATION_ANALYSIS.md](FIREBASE_MIGRATION_ANALYSIS.md)** - Comprehensive 400+ line analysis with:
- Complete authentication analysis
- Database schema mapping
- Migration timelines (12 weeks)
- Risk assessment
- Cost analysis
- SQL schemas for all tables

---

## Priority 1: Authentication Files (HIGH IMPACT)

### Flutter App
| File | Lines | Migration Priority | Notes |
|------|-------|-------------------|-------|
| `lib/core/viewmodels/firebase_auth_view_model.dart` | 319 | CRITICAL | Core auth logic |
| `lib/screens/auth/signin.dart` | 479 | HIGH | Email, Google, Apple login UI |
| `lib/screens/auth/signup.dart` | 422 | HIGH | Registration UI |
| `lib/core/model/user_auth.dart` | 10 | HIGH | Auth state model |
| `lib/screens/auth/auth_widget.dart` | 100 | MEDIUM | Auth state router |

**Migration Strategy**: Replace Firebase Auth SDK with Laravel API calls
- Keep Google/Apple OAuth packages
- Replace Firebase User object with custom User model
- Implement JWT/Sanctum token storage

---

## Priority 2: Database Service Files (HIGH IMPACT)

### Core Services
| File | Lines | Migration Priority | Notes |
|------|-------|-------------------|-------|
| `lib/core/services/firestoreservice.dart` | 500+ | CRITICAL | Main DB service |
| `lib/core/services/video_query_helper.dart` | ? | HIGH | Query builder |
| `lib/core/services/recommendation_service.dart` | ? | HIGH | Video recommendations |
| `lib/utils/firebasepath.dart` | 120 | HIGH | Collection/path constants |

### All Files Using Firestore (34 files)
```
lib/widgets/search_filters_widget.dart
lib/core/services/report_repoistory.dart
lib/core/services/firestoreservice.dart
lib/core/services/video_query_helper.dart
lib/core/services/recommendation_service.dart
lib/core/services/notification_service.dart
lib/utils/firebasepath.dart
lib/core/model/report.dart
lib/core/model/video.dart
lib/core/model/ad_model.dart
lib/core/model/admin.dart
lib/core/model/channel.dart
lib/core/model/user.dart
lib/core/model/video_watch_info.dart
lib/core/model/category.dart
lib/core/model/comment.dart
lib/core/viewmodels/carousel_slider_view_model.dart
lib/core/viewmodels/subscriptionmodel.dart
lib/core/viewmodels/homeviewmodel.dart
lib/core/viewmodels/report_view_model.dart
lib/core/viewmodels/categoryviewmodel.dart
lib/core/viewmodels/channelpagemodel.dart
lib/core/viewmodels/users_account_list_viewmodel.dart
lib/core/viewmodels/channel/channel_owner_view_model.dart
lib/core/viewmodels/channel/channel_viewmodel.dart
lib/core/viewmodels/comment/review_comment_list_view_model.dart
lib/core/viewmodels/channel/review_channel_list_view_model.dart
lib/screens/channel_owner/user_admin_control_screen.dart
lib/screens/explore/explore_screen.dart
lib/screens/explore/single_category_all_videos_screen.dart
+ 4 more test/script files
```

**Migration Strategy**: Create REST API equivalents in Laravel
- Replace Firestore queries with HTTP calls
- Implement pagination
- Add Redis caching
- Maintain Algolia for search

---

## Priority 3: Data Models (MEDIUM-HIGH IMPACT)

### Core Models with Firestore Dependencies
| Model | File | Firestore Fields | Migration Complexity |
|-------|------|-----------------|---------------------|
| AppUser | `lib/core/model/user.dart` | 124 lines | HIGH - subscriptions, watch history |
| Video | `lib/core/model/video.dart` | ~150 lines | HIGH - multiple relationships |
| Channel | `lib/core/model/channel.dart` | ~120 lines | HIGH - subscribers, videos |
| Comment | `lib/core/model/comment.dart` | ~80 lines | MEDIUM - reactions |
| Category | `lib/core/model/category.dart` | ~60 lines | LOW - simple structure |

**Migration Strategy**: 
- Keep Dart model classes
- Change from Firestore snapshots to JSON deserialization
- Update factory constructors

---

## Priority 4: Push Notifications (MEDIUM IMPACT)

### Files
| File | Lines | Migration Priority | Notes |
|------|-------|-------------------|-------|
| `lib/core/services/notification_service.dart` | 241 | MEDIUM | FCM token management |
| `lib/screens/auth/auth_widget.dart` | lines 52-56 | LOW | Admin topic subscription |

**Current System**:
- Stores FCM tokens in Firestore: `users/{uid}/tokens`
- Uses AwesomeNotifications for display
- Admin topic subscriptions

**Migration Strategy** (RECOMMENDED: Keep FCM):
1. Change token storage from Firestore to Laravel API
2. Laravel sends notifications via FCM REST API
3. Keep Flutter FCM code unchanged

**Alternative**: Migrate to OneSignal/Pusher (NOT recommended - adds complexity)

---

## Priority 5: Dynamic Links (LOW IMPACT - Can Keep)

### Files
| File | Lines | Migration Priority | Notes |
|------|-------|-------------------|-------|
| `lib/core/services/dynamic_link_service.dart` | 97 | LOW | Video sharing |
| `lib/testings/dynamic_links_testing/` | Test files | IGNORE | Testing only |
| `lib/screens/videoplayer/videoPlay.dart` | Uses service | LOW | Sharing feature |

**Current System**:
- Creates Firebase short links for video sharing
- Handles deep linking to videos
- Supports social preview meta tags

**Migration Options**:
1. **Keep Firebase Dynamic Links** (recommended for Phase 1)
2. Migrate to Universal/App Links later (Phase 2+)
3. Custom URL shortener with Laravel

---

## Priority 6: Crashlytics (OPTIONAL - Can Keep)

### Files
| File | Lines | Migration Priority | Notes |
|------|-------|-------------------|-------|
| `lib/main.dart` | line 65 | OPTIONAL | Error tracking |

**Current**: `FlutterError.onError = FirebaseCrashlytics.instance.recordFlutterFatalError;`

**Migration**: Can keep indefinitely - independent of other Firebase services

**Alternatives**: Sentry, Bugsnag

---

## Storage Analysis Result

### GOOD NEWS: No Firebase Storage!

**Current System**: AWS S3 + CloudFront CDN ✓

**Evidence**:
- `lib/utils/firebasepath.dart` has Firebase Storage code COMMENTED OUT
- All media uses `AWSPath` class with S3 URLs
- Videos: `s3://bucket/channelId/videos/videoId.mp4`
- Thumbnails: `s3://bucket/channelId/thumbnails/thumbId.png`
- Avatars: `s3://bucket/channelId/avatar/channelId.png`

**Migration Impact**: ZERO - No changes needed! ✓

---

## Laravel Panel Current State

### Files Already Using Firestore
| File | Purpose | Migration Priority |
|------|---------|-------------------|
| `app/Models/Base/FirebaseModel.php` | Base class for Firestore models | CRITICAL |
| `app/Models/Video.php` | Video model | HIGH |
| `app/Models/Channel.php` | Channel model | HIGH |
| `app/Models/User.php` | User model | HIGH |
| `app/Services/Api/FirestoreRestService.php` | REST client | HIGH |

### Files Using Traditional Database
| File | Purpose | Already Migrated |
|------|---------|-----------------|
| `app/Models/Category.php` | Categories | ✓ |
| `app/Models/Course.php` | Courses | ✓ |
| `app/Models/Episode.php` | Episodes | ✓ |
| `app/Models/Lecture.php` | Lectures | ✓ |
| `app/Models/NormalUser.php` | Course users | ✓ |

**Finding**: Laravel has DUAL architecture - some models use Firestore, some use MySQL

---

## Migration Phases Quick Reference

### Phase 1: Authentication (3 weeks)
**Impact**: Users can't log in if this fails
**Files**: 5 critical files
**Backend**: 7 Laravel API endpoints
**Risk**: HIGH

### Phase 2: Database & API (6 weeks)
**Impact**: App won't load data if this fails  
**Files**: 34+ files
**Backend**: 20+ Laravel endpoints, 6+ database tables
**Risk**: VERY HIGH

### Phase 3: Push Notifications (1 week)
**Impact**: No new video notifications
**Files**: 2 files
**Backend**: Token storage migration
**Risk**: LOW

### Phase 4: Testing & Cutover (2 weeks)
**Impact**: Full system switch
**Files**: All
**Risk**: MEDIUM (with proper parallel running)

---

## Testing Priority Matrix

| Feature | Test Users | Test Duration | Rollback Plan |
|---------|-----------|---------------|---------------|
| Authentication | 10 beta users | 3 days | Keep Firebase parallel |
| Home Feed | 20 beta users | 1 week | Feature flag switch |
| Video Upload | 5 channel owners | 3 days | Dual write system |
| Comments | 15 active users | 3 days | Read from both sources |
| Full System | 100 beta users | 2 weeks | Complete rollback ready |

---

## Dependencies to Change

### Remove from pubspec.yaml
```yaml
firebase_auth: ^5.3.1          # Remove in Phase 1
firebase_core: ^3.6.0          # Remove in Phase 1
cloud_firestore: ^5.4.4        # Remove in Phase 2
firebase_dynamic_links: ^6.0.8 # Remove in Phase 3 (optional)
```

### Keep (Optional)
```yaml
firebase_messaging: any        # Can keep - works with Laravel backend
firebase_crashlytics: ^4.1.3   # Can keep - independent service
```

### Add
```yaml
flutter_secure_storage: ^9.0.0 # For secure JWT storage
```

---

## SQL Schema Quick Reference

See **FIREBASE_MIGRATION_ANALYSIS.md** Section 2 for complete SQL schemas including:

- `users` table
- `user_subscriptions` table  
- `user_watch_history` table
- `videos` table (with indexes)
- `channels` table
- `channel_subscribers` table
- `comments` table
- `comment_reactions` table
- `categories` table
- `admin_settings` table
- `ads` table
- `device_tokens` table

---

## Cost Impact Summary

### Current (Firebase)
- Firestore reads/writes: ~$X/month (varies with usage)
- Auth: FREE (< 10k MAU)
- FCM: FREE
- Dynamic Links: FREE
- Crashlytics: FREE
- AWS S3: $Y/month (unchanged)

### Post-Migration (Laravel)
- Firestore: $0 (removed)
- MySQL/PostgreSQL: Included in server cost
- Server costs: +$Z/month (need proper sizing)
- FCM: FREE (can keep)
- Crashlytics: FREE (can keep)
- AWS S3: $Y/month (unchanged)

**Net Change**: Depends on current Firestore usage vs new server costs

---

## Command Reference

### Data Migration Commands
```bash
# Export Firestore data
php artisan firebase:export-users
php artisan firebase:export-videos  
php artisan firebase:export-channels
php artisan firebase:export-comments

# Import to Laravel DB
php artisan migrate:firestore-users
php artisan migrate:firestore-videos
php artisan migrate:firestore-channels
php artisan migrate:firestore-comments

# Verify data
php artisan verify:migration --collection=users
php artisan verify:migration --collection=videos
```

### Development Testing
```bash
# Run parallel systems
API_VERSION=v1 # Firebase
API_VERSION=v2 # Laravel

# Feature flags
FEATURE_NEW_AUTH=true
FEATURE_NEW_DB=false
```

---

## Emergency Rollback Procedures

### Authentication Rollback
1. Change API base URL back to Firebase endpoints
2. Clear app cache/data
3. Users log in again with Firebase
4. Estimated time: 5 minutes

### Database Rollback  
1. Switch feature flags: `FEATURE_NEW_DB=false`
2. App queries Firebase again
3. Keep both databases synced during transition
4. Estimated time: 2 minutes

### Full System Rollback
1. Deploy previous app version from store
2. Switch API endpoints
3. Notify users via notification
4. Estimated time: 30 minutes - 2 hours

---

## Success Metrics

### Phase 1 Success Criteria
- [ ] All auth methods working (email, Google, Apple)
- [ ] Session persistence working
- [ ] 0 authentication errors in 24 hours
- [ ] Response time < 500ms

### Phase 2 Success Criteria
- [ ] All API endpoints responding
- [ ] Video feed loading < 2 seconds
- [ ] Search functioning correctly
- [ ] Zero data loss in migration
- [ ] 99.9% API uptime

### Phase 3 Success Criteria
- [ ] Notifications delivered within 30 seconds
- [ ] Token save rate 99%+
- [ ] Admin notifications working

### Phase 4 Success Criteria
- [ ] 100% users migrated
- [ ] Zero critical bugs
- [ ] Firebase costs eliminated
- [ ] Performance equal or better

---

## Key Contacts & Resources

- **Firebase Console**: [console.firebase.google.com](https://console.firebase.google.com)
- **AWS S3 Console**: [Already in use - no changes]
- **Laravel API Documentation**: [To be created]
- **Migration Scripts Repo**: [To be created]

---

## Next Immediate Actions

1. ✓ Complete analysis (DONE - see FIREBASE_MIGRATION_ANALYSIS.md)
2. [ ] Team review meeting - decide on approach
3. [ ] Choose: Full migration vs Hybrid (keep FCM/Crashlytics)
4. [ ] Set up Laravel development environment
5. [ ] Create API endpoint documentation
6. [ ] Write authentication API endpoints
7. [ ] Test authentication migration with 1 user
8. [ ] Expand to beta users

---

**Last Updated**: 2025-10-30
**Analysis Files**: 
- FIREBASE_MIGRATION_ANALYSIS.md (comprehensive 400+ line analysis)
- FIREBASE_MIGRATION_INDEX.md (this file - quick reference)
