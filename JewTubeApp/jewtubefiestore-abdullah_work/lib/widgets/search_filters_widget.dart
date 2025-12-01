import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/category.dart';

class SearchFilter {
  final String label;
  final String value;
  final FilterType type;
  final IconData? icon;
  
  SearchFilter({
    required this.label,
    required this.value,
    required this.type,
    this.icon,
  });
}

enum FilterType {
  category,
  duration,
  language,
  uploadTime,
}

class SearchFiltersWidget extends StatefulWidget {
  final Function(Map<FilterType, List<String>>) onFiltersChanged;
  final VoidCallback? onClearFilters;
  
  const SearchFiltersWidget({
    Key? key,
    required this.onFiltersChanged,
    this.onClearFilters,
  }) : super(key: key);

  @override
  _SearchFiltersWidgetState createState() => _SearchFiltersWidgetState();
}

class _SearchFiltersWidgetState extends State<SearchFiltersWidget> {
  Map<FilterType, List<String>> selectedFilters = {};
  List<SearchFilter> categoryFilters = [];
  bool isLoadingCategories = true;
  
  @override
  void initState() {
    super.initState();
    _loadCategoriesFromFirebase();
  }
  
  Future<void> _loadCategoriesFromFirebase() async {
    try {
      // TODO: Load categories from API instead of Firestore
      // final categories = await locator<ICategoryRepository>().getCategories();
      // For now, use empty list and fallback to default categories

      setState(() {
        categoryFilters = [];
        // Will use default categories below
        
        // Add default categories if Firebase is empty
        if (categoryFilters.isEmpty) {
          categoryFilters = _getDefaultCategories();
        }
        
        isLoadingCategories = false;
      });
    } catch (e) {
      debugPrint('Error loading categories: $e');
      setState(() {
        categoryFilters = _getDefaultCategories();
        isLoadingCategories = false;
      });
    }
  }
  
  List<SearchFilter> _getDefaultCategories() {
    return [
      SearchFilter(label: 'Daily Dose', value: 'Daily Dose', type: FilterType.category, icon: Icons.assignment),
      SearchFilter(label: 'Torah Classes', value: 'Torah Classes', type: FilterType.category, icon: Icons.local_florist),
      SearchFilter(label: 'Movies', value: 'Movies', type: FilterType.category, icon: Icons.movie_filter),
      SearchFilter(label: 'Music', value: 'Music', type: FilterType.category, icon: Icons.music_note),
    ];
  }
  
  IconData _getCategoryIcon(String categoryName) {
    final lowerName = categoryName.toLowerCase();
    if (lowerName.contains('torah') || lowerName.contains('study')) return Icons.menu_book;
    if (lowerName.contains('music')) return Icons.music_note;
    if (lowerName.contains('movie') || lowerName.contains('film')) return Icons.movie_filter;
    if (lowerName.contains('daily')) return Icons.assignment;
    if (lowerName.contains('pray') || lowerName.contains('tefill')) return Icons.favorite;
    if (lowerName.contains('cook') || lowerName.contains('recipe')) return Icons.restaurant;
    if (lowerName.contains('kids') || lowerName.contains('child')) return Icons.child_care;
    if (lowerName.contains('news')) return Icons.newspaper;
    if (lowerName.contains('holiday') || lowerName.contains('chag')) return Icons.celebration;
    if (lowerName.contains('history')) return Icons.history;
    return Icons.video_library; // Default icon
  }
  
  final List<SearchFilter> durationFilters = [
    SearchFilter(label: '< 5 min', value: 'short', type: FilterType.duration, icon: Icons.timer),
    SearchFilter(label: '5-20 min', value: 'medium', type: FilterType.duration, icon: Icons.timer),
    SearchFilter(label: '20-60 min', value: 'long', type: FilterType.duration, icon: Icons.timer),
    SearchFilter(label: '> 60 min', value: 'very_long', type: FilterType.duration, icon: Icons.timer),
  ];
  
  final List<SearchFilter> languageFilters = [
    SearchFilter(label: 'English', value: 'English', type: FilterType.language, icon: Icons.language),
    SearchFilter(label: 'Hebrew', value: 'Hebrew', type: FilterType.language, icon: Icons.language),
    SearchFilter(label: 'Spanish', value: 'Spanish', type: FilterType.language, icon: Icons.language),
  ];
  
  final List<SearchFilter> uploadTimeFilters = [
    SearchFilter(label: 'Today', value: 'today', type: FilterType.uploadTime, icon: Icons.today),
    SearchFilter(label: 'This Week', value: 'week', type: FilterType.uploadTime, icon: Icons.date_range),
    SearchFilter(label: 'This Month', value: 'month', type: FilterType.uploadTime, icon: Icons.calendar_month),
    SearchFilter(label: 'This Year', value: 'year', type: FilterType.uploadTime, icon: Icons.calendar_today),
  ];

  void _toggleFilter(SearchFilter filter) {
    setState(() {
      if (!selectedFilters.containsKey(filter.type)) {
        selectedFilters[filter.type] = [];
      }
      
      if (selectedFilters[filter.type]!.contains(filter.value)) {
        selectedFilters[filter.type]!.remove(filter.value);
        if (selectedFilters[filter.type]!.isEmpty) {
          selectedFilters.remove(filter.type);
        }
      } else {
        // For duration and upload time, only allow one selection
        if (filter.type == FilterType.duration || filter.type == FilterType.uploadTime) {
          selectedFilters[filter.type] = [filter.value];
        } else {
          selectedFilters[filter.type]!.add(filter.value);
        }
      }
    });
    
    // Track filter click for Algolia Insights (import the service first)
    debugPrint('========== FILTER TOGGLE ==========');
    debugPrint('Filter type: ${filter.type}');
    debugPrint('Filter value: ${filter.value}');
    debugPrint('Selected filters after toggle: $selectedFilters');
    debugPrint('====================================');
    
    widget.onFiltersChanged(selectedFilters);
  }
  
  void _clearAllFilters() {
    setState(() {
      selectedFilters.clear();
    });
    widget.onFiltersChanged(selectedFilters);
    widget.onClearFilters?.call();
  }
  
  bool _isFilterSelected(SearchFilter filter) {
    return selectedFilters[filter.type]?.contains(filter.value) ?? false;
  }

  @override
  Widget build(BuildContext context) {
    final hasActiveFilters = selectedFilters.isNotEmpty;
    
    return Container(
      height: 180,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          // Header with clear button
          if (hasActiveFilters)
            Padding(
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Text(
                    'Active Filters',
                    style: TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 14,
                    ),
                  ),
                  TextButton.icon(
                    onPressed: _clearAllFilters,
                    icon: Icon(Icons.clear, size: 16),
                    label: Text('Clear All'),
                    style: TextButton.styleFrom(
                      padding: EdgeInsets.symmetric(horizontal: 8),
                    ),
                  ),
                ],
              ),
            ),
          
          // Filter sections
          Expanded(
            child: SingleChildScrollView(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // Category filters
                  _buildFilterSection(
                    'Categories', 
                    categoryFilters,
                    isLoading: isLoadingCategories,
                  ),
                  
                  // Duration filters
                  _buildFilterSection('Duration', durationFilters),
                  
                  // Language filters
                  _buildFilterSection('Language', languageFilters),
                  
                  // Upload time filters (temporarily disabled until re-index)
                  // TODO: Enable after uploadTimestamp field is added to all videos
                  // _buildFilterSection('Upload Time', uploadTimeFilters),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
  
  Widget _buildFilterSection(String title, List<SearchFilter> filters, {bool isLoading = false}) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Padding(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 4),
          child: Text(
            title,
            style: TextStyle(
              fontSize: 12,
              fontWeight: FontWeight.w600,
              color: Colors.grey[600],
            ),
          ),
        ),
        Container(
          height: 36,
          child: isLoading
              ? Center(
                  child: SizedBox(
                    height: 20,
                    width: 20,
                    child: CircularProgressIndicator(
                      strokeWidth: 2,
                      valueColor: AlwaysStoppedAnimation<Color>(
                        Theme.of(context).primaryColor,
                      ),
                    ),
                  ),
                )
              : filters.isEmpty
                  ? Center(
                      child: Text(
                        'No $title available',
                        style: TextStyle(
                          fontSize: 12,
                          color: Colors.grey[500],
                        ),
                      ),
                    )
                  : ListView.builder(
                      scrollDirection: Axis.horizontal,
                      padding: EdgeInsets.symmetric(horizontal: 12),
                      itemCount: filters.length,
                      itemBuilder: (context, index) {
                        final filter = filters[index];
                        final isSelected = _isFilterSelected(filter);
                        
                        return Padding(
                padding: const EdgeInsets.symmetric(horizontal: 4),
                child: FilterChip(
                  label: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      if (filter.icon != null) ...[
                        Icon(
                          filter.icon,
                          size: 16,
                          color: isSelected 
                              ? Theme.of(context).primaryColor
                              : Colors.grey[600],
                        ),
                        SizedBox(width: 4),
                      ],
                      Text(
                        filter.label,
                        style: TextStyle(
                          fontSize: 13,
                          color: isSelected 
                              ? Theme.of(context).primaryColor
                              : Colors.grey[700],
                        ),
                      ),
                    ],
                  ),
                  selected: isSelected,
                  onSelected: (_) => _toggleFilter(filter),
                  selectedColor: Theme.of(context).primaryColor.withAlpha((0.15 * 255).round()),
                  backgroundColor: Colors.grey[200],
                  checkmarkColor: Theme.of(context).primaryColor,
                  padding: EdgeInsets.symmetric(horizontal: 8, vertical: 0),
                  materialTapTargetSize: MaterialTapTargetSize.shrinkWrap,
                ),
              );
            },
          ),
        ),
      ],
    );
  }
}