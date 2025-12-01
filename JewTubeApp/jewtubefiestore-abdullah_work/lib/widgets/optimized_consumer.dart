import 'package:flutter/material.dart';
import 'package:provider/provider.dart';

/// Optimized Consumer widget that prevents unnecessary rebuilds
/// by only rebuilding when specific values change
class OptimizedConsumer<T> extends StatelessWidget {
  final Widget Function(BuildContext context, T value, Widget? child) builder;
  final Widget? child;
  final bool Function(T previous, T current)? shouldRebuild;
  
  const OptimizedConsumer({
    Key? key,
    required this.builder,
    this.child,
    this.shouldRebuild,
  }) : super(key: key);
  
  @override
  Widget build(BuildContext context) {
    return Selector<T, T>(
      selector: (_, model) => model,
      shouldRebuild: shouldRebuild ?? (prev, curr) => prev != curr,
      builder: builder,
      child: child,
    );
  }
}

/// Optimized Consumer2 for two providers
class OptimizedConsumer2<A, B> extends StatelessWidget {
  final Widget Function(BuildContext context, A value1, B value2, Widget? child) builder;
  final Widget? child;
  
  const OptimizedConsumer2({
    Key? key,
    required this.builder,
    this.child,
  }) : super(key: key);
  
  @override
  Widget build(BuildContext context) {
    return Consumer2<A, B>(
      builder: builder,
      child: child,
    );
  }
}

/// Selector widget for specific property selection
class PropertySelector<T, S> extends StatelessWidget {
  final S Function(T) selector;
  final Widget Function(BuildContext context, S value, Widget? child) builder;
  final Widget? child;
  final bool Function(S previous, S current)? shouldRebuild;
  
  const PropertySelector({
    Key? key,
    required this.selector,
    required this.builder,
    this.child,
    this.shouldRebuild,
  }) : super(key: key);
  
  @override
  Widget build(BuildContext context) {
    return Selector<T, S>(
      selector: (_, model) => selector(model),
      shouldRebuild: shouldRebuild,
      builder: builder,
      child: child,
    );
  }
}

/// Multi-property selector for complex state selection
class MultiPropertySelector<T> extends StatelessWidget {
  final List<dynamic Function(T)> selectors;
  final Widget Function(BuildContext context, List<dynamic> values, Widget? child) builder;
  final Widget? child;
  
  const MultiPropertySelector({
    Key? key,
    required this.selectors,
    required this.builder,
    this.child,
  }) : super(key: key);
  
  @override
  Widget build(BuildContext context) {
    return Selector<T, List<dynamic>>(
      selector: (_, model) => selectors.map((s) => s(model)).toList(),
      shouldRebuild: (prev, curr) {
        if (prev.length != curr.length) return true;
        for (int i = 0; i < prev.length; i++) {
          if (prev[i] != curr[i]) return true;
        }
        return false;
      },
      builder: builder,
      child: child,
    );
  }
}

/// Extension methods for easier state management
extension OptimizedProviderExtension<T> on BuildContext {
  /// Watch a specific property of a provider
  S watchProperty<S>(S Function(T) selector) {
    return select<T, S>(selector);
  }
  
  /// Read a provider without listening to changes
  T readProvider<T>() {
    return read<T>();
  }
}