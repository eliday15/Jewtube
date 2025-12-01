import 'dart:convert';
import 'package:flutter/material.dart';
import 'package:shared_preferences/shared_preferences.dart';

class SearchHistoryItem {
  final String query;
  final DateTime timestamp;
  final int resultCount;

  SearchHistoryItem({
    required this.query,
    required this.timestamp,
    this.resultCount = 0,
  });

  Map<String, dynamic> toJson() => {
    'query': query,
    'timestamp': timestamp.toIso8601String(),
    'resultCount': resultCount,
  };

  factory SearchHistoryItem.fromJson(Map<String, dynamic> json) {
    return SearchHistoryItem(
      query: json['query'],
      timestamp: DateTime.parse(json['timestamp']),
      resultCount: json['resultCount'] ?? 0,
    );
  }
}

class SearchHistoryService extends ChangeNotifier {
  static const String _historyKey = 'search_history';
  static const int _maxHistoryItems = 20;
  
  List<SearchHistoryItem> _searchHistory = [];
  bool _isLoading = false;
  
  List<SearchHistoryItem> get searchHistory => _searchHistory;
  bool get isLoading => _isLoading;
  
  // Initialize and load history from storage
  Future<void> init() async {
    await loadHistory();
  }
  
  // Load search history from SharedPreferences
  Future<void> loadHistory() async {
    _isLoading = true;
    notifyListeners();
    
    try {
      final prefs = await SharedPreferences.getInstance();
      final historyJson = prefs.getString(_historyKey);
      
      if (historyJson != null) {
        final List<dynamic> decoded = json.decode(historyJson);
        _searchHistory = decoded
            .map((item) => SearchHistoryItem.fromJson(item))
            .toList();
        
        // Sort by timestamp (most recent first)
        _searchHistory.sort((a, b) => b.timestamp.compareTo(a.timestamp));
      }
    } catch (e) {
      debugPrint('Error loading search history: $e');
      _searchHistory = [];
    }
    
    _isLoading = false;
    notifyListeners();
  }
  
  // Add a new search to history
  Future<void> addSearch(String query, {int resultCount = 0}) async {
    if (query.trim().isEmpty) return;
    
    // Remove duplicate if exists
    _searchHistory.removeWhere((item) => 
        item.query.toLowerCase() == query.toLowerCase());
    
    // Add new search at the beginning
    _searchHistory.insert(0, SearchHistoryItem(
      query: query,
      timestamp: DateTime.now(),
      resultCount: resultCount,
    ));
    
    // Keep only the most recent items
    if (_searchHistory.length > _maxHistoryItems) {
      _searchHistory = _searchHistory.take(_maxHistoryItems).toList();
    }
    
    // Save to storage
    await _saveHistory();
    notifyListeners();
  }
  
  // Remove a specific search from history
  Future<void> removeSearch(String query) async {
    _searchHistory.removeWhere((item) => item.query == query);
    await _saveHistory();
    notifyListeners();
  }
  
  // Clear all search history
  Future<void> clearHistory() async {
    _searchHistory.clear();
    
    final prefs = await SharedPreferences.getInstance();
    await prefs.remove(_historyKey);
    
    notifyListeners();
  }
  
  // Save history to SharedPreferences
  Future<void> _saveHistory() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final historyJson = json.encode(
        _searchHistory.map((item) => item.toJson()).toList()
      );
      await prefs.setString(_historyKey, historyJson);
    } catch (e) {
      debugPrint('Error saving search history: $e');
    }
  }
  
  // Get search suggestions based on history
  List<String> getSuggestions(String query) {
    if (query.isEmpty) {
      return _searchHistory
          .take(5)
          .map((item) => item.query)
          .toList();
    }
    
    final lowerQuery = query.toLowerCase();
    return _searchHistory
        .where((item) => item.query.toLowerCase().contains(lowerQuery))
        .take(5)
        .map((item) => item.query)
        .toList();
  }
  
  // Get recent searches (for display)
  List<SearchHistoryItem> getRecentSearches({int limit = 10}) {
    return _searchHistory.take(limit).toList();
  }
  
  // Check if a query exists in history
  bool hasSearched(String query) {
    return _searchHistory.any((item) => 
        item.query.toLowerCase() == query.toLowerCase());
  }
}