import 'dart:convert';
import 'package:http/http.dart' as http;
import 'package:firebase_auth/firebase_auth.dart';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';
import 'package:jewtubefirestore/utils/config/app_config.dart';

class AlgoliaInsightsService {
  // Your Algolia credentials
  static const String APP_ID = '8VY198OYNW'; // Your Algolia App ID
  static const String API_KEY = '2bbb583c6beca229053f5f9a5f287864'; // Your search API key
  static String get INSIGHTS_API_URL => AppConfig.algoliaInsightsApiUrl;
  
  // Generate or get user token (persistent across sessions)
  static Future<String> getUserToken() async {
    final user = FirebaseAuth.instance.currentUser;
    if (user != null) {
      return 'user_${user.uid}';
    }
    
    // For anonymous users, create/get a persistent token
    final prefs = await SharedPreferences.getInstance();
    String? anonymousToken = prefs.getString('algolia_user_token');
    
    if (anonymousToken == null) {
      anonymousToken = 'anon_${DateTime.now().millisecondsSinceEpoch}';
      await prefs.setString('algolia_user_token', anonymousToken);
    }
    
    return anonymousToken;
  }
  
  // Send events to Algolia Insights API
  static Future<void> sendEvents(List<Map<String, dynamic>> events) async {
    try {
      debugPrint('📤 Preparing to send events to Algolia Insights...');
      final userToken = await getUserToken();
      debugPrint('  User token: $userToken');
      
      // Add userToken to each event
      final eventsWithUser = events.map((event) {
        return {
          ...event,
          'userToken': userToken,
        };
      }).toList();
      
      final requestBody = jsonEncode({
        'events': eventsWithUser,
      });
      
      debugPrint('  Request URL: $INSIGHTS_API_URL');
      debugPrint('  App ID: $APP_ID');
      debugPrint('  Request body: $requestBody');
      
      final response = await http.post(
        Uri.parse(INSIGHTS_API_URL),
        headers: {
          'X-Algolia-Application-Id': APP_ID,
          'X-Algolia-API-Key': API_KEY,
          'Content-Type': 'application/json',
        },
        body: requestBody,
      ).timeout(
        const Duration(seconds: 5),
        onTimeout: () {
          debugPrint('⏱️ Request timeout after 5 seconds');
          throw Exception('Request timeout');
        },
      );
      
      debugPrint('  Response status: ${response.statusCode}');
      debugPrint('  Response body: ${response.body}');
      
      if (response.statusCode == 200 || response.statusCode == 201) {
        debugPrint('✅ Insights events sent successfully!');
      } else {
        debugPrint('❌ Insights API error: ${response.statusCode}');
        debugPrint('   Error details: ${response.body}');
      }
    } catch (e, stackTrace) {
      debugPrint('❌ Error sending insights: $e');
      debugPrint('   Stack trace: $stackTrace');
    }
  }
  
  // Track when user clicks a search result
  static Future<void> trackSearchClick({
    required String indexName,
    required String objectID,
    required int position,
    required String queryID,
  }) async {
    debugPrint('📊 AlgoliaInsightsService.trackSearchClick called');
    debugPrint('  Index: $indexName');
    debugPrint('  ObjectID: $objectID');
    debugPrint('  Position: $position');
    debugPrint('  QueryID: $queryID');
    
    final event = {
      'eventType': 'click',
      'eventName': 'Search Result Clicked',
      'index': indexName,
      'objectIDs': [objectID],
      'positions': [position],
      'queryID': queryID,
      'timestamp': DateTime.now().millisecondsSinceEpoch,
    };
    
    await sendEvents([event]);
    debugPrint('📊 Click event sent to Algolia Insights API');
  }

  // Track when user watches a video (conversion)
  static Future<void> trackVideoWatch({
    required String indexName,
    required String objectID,
    String? queryID,
  }) async {
    final event = {
      'eventType': 'conversion',
      'eventName': 'Video Watched',
      'index': indexName,
      'objectIDs': [objectID],
      if (queryID != null) 'queryID': queryID,
      'timestamp': DateTime.now().millisecondsSinceEpoch,
    };
    
    await sendEvents([event]);
    debugPrint('📊 Tracked video watch: $objectID');
  }
  
  // Track view events (when search results are displayed)
  static Future<void> trackSearchView({
    required String indexName,
    required List<String> objectIDs,
    required String queryID,
  }) async {
    if (objectIDs.isEmpty) return;
    
    final event = {
      'eventType': 'view',
      'eventName': 'Search Results Viewed',
      'index': indexName,
      'objectIDs': objectIDs.take(20).toList(), // Max 20 for view events
      'queryID': queryID,
      'timestamp': DateTime.now().millisecondsSinceEpoch,
    };
    
    await sendEvents([event]);
    debugPrint('📊 Tracked view of ${objectIDs.length} results');
  }
  
  // Track filter clicks
  static Future<void> trackFilterClick({
    required String indexName,
    required String filterType,
    required String filterValue,
  }) async {
    final event = {
      'eventType': 'click',
      'eventName': 'Filter Applied',
      'index': indexName,
      'filters': ['$filterType:$filterValue'],
      'timestamp': DateTime.now().millisecondsSinceEpoch,
    };
    
    await sendEvents([event]);
    debugPrint('📊 Tracked filter: $filterType = $filterValue');
  }
}