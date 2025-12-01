import 'package:flutter/material.dart';
import 'package:visibility_detector/visibility_detector.dart';

class OptimizedListView<T> extends StatefulWidget {
  final List<T> items;
  final Widget Function(BuildContext, T, int) itemBuilder;
  final ScrollController? scrollController;
  final EdgeInsetsGeometry? padding;
  final bool shrinkWrap;
  final ScrollPhysics? physics;
  final Widget? loadingWidget;
  final Widget? emptyWidget;
  final VoidCallback? onLoadMore;
  final bool hasMore;
  final double cacheExtent;
  final bool addAutomaticKeepAlives;
  final bool addRepaintBoundaries;
  final bool addSemanticIndexes;
  
  const OptimizedListView({
    Key? key,
    required this.items,
    required this.itemBuilder,
    this.scrollController,
    this.padding,
    this.shrinkWrap = false,
    this.physics,
    this.loadingWidget,
    this.emptyWidget,
    this.onLoadMore,
    this.hasMore = false,
    this.cacheExtent = 250.0,
    this.addAutomaticKeepAlives = true,
    this.addRepaintBoundaries = true,
    this.addSemanticIndexes = true,
  }) : super(key: key);
  
  @override
  State<OptimizedListView<T>> createState() => _OptimizedListViewState<T>();
}

class _OptimizedListViewState<T> extends State<OptimizedListView<T>> {
  late ScrollController _scrollController;
  bool _isLoadingMore = false;
  final Set<int> _visibleIndices = {};
  static const int _preloadThreshold = 3;
  
  @override
  void initState() {
    super.initState();
    _scrollController = widget.scrollController ?? ScrollController();
    _scrollController.addListener(_onScroll);
  }
  
  @override
  void dispose() {
    if (widget.scrollController == null) {
      _scrollController.dispose();
    }
    super.dispose();
  }
  
  void _onScroll() {
    if (!_isLoadingMore && 
        widget.hasMore && 
        widget.onLoadMore != null &&
        _scrollController.position.pixels >= 
        _scrollController.position.maxScrollExtent - 200) {
      _loadMore();
    }
  }
  
  Future<void> _loadMore() async {
    if (_isLoadingMore) return;
    
    setState(() {
      _isLoadingMore = true;
    });
    
    widget.onLoadMore!();
    
    // Wait a bit to prevent rapid-fire calls
    await Future.delayed(const Duration(milliseconds: 500));
    
    if (mounted) {
      setState(() {
        _isLoadingMore = false;
      });
    }
  }
  
  @override
  Widget build(BuildContext context) {
    if (widget.items.isEmpty && widget.emptyWidget != null) {
      return widget.emptyWidget!;
    }
    
    return CustomScrollView(
      controller: _scrollController,
      physics: widget.physics ?? const AlwaysScrollableScrollPhysics(),
      shrinkWrap: widget.shrinkWrap,
      cacheExtent: widget.cacheExtent,
      slivers: [
        SliverPadding(
          padding: widget.padding ?? EdgeInsets.zero,
          sliver: SliverList(
            delegate: SliverChildBuilderDelegate(
              (context, index) {
                if (index >= widget.items.length) {
                  return _buildLoadingIndicator();
                }
                
                final item = widget.items[index];
                
                // Use visibility detector for large lists
                if (widget.items.length > 50) {
                  return VisibilityDetector(
                    key: Key('item_$index'),
                    onVisibilityChanged: (info) {
                      if (info.visibleFraction > 0) {
                        _visibleIndices.add(index);
                        // Preload nearby items
                        for (int i = index - _preloadThreshold; 
                             i <= index + _preloadThreshold; i++) {
                          if (i >= 0 && i < widget.items.length) {
                            _visibleIndices.add(i);
                          }
                        }
                      } else {
                        _visibleIndices.remove(index);
                      }
                    },
                    child: _buildItem(context, item, index),
                  );
                }
                
                return _buildItem(context, item, index);
              },
              childCount: widget.items.length + (_isLoadingMore ? 1 : 0),
              addAutomaticKeepAlives: widget.addAutomaticKeepAlives,
              addRepaintBoundaries: widget.addRepaintBoundaries,
              addSemanticIndexes: widget.addSemanticIndexes,
            ),
          ),
        ),
      ],
    );
  }
  
  Widget _buildItem(BuildContext context, T item, int index) {
    // Add RepaintBoundary for complex items to isolate repaints
    return RepaintBoundary(
      child: widget.itemBuilder(context, item, index),
    );
  }
  
  Widget _buildLoadingIndicator() {
    return widget.loadingWidget ?? 
      const Padding(
        padding: EdgeInsets.all(16.0),
        child: Center(
          child: CircularProgressIndicator(strokeWidth: 2),
        ),
      );
  }
}

// Specialized version for video lists with better performance
class OptimizedVideoListView extends StatefulWidget {
  final List<dynamic> videos;
  final Widget Function(BuildContext, dynamic, int) itemBuilder;
  final VoidCallback? onLoadMore;
  final bool hasMore;
  final ScrollController? scrollController;
  
  const OptimizedVideoListView({
    Key? key,
    required this.videos,
    required this.itemBuilder,
    this.onLoadMore,
    this.hasMore = false,
    this.scrollController,
  }) : super(key: key);
  
  @override
  State<OptimizedVideoListView> createState() => _OptimizedVideoListViewState();
}

class _OptimizedVideoListViewState extends State<OptimizedVideoListView> {
  final GlobalKey<SliverAnimatedListState> _listKey = GlobalKey();
  late ScrollController _scrollController;
  
  @override
  void initState() {
    super.initState();
    _scrollController = widget.scrollController ?? ScrollController();
  }
  
  @override
  Widget build(BuildContext context) {
    return CustomScrollView(
      controller: _scrollController,
      cacheExtent: 500, // Increased cache for smoother scrolling
      slivers: [
        SliverAnimatedList(
          key: _listKey,
          initialItemCount: widget.videos.length,
          itemBuilder: (context, index, animation) {
            if (index >= widget.videos.length) return const SizedBox.shrink();
            
            return SizeTransition(
              sizeFactor: animation,
              child: RepaintBoundary(
                child: widget.itemBuilder(context, widget.videos[index], index),
              ),
            );
          },
        ),
        if (widget.hasMore)
          SliverToBoxAdapter(
            child: Padding(
              padding: const EdgeInsets.all(16.0),
              child: Center(
                child: CircularProgressIndicator(strokeWidth: 2),
              ),
            ),
          ),
      ],
    );
  }
}