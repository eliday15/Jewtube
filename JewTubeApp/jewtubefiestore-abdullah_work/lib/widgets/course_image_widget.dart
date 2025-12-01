import 'package:flutter/material.dart';
import 'package:cached_network_image/cached_network_image.dart';

/// A smart image widget that handles expired S3 URLs gracefully
/// It shows a placeholder or error widget when URLs expire
class CourseImageWidget extends StatefulWidget {
  final String? imageUrl;
  final double? width;
  final double? height;
  final BoxFit fit;
  final Widget? placeholder;
  final Widget? errorWidget;
  final BorderRadius? borderRadius;

  const CourseImageWidget({
    Key? key,
    required this.imageUrl,
    this.width,
    this.height,
    this.fit = BoxFit.cover,
    this.placeholder,
    this.errorWidget,
    this.borderRadius,
  }) : super(key: key);

  @override
  State<CourseImageWidget> createState() => _CourseImageWidgetState();
}

class _CourseImageWidgetState extends State<CourseImageWidget> {
  bool _hasError = false;

  Widget _buildPlaceholder() {
    return widget.placeholder ??
        Container(
          width: widget.width,
          height: widget.height,
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [
                Colors.grey.shade300,
                Colors.grey.shade200,
              ],
            ),
            borderRadius: widget.borderRadius,
          ),
          child: Center(
            child: Icon(
              Icons.image_outlined,
              size: 40,
              color: Colors.grey.shade400,
            ),
          ),
        );
  }

  Widget _buildErrorWidget() {
    return widget.errorWidget ??
        Container(
          width: widget.width,
          height: widget.height,
          decoration: BoxDecoration(
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [
                Colors.grey.shade800,
                Colors.grey.shade700,
              ],
            ),
            borderRadius: widget.borderRadius,
          ),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(
                Icons.play_circle_filled,
                size: 40,
                color: Colors.white.withOpacity(0.7),
              ),
              SizedBox(height: 8),
              Text(
                'Thumbnail',
                style: TextStyle(
                  color: Colors.white.withOpacity(0.7),
                  fontSize: 12,
                ),
              ),
            ],
          ),
        );
  }

  @override
  Widget build(BuildContext context) {
    // If no URL provided or already has error, show error widget
    if (widget.imageUrl == null || widget.imageUrl!.isEmpty || _hasError) {
      return _buildErrorWidget();
    }

    // Check if URL might be expired (contains X-Amz-Expires)
    final isSignedUrl = widget.imageUrl!.contains('X-Amz-Expires');
    
    if (isSignedUrl) {
      // For signed URLs, we need to be more careful
      return ClipRRect(
        borderRadius: widget.borderRadius ?? BorderRadius.zero,
        child: CachedNetworkImage(
          imageUrl: widget.imageUrl!,
          width: widget.width,
          height: widget.height,
          fit: widget.fit,
          placeholder: (context, url) => _buildPlaceholder(),
          errorWidget: (context, url, error) {
            // Check if it's a 403 error (expired URL)
            if (error.toString().contains('403')) {
              // Don't retry, just show error widget
              Future.microtask(() {
                if (mounted) {
                  setState(() {
                    _hasError = true;
                  });
                }
              });
            }
            return _buildErrorWidget();
          },
          // Disable caching for signed URLs as they expire
          cacheKey: null,
          useOldImageOnUrlChange: false,
          fadeInDuration: Duration(milliseconds: 300),
          fadeOutDuration: Duration(milliseconds: 300),
        ),
      );
    } else {
      // For non-signed URLs, use normal caching
      return ClipRRect(
        borderRadius: widget.borderRadius ?? BorderRadius.zero,
        child: CachedNetworkImage(
          imageUrl: widget.imageUrl!,
          width: widget.width,
          height: widget.height,
          fit: widget.fit,
          placeholder: (context, url) => _buildPlaceholder(),
          errorWidget: (context, url, error) => _buildErrorWidget(),
          fadeInDuration: Duration(milliseconds: 300),
          fadeOutDuration: Duration(milliseconds: 300),
        ),
      );
    }
  }
}

/// A shimmer loading effect for course images
class CourseImageShimmer extends StatefulWidget {
  final double? width;
  final double? height;
  final BorderRadius? borderRadius;

  const CourseImageShimmer({
    Key? key,
    this.width,
    this.height,
    this.borderRadius,
  }) : super(key: key);

  @override
  State<CourseImageShimmer> createState() => _CourseImageShimmerState();
}

class _CourseImageShimmerState extends State<CourseImageShimmer>
    with SingleTickerProviderStateMixin {
  late AnimationController _shimmerController;

  @override
  void initState() {
    super.initState();
    _shimmerController = AnimationController(
      vsync: this,
      duration: Duration(milliseconds: 1500),
    )..repeat();
  }

  @override
  void dispose() {
    _shimmerController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return AnimatedBuilder(
      animation: _shimmerController,
      builder: (context, child) {
        return Container(
          width: widget.width,
          height: widget.height,
          decoration: BoxDecoration(
            borderRadius: widget.borderRadius,
            gradient: LinearGradient(
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
              colors: [
                Colors.grey.shade300,
                Colors.grey.shade100,
                Colors.grey.shade300,
              ],
              stops: [
                0.0,
                _shimmerController.value,
                1.0,
              ],
            ),
          ),
        );
      },
    );
  }
}