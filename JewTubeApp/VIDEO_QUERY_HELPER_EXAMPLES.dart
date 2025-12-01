// Examples showing VideoQueryHelper usage vs existing code
// Both approaches work side-by-side without breaking anything

import 'package:cloud_firestore/cloud_firestore.dart';
import 'package:jewtubefiestore/core/services/video_query_helper.dart';
import 'package:jewtubefiestore/core/services/shared_pref_service.dart';
import 'package:jewtubefiestore/utils/firebasepath.dart';

// ============================================================================
// EXAMPLE 1: Simple query - Both approaches work
// ============================================================================

// Existing code - STILL WORKS, NO CHANGES NEEDED
Query existingApproach1() {
  return FirebasePath.allVideosC;
}

// Optional new approach - USE IF YOU WANT
Query newApproach1() {
  return VideoQueryHelper.buildBaseQuery();
}

// ============================================================================
// EXAMPLE 2: Query with isPublic filter
// ============================================================================

// Existing code - STILL WORKS
Query existingApproach2() {
  return FirebasePath.allVideosC
      .where('isPublic', isEqualTo: true)
      .orderBy('uploadTime', descending: true);
}

// Optional new approach
Query newApproach2() {
  return VideoQueryHelper.buildBaseQuery(
    includePublicFilter: true,
    orderBy: 'uploadTime',
    descending: true,
  );
}

// ============================================================================
// EXAMPLE 3: Category query with language filter
// ============================================================================

// Existing code - STILL WORKS
Query existingApproach3(String categoryName) {
  Query baseQuery = FirebasePath.allVideosC
      .where('isPublic', isEqualTo: true)
      .where('category', isEqualTo: categoryName);

  final selectedLanguages = SharedPreferencesService.instance.languageFilter;
  if (selectedLanguages.isNotEmpty && !selectedLanguages.contains('All')) {
    final languages = selectedLanguages.length > 10
        ? selectedLanguages.sublist(0, 10)
        : selectedLanguages;
    baseQuery = baseQuery.where('language', whereIn: languages);
  }

  return baseQuery.orderBy('uploadTime', descending: true);
}

// Optional new approach
Query newApproach3(String categoryName) {
  return VideoQueryHelper.buildCategoryQuery(
    category: categoryName,
    includePublicFilter: true,
    includeLanguageFilter: true,
    orderBy: 'uploadTime',
    descending: true,
  );
}

// ============================================================================
// EXAMPLE 4: Channel videos
// ============================================================================

// Existing code - STILL WORKS
Query existingApproach4(String channelId) {
  return FirebasePath.allVideosC
      .where('isPublic', isEqualTo: true)
      .where('channelID', isEqualTo: channelId)
      .orderBy('uploadTime', descending: true);
}

// Optional new approach
Query newApproach4(String channelId) {
  return VideoQueryHelper.buildChannelQuery(
    channelId: channelId,
    includePublicFilter: true,
    orderBy: 'uploadTime',
    descending: true,
  );
}

// ============================================================================
// EXAMPLE 5: Recent/Popular videos
// ============================================================================

// Existing code - STILL WORKS
Query existingApproach5(String videosType) {
  final sortField = videosType == 'popular' ? 'views' : 'uploadTime';
  return FirebasePath.allVideosC
      .where('isPublic', isEqualTo: true)
      .orderBy(sortField, descending: true);
}

// Optional new approach
Query newApproach5(String videosType) {
  return VideoQueryHelper.buildByTypeQuery(
    videosType: videosType,
    includePublicFilter: true,
  );
}

// ============================================================================
// EXAMPLE 6: Mixed approach - Some screens use helper, others don't
// ============================================================================

class ExampleScreen {
  // Screen A: Keep using existing code
  void loadVideosOldWay() {
    Query query = FirebasePath.allVideosC
        .where('isPublic', isEqualTo: true)
        .orderBy('uploadTime', descending: true);

    // Use query as before...
  }

  // Screen B: Migrate to helper
  void loadVideosNewWay() {
    Query query = VideoQueryHelper.buildBaseQuery(
      includePublicFilter: true,
      orderBy: 'uploadTime',
      descending: true,
    );

    // Use query exactly the same way...
  }

  // Both screens work perfectly! No breaking changes!
}

// ============================================================================
// EXAMPLE 7: Gradual migration - Start with one method
// ============================================================================

class GradualMigrationExample {
  // Keep existing query methods unchanged
  Query getPublicVideos() {
    return FirebasePath.allVideosC.where('isPublic', isEqualTo: true);
  }

  Query getCategoryVideos(String category) {
    return FirebasePath.allVideosC
        .where('isPublic', isEqualTo: true)
        .where('category', isEqualTo: category);
  }

  // Add one new method using the helper
  Query getRecentVideos() {
    return VideoQueryHelper.buildBaseQuery(
      includePublicFilter: true,
      includeLanguageFilter: true,
      orderBy: 'uploadTime',
      descending: true,
    );
  }

  // Migrate others gradually as needed
  // No rush! Both approaches coexist peacefully
}

// ============================================================================
// EXAMPLE 8: Custom requirements - Helper is flexible
// ============================================================================

class CustomRequirementsExample {
  // If you need something specific, you can still do it!
  Query customQuery() {
    // Start with helper for base query
    Query query = VideoQueryHelper.buildBaseQuery(
      includePublicFilter: true,
    );

    // Add your custom filters
    query = query.where('duration', isGreaterThan: 300);
    query = query.where('views', isGreaterThan: 1000);

    // Add custom ordering
    query = query.orderBy('views', descending: true);
    query = query.limit(50);

    return query;
  }

  // Helper doesn't limit you - it enhances your options!
}

// ============================================================================
// EXAMPLE 9: Testing - Both produce identical queries
// ============================================================================

void demonstrateIdenticalQueries() {
  // These two queries are IDENTICAL
  Query old = FirebasePath.allVideosC
      .where('isPublic', isEqualTo: true)
      .orderBy('uploadTime', descending: true);

  Query new_ = VideoQueryHelper.buildBaseQuery(
    includePublicFilter: true,
    orderBy: 'uploadTime',
    descending: true,
  );

  // They will return the exact same results!
  // Same Firestore query, same performance, same everything
}

// ============================================================================
// KEY TAKEAWAYS
// ============================================================================

/*
✅ BOTH APPROACHES WORK
✅ NO BREAKING CHANGES
✅ EXISTING CODE CONTINUES AS-IS
✅ NEW CODE CAN USE HELPER
✅ MIGRATE GRADUALLY OR NOT AT ALL
✅ SCREENS MAINTAIN THEIR OWN LOGIC
✅ HELPER IS OPTIONAL, NOT REQUIRED

The helper provides consistency WITHOUT forcing changes!
*/
