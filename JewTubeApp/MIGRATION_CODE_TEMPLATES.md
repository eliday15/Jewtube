# Migration Code Templates

Copy-paste ready templates for common migration scenarios.

---

## Template 1: Complete Repository Interface

```dart
// File: lib/core/repositories/i_[entity]_repository.dart
import '../model/[entity].dart';
import '../services/api_service.dart';

/// Interface for [entity] data operations
abstract class I[Entity]Repository {
  /// Get paginated [entity] list
  Future<PaginatedApiResponse<[Entity]>> get[Entities]({
    int page = 1,
    int perPage = 20,
  });

  /// Get [entity] by ID
  Future<[Entity]> get[Entity]ById(String id);

  /// Create new [entity]
  Future<[Entity]> create([Entity] [entity]);

  /// Update existing [entity]
  Future<[Entity]> update([Entity] [entity]);

  /// Delete [entity]
  Future<void> delete(String id);
}
```

---

## Template 2: Complete Repository Implementation

```dart
// File: lib/core/repositories/api_[entity]_repository.dart
import 'package:dio/dio.dart';
import '../model/[entity].dart';
import '../services/api_service.dart';
import 'i_[entity]_repository.dart';

class Api[Entity]Repository implements I[Entity]Repository {
  final ApiService _apiService;

  Api[Entity]Repository(this._apiService);

  @override
  Future<PaginatedApiResponse<[Entity]>> get[Entities]({
    int page = 1,
    int perPage = 20,
  }) async {
    try {
      final response = await _apiService.dio.get(
        '/[entities]',
        queryParameters: {
          'page': page,
          'per_page': perPage,
        },
      );

      return _apiService.handlePaginatedResponse(
        response,
        (json) => [Entity].fromApi(json),
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<[Entity]> get[Entity]ById(String id) async {
    try {
      final response = await _apiService.dio.get('/[entities]/$id');

      return _apiService.handleResponse(
        response,
        (json) => [Entity].fromApi(json),
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<[Entity]> create([Entity] [entity]) async {
    try {
      final response = await _apiService.dio.post(
        '/[entities]',
        data: [entity].toJson(),
      );

      return _apiService.handleResponse(
        response,
        (json) => [Entity].fromApi(json),
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<[Entity]> update([Entity] [entity]) async {
    try {
      final response = await _apiService.dio.put(
        '/[entities]/${[entity].id}',
        data: [entity].toJson(),
      );

      return _apiService.handleResponse(
        response,
        (json) => [Entity].fromApi(json),
      );
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  @override
  Future<void> delete(String id) async {
    try {
      await _apiService.dio.delete('/[entities]/$id');
    } on DioException catch (e) {
      throw _handleDioException(e);
    }
  }

  ApiException _handleDioException(DioException e) {
    if (e.response != null) {
      return ApiException(
        message: e.response?.data['message'] ?? e.message ?? 'Network error',
        errorCode: e.response?.statusCode.toString() ?? 'NETWORK_ERROR',
        statusCode: e.response?.statusCode ?? 0,
      );
    }

    return ApiException(
      message: e.message ?? 'Network error',
      errorCode: 'NETWORK_ERROR',
      statusCode: 0,
    );
  }
}
```

---

## Template 3: Complete ViewModel

```dart
// File: lib/core/viewmodels/[entity]_view_model.dart
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/model/[entity].dart';
import 'package:jewtubefirestore/core/repositories/i_[entity]_repository.dart';
import 'package:jewtubefirestore/core/services/api_service.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';
import 'package:jewtubefirestore/utils/methods.dart';

class [Entity]ViewModel extends BaseModel {
  // Dependency injection
  final I[Entity]Repository _[entity]Repository;

  [Entity]ViewModel(this._[entity]Repository);

  // State variables
  List<[Entity]> [entities]List = [];
  Set<String> loaded[Entity]Ids = {};
  bool isFetching = false;

  // Pagination
  int _currentPage = 1;
  bool _hasMoreData = true;
  String? _lastError;

  /// Load [entities] (initial load)
  Future<void> load[Entities]({
    bool clearCachedData = false,
    bool notifyState = true,
    required BuildContext context,
  }) async {
    if (notifyState) setState(ViewState.Busy);

    if (clearCachedData) {
      [entities]List.clear();
      loaded[Entity]Ids.clear();
      _currentPage = 1;
      _hasMoreData = true;
      _lastError = null;
    }

    try {
      final response = await _[entity]Repository.get[Entities](
        page: 1,
        perPage: 20,
      );

      [entities]List = response.items;
      loaded[Entity]Ids.addAll(response.items.map((e) => e.id!));
      _currentPage = 1;
      _hasMoreData = response.hasMore;
      _lastError = null;

    } on ApiException catch (e) {
      _lastError = e.message;
      debugPrint('API Error: ${e.message}');

      if (notifyState) {
        setState(ViewState.Idle);
        if (context.mounted) {
          Methods.showSnackbar(context, message: 'Error: ${e.message}');
        }
      }
      return;

    } catch (e) {
      _lastError = 'Failed to load';
      debugPrint('Error: $e');

      if (notifyState) {
        setState(ViewState.Idle);
        if (context.mounted) {
          Methods.showSnackbar(context, message: 'Failed to load');
        }
      }
      return;
    }

    if (notifyState) setState(ViewState.Idle);
  }

  /// Load more [entities] (infinite scroll)
  Future<void> loadMore({required BuildContext context}) async {
    if (isFetching || !_hasMoreData) return;

    isFetching = true;
    notifyListeners();

    try {
      final response = await _[entity]Repository.get[Entities](
        page: _currentPage + 1,
        perPage: 20,
      );

      // Filter duplicates
      final newItems = response.items
          .where((item) => !loaded[Entity]Ids.contains(item.id))
          .toList();

      if (newItems.isNotEmpty) {
        [entities]List.addAll(newItems);
        loaded[Entity]Ids.addAll(newItems.map((item) => item.id!));
        _currentPage++;
      }

      _hasMoreData = response.hasMore;
      _lastError = null;

    } on ApiException catch (e) {
      _lastError = e.message;
      debugPrint('API Error: ${e.message}');
    } catch (e) {
      _lastError = 'Failed to load more';
      debugPrint('Error: $e');
    } finally {
      isFetching = false;
      notifyListeners();
    }
  }

  /// Create new [entity]
  Future<void> create[Entity]([Entity] [entity], BuildContext context) async {
    try {
      final created = await _[entity]Repository.create([entity]);
      [entities]List.insert(0, created);
      notifyListeners();

      Methods.showSnackbar(context, message: 'Created successfully');

    } on ApiException catch (e) {
      debugPrint('API Error: ${e.message}');
      Methods.showSnackbar(context, message: 'Error: ${e.message}');
    } catch (e) {
      Methods.showSnackbar(context, message: 'Failed to create');
    }
  }

  /// Update existing [entity]
  Future<void> update[Entity]([Entity] [entity], BuildContext context) async {
    try {
      final updated = await _[entity]Repository.update([entity]);

      // Update in list
      final index = [entities]List.indexWhere((e) => e.id == updated.id);
      if (index != -1) {
        [entities]List[index] = updated;
      }
      notifyListeners();

      Methods.showSnackbar(context, message: 'Updated successfully');

    } on ApiException catch (e) {
      debugPrint('API Error: ${e.message}');
      Methods.showSnackbar(context, message: 'Error: ${e.message}');
    } catch (e) {
      Methods.showSnackbar(context, message: 'Failed to update');
    }
  }

  /// Delete [entity]
  Future<void> delete([Entity] [entity], BuildContext context) async {
    try {
      await _[entity]Repository.delete([entity].id!);
      [entities]List.remove([entity]);
      notifyListeners();

      Methods.showSnackbar(context, message: 'Deleted successfully');

    } on ApiException catch (e) {
      debugPrint('API Error: ${e.message}');
      Methods.showSnackbar(context, message: 'Error: ${e.message}');
    } catch (e) {
      Methods.showSnackbar(context, message: 'Failed to delete');
    }
  }

  // Getters
  bool get hasMore => _hasMoreData;
  bool get isLoading => isFetching;
  String? get lastError => _lastError;
}
```

---

## Template 4: Register in Locator

```dart
// File: lib/utils/locator.dart (add to setupLocator function)

void setupLocator() {
  // ... existing code ...

  // New repository
  locator.registerLazySingleton(
    () => Api[Entity]Repository(locator<ApiService>()),
  );

  // Register interface
  locator.registerLazySingleton<I[Entity]Repository>(
    () => locator<Api[Entity]Repository>(),
  );

  // Register ViewModel
  locator.registerFactory(
    () => [Entity]ViewModel(locator<I[Entity]Repository>()),
  );
}
```

---

## Template 5: Simple List Screen

```dart
// File: lib/screens/[entity]/[entity]_list_screen.dart
import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/core/viewmodels/[entity]_view_model.dart';

class [Entity]ListScreen extends StatefulWidget {
  const [Entity]ListScreen({Key? key}) : super(key: key);

  @override
  State<[Entity]ListScreen> createState() => _[Entity]ListScreenState();
}

class _[Entity]ListScreenState extends State<[Entity]ListScreen> {
  late ScrollController _scrollController;

  @override
  void initState() {
    super.initState();
    _scrollController = ScrollController();
    _scrollController.addListener(_onScroll);

    // Load initial data
    Future.microtask(() {
      context.read<[Entity]ViewModel>().load[Entities](
        context: context,
        clearCachedData: true,
      );
    });
  }

  @override
  void dispose() {
    _scrollController.dispose();
    super.dispose();
  }

  void _onScroll() {
    if (_scrollController.position.pixels >=
        _scrollController.position.maxScrollExtent - 500) {
      context.read<[Entity]ViewModel>().loadMore(context: context);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('[Entity] List'),
      ),
      body: RefreshIndicator(
        onRefresh: () => context.read<[Entity]ViewModel>().load[Entities](
          context: context,
          clearCachedData: true,
        ),
        child: Consumer<[Entity]ViewModel>(
          builder: (context, viewModel, _) {
            // Loading state
            if (viewModel.state == ViewState.Busy &&
                viewModel.[entities]List.isEmpty) {
              return const Center(child: CircularProgressIndicator());
            }

            // Empty state
            if (viewModel.[entities]List.isEmpty) {
              return const Center(
                child: Text('No [entities] found'),
              );
            }

            // List view with infinite scroll
            return ListView.builder(
              controller: _scrollController,
              itemCount: viewModel.[entities]List.length +
                  (viewModel.hasMore ? 1 : 0),
              itemBuilder: (context, index) {
                // Loading indicator at the end
                if (index == viewModel.[entities]List.length) {
                  return Padding(
                    padding: const EdgeInsets.all(16),
                    child: Center(
                      child: viewModel.isLoading
                          ? const CircularProgressIndicator()
                          : const SizedBox.shrink(),
                    ),
                  );
                }

                final [entity] = viewModel.[entities]List[index];
                return [Entity]Card(
                  [entity]: [entity],
                  onDelete: () => viewModel.delete([entity], context),
                );
              },
            );
          },
        ),
      ),
    );
  }
}
```

---

## Template 6: List Item Widget

```dart
// File: lib/screens/[entity]/local_widgets/[entity]_card.dart
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/[entity].dart';

class [Entity]Card extends StatelessWidget {
  final [Entity] [entity];
  final VoidCallback? onDelete;
  final VoidCallback? onTap;

  const [Entity]Card({
    Key? key,
    required this.[entity],
    this.onDelete,
    this.onTap,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      child: ListTile(
        title: Text([entity].title ?? 'Untitled'),
        subtitle: Text([entity].description ?? ''),
        trailing: PopupMenuButton(
          itemBuilder: (context) => [
            PopupMenuItem(
              onTap: onDelete,
              child: const Text('Delete'),
            ),
          ],
        ),
        onTap: onTap,
      ),
    );
  }
}
```

---

## Template 7: Data Model with API Parsing

```dart
// File: lib/core/model/[entity].dart
class [Entity] {
  final String? id;
  final String? title;
  final String? description;
  final DateTime? createdAt;

  [Entity]({
    this.id,
    this.title,
    this.description,
    this.createdAt,
  });

  /// Parse from API JSON response
  factory [Entity].fromApi(Map<String, dynamic> json) {
    return [Entity](
      id: json['id'] as String?,
      title: json['title'] as String?,
      description: json['description'] as String?,
      createdAt: json['created_at'] != null
          ? DateTime.parse(json['created_at'] as String)
          : null,
    );
  }

  /// Convert to JSON for API requests
  Map<String, dynamic> toJson() => {
    'id': id,
    'title': title,
    'description': description,
    'created_at': createdAt?.toIso8601String(),
  };

  /// Copy with modifications
  [Entity] copyWith({
    String? id,
    String? title,
    String? description,
    DateTime? createdAt,
  }) {
    return [Entity](
      id: id ?? this.id,
      title: title ?? this.title,
      description: description ?? this.description,
      createdAt: createdAt ?? this.createdAt,
    );
  }
}
```

---

## Template 8: Handle Specific API Error

```dart
// For special cases where you need custom error handling

Future<void> myCustomOperation(BuildContext context) async {
  try {
    await _repository.doSomething();
  } on ApiException catch (e) {
    // Handle different error codes
    switch (e.errorCode) {
      case '400':
        Methods.showSnackbar(
          context,
          message: 'Invalid input: ${e.message}',
        );
        break;
      case '401':
        // Handle unauthorized
        break;
      case '404':
        Methods.showSnackbar(context, message: '[Entity] not found');
        break;
      case '422':
        Methods.showSnackbar(context, message: 'Validation error: ${e.message}');
        break;
      default:
        Methods.showSnackbar(context, message: 'Error: ${e.message}');
    }
  } catch (e) {
    Methods.showSnackbar(context, message: 'Unexpected error');
  }
}
```

---

## Template 9: Search with Filtering

```dart
// For repository interface
abstract class ISearchRepository {
  Future<PaginatedApiResponse<[Entity]>> search(
    String query, {
    int page = 1,
    int perPage = 20,
    String? categoryId,
    String? sortBy,
  });
}

// For repository implementation
@override
Future<PaginatedApiResponse<[Entity]>> search(
  String query, {
  int page = 1,
  int perPage = 20,
  String? categoryId,
  String? sortBy,
}) async {
  try {
    final queryParams = {
      'q': query,
      'page': page,
      'per_page': perPage,
    };

    if (categoryId != null) queryParams['category_id'] = categoryId;
    if (sortBy != null) queryParams['sort_by'] = sortBy;

    final response = await _apiService.dio.get(
      '/search',
      queryParameters: queryParams,
    );

    return _apiService.handlePaginatedResponse(
      response,
      (json) => [Entity].fromApi(json),
    );
  } on DioException catch (e) {
    throw _handleDioException(e);
  }
}

// In ViewModel
Future<void> search(String query, BuildContext context) async {
  if (query.isEmpty) {
    [entities]List.clear();
    notifyListeners();
    return;
  }

  setState(ViewState.Busy);

  try {
    final response = await _searchRepository.search(query, page: 1);
    [entities]List = response.items;
    _hasMoreData = response.hasMore;
  } on ApiException catch (e) {
    Methods.showSnackbar(context, message: 'Search failed: ${e.message}');
  } finally {
    setState(ViewState.Idle);
  }
}
```

---

## Template 10: Optimistic Updates

```dart
// For operations where you want to update UI immediately
// while API call happens in background

Future<void> toggleLike([Entity] [entity], BuildContext context) async {
  try {
    // Optimistic update - update UI immediately
    [entity].isLiked = ![entity].isLiked;
    [entity].likeCount += [entity].isLiked ? 1 : -1;
    notifyListeners();

    // Call API (will retry if it fails)
    final isLiked = await _repository.toggleLike([entity].id!);

    // Verify and correct if needed
    if (isLiked != [entity].isLiked) {
      [entity].isLiked = isLiked;
      notifyListeners();
    }

  } on ApiException catch (e) {
    // Revert on error
    [entity].isLiked = ![entity].isLiked;
    [entity].likeCount += [entity].isLiked ? -1 : 1;
    notifyListeners();

    Methods.showSnackbar(context, message: 'Failed to update like');
    debugPrint('Error: ${e.message}');
  }
}
```

---

## Notes on Using Templates

1. **Replace placeholders** like `[Entity]`, `[entity]`, `[entities]` with actual names
2. **Use proper naming**: Entity = singular class name, entity = lowercase variable
3. **Keep repository methods simple**: Move complex logic to ViewModel
4. **Always handle exceptions**: Both `ApiException` and generic `Exception`
5. **Use debugPrint**: For all logging in production code
6. **Call notifyListeners()**: Whenever state changes that UI depends on
7. **Filter duplicates**: Always use `Set<String>` for tracking loaded IDs
8. **Show feedback**: Always inform user of success/failure

