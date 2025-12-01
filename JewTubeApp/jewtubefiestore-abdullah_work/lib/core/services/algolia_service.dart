import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/services/algolia_insights_service.dart';

class AlgoliaService {
  // Setup Hebrew/Yiddish synonyms for better search
  static Future<void> setupJewishSynonyms() async {
    try {
      // Common Jewish term synonyms
      // Note: These synonyms need to be configured in the Algolia Dashboard
      // This list is provided as a reference for what should be added
      final synonymsList = [
        {
          'objectID': 'shabbat_synonyms',
          'type': 'synonym',
          'synonyms': ['shabbat', 'shabbos', 'sabbath', 'שבת', 'shabbes']
        },
        {
          'objectID': 'torah_synonyms',
          'type': 'synonym',
          'synonyms': ['torah', 'תורה', 'chumash', 'five books', 'pentateuch', 'תורת משה']
        },
        {
          'objectID': 'prayer_synonyms',
          'type': 'synonym',
          'synonyms': ['tefillah', 'prayer', 'תפילה', 'davening', 'praying', 'tefilah']
        },
        {
          'objectID': 'chanukah_synonyms',
          'type': 'synonym',
          'synonyms': ['chanukah', 'hanukkah', 'chanuka', 'חנוכה', 'hanukah', 'festival of lights']
        },
        {
          'objectID': 'pesach_synonyms',
          'type': 'synonym',
          'synonyms': ['pesach', 'passover', 'פסח', 'pesah', 'chag hamatzot']
        },
        {
          'objectID': 'rosh_hashanah_synonyms',
          'type': 'synonym',
          'synonyms': ['rosh hashanah', 'rosh hashana', 'ראש השנה', 'new year', 'yom teruah']
        },
        {
          'objectID': 'yom_kippur_synonyms',
          'type': 'synonym',
          'synonyms': ['yom kippur', 'יום כיפור', 'day of atonement', 'yom hakippurim']
        },
        {
          'objectID': 'sukkot_synonyms',
          'type': 'synonym',
          'synonyms': ['sukkot', 'sukkos', 'סוכות', 'feast of tabernacles', 'chag hasukkot']
        },
        {
          'objectID': 'talmud_synonyms',
          'type': 'synonym',
          'synonyms': ['talmud', 'תלמוד', 'gemara', 'גמרא', 'shas', 'ש״ס']
        },
        {
          'objectID': 'halacha_synonyms',
          'type': 'synonym',
          'synonyms': ['halacha', 'halachah', 'הלכה', 'jewish law', 'din', 'דין']
        },
        {
          'objectID': 'rabbi_synonyms',
          'type': 'synonym',
          'synonyms': ['rabbi', 'rav', 'רב', 'רבי', 'rebbe', 'רבה']
        },
        {
          'objectID': 'synagogue_synonyms',
          'type': 'synonym',
          'synonyms': ['synagogue', 'shul', 'בית כנסת', 'beit knesset', 'temple', 'בית מדרש']
        },
        {
          'objectID': 'kosher_synonyms',
          'type': 'synonym',
          'synonyms': ['kosher', 'כשר', 'kasher', 'kashrut', 'כשרות']
        },
        {
          'objectID': 'mitzvah_synonyms',
          'type': 'synonym',
          'synonyms': ['mitzvah', 'מצווה', 'mitzvot', 'מצוות', 'commandment', 'good deed']
        },
        {
          'objectID': 'shema_synonyms',
          'type': 'synonym',
          'synonyms': ['shema', 'שמע', "sh'ma", 'shema yisrael', 'שמע ישראל']
        },
        // One-way synonyms for common misspellings
        {
          'objectID': 'daf_yomi_oneway',
          'type': 'oneWaySynonym',
          'input': 'daf yomi',
          'synonyms': ['daily talmud', 'daily page', 'דף יומי', 'daily daf']
        },
        {
          'objectID': 'parsha_oneway',
          'type': 'oneWaySynonym',
          'input': 'parsha',
          'synonyms': ['torah portion', 'weekly portion', 'פרשה', 'parashah', 'sedra']
        },
        {
          'objectID': 'minyan_oneway',
          'type': 'oneWaySynonym',
          'input': 'minyan',
          'synonyms': ['prayer quorum', 'מניין', 'minion', '10 men']
        }
      ];
      
      // Note: This would need to be done via Algolia Dashboard or API with proper authentication
      // For now, we'll store these for reference
      debugPrint('Jewish synonyms reference loaded - configure in Algolia Dashboard');
      debugPrint('Total synonyms to configure: ${synonymsList.length}');
      
    } catch (e) {
      debugPrint('Error setting up synonyms: $e');
    }
  }
  
  // Track search clicks for AI learning
  static Future<void> trackSearchClick({
    required String query,
    required String objectID,
    required int position,
    String? queryID,
  }) async {
    try {
      debugPrint('📊 Tracking search click...');
      debugPrint('Query: "$query", Video: $objectID, Position: $position');
      
      // Send click event to Algolia Insights for Re-Ranking and Personalization
      await AlgoliaInsightsService.trackSearchClick(
        indexName: 'all_videos',
        objectID: objectID,
        position: position,
        queryID: queryID ?? query.hashCode.toString(),
      );
      
      debugPrint('✅ Search click tracked successfully!');
      
    } catch (e) {
      debugPrint('❌ Error tracking search click: $e');
    }
  }
  
  // Track search queries for analytics
  static void trackSearchQuery({
    required String query,
    required int numberOfResults,
  }) {
    try {
      final userId = FirebaseAuth.instance.currentUser?.uid ?? 'anonymous';
      
      // This data structure represents what should be sent to Algolia Analytics API
      debugPrint('Search query tracked: "$query" with $numberOfResults results');
      debugPrint('User: $userId');
      
    } catch (e) {
      debugPrint('Error tracking search query: $e');
    }
  }
  
  // Track conversion events (video watch)
  static Future<void> trackVideoWatch({
    required String objectID,
    required String source,
    String? queryID,
  }) async {
    try {
      // Send conversion event to Algolia Insights
      await AlgoliaInsightsService.trackVideoWatch(
        indexName: 'all_videos',
        objectID: objectID,
        queryID: queryID,
      );
      
      debugPrint('Video watch tracked: $objectID from $source');
      
    } catch (e) {
      debugPrint('Error tracking video watch: $e');
    }
  }
  
  // Get contextual rules based on Jewish calendar and time
  static List<String> getContextualRules() {
    final now = DateTime.now();
    final rules = <String>[];
    
    // Day of week context
    if (now.weekday == DateTime.friday && now.hour >= 12) {
      rules.add('friday_afternoon'); // Shabbat preparation time
    }
    if (now.weekday == DateTime.saturday) {
      rules.add('shabbat_day');
    }
    if (now.weekday == DateTime.sunday && now.hour < 12) {
      rules.add('sunday_morning'); // Common learning time
    }
    
    // Time of day context
    if (now.hour >= 5 && now.hour < 7) {
      rules.add('morning_prayers');
    }
    if (now.hour >= 18 && now.hour < 20) {
      rules.add('evening_prayers');
    }
    
    // Month-based context (would need Hebrew calendar integration)
    switch (now.month) {
      case 3:
      case 4:
        rules.add('pesach_season');
        break;
      case 9:
        rules.add('high_holidays');
        break;
      case 12:
        rules.add('chanukah_season');
        break;
    }
    
    return rules;
  }
  
  // Check if current time is Shabbat
  static bool isShabbatTime() {
    final now = DateTime.now();
    // Simplified check - would need proper sunset times by location
    return (now.weekday == DateTime.friday && now.hour >= 18) ||
           (now.weekday == DateTime.saturday && now.hour < 20);
  }
  
  // Initialize Algolia service
  static Future<void> initialize() async {
    await setupJewishSynonyms();
    debugPrint('Algolia service initialized with Jewish context');
  }
}