import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';

/// By default this widget will show circular avatar
/// By changing borderRadius and height we can change the shape and height
class FadeInNetworkImageView extends StatelessWidget {
  final String? url;
  final double radius;
  final double borderRadius;
  final double? height;
  final VoidCallback? onTap;
  const FadeInNetworkImageView({
    required this.url,
    this.radius = 50.0,
    this.borderRadius = 100,
    this.height,
    this.onTap,
    Key? key,
  }) : super(key: key);

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: url == null
          ? Image(
              image: AssetImage("assets/no_img.png"),
              width: radius,
              height: radius,
            )
          : ClipRRect(
              borderRadius: BorderRadius.circular(borderRadius),
              child: CachedNetworkImage(
                imageUrl: url!,
                fit: BoxFit.cover,
                width: radius,
                height: height ?? radius,
                memCacheWidth: (radius * MediaQuery.of(context).devicePixelRatio).toInt().clamp(100, 400),
                memCacheHeight: ((height ?? radius) * MediaQuery.of(context).devicePixelRatio).toInt().clamp(100, 400),
                maxHeightDiskCache: 600,
                maxWidthDiskCache: 600,
                fadeInDuration: Duration.zero,
                placeholderFadeInDuration: Duration.zero,
                placeholder: (context, url) => Container(
                  width: radius,
                  height: height ?? radius,
                  color: MyColors.lightGreyColor,
                ),
                errorWidget: (context, url, error) {
                  // if (error.statusCode == 403) {
                  //   return Container(
                  //     width: radius,
                  //     height: radius,
                  //     child: Icon(Icons.error),
                  //   );
                  // }
                  // return Container(
                  //   decoration: BoxDecoration(border: Border.all()),
                  //   child: Icon(Icons.delete),
                  // );
                  if (error is Exception) {
                    if (error.toString().contains('403')) {
                      return Container(
                        width: radius,
                        height: radius,
                        child: Icon(Icons.error),
                      );
                    }
                  }
                  return Container(
                    decoration: BoxDecoration(border: Border.all()),
                    child: Icon(Icons.delete),
                  );
                },
              ),
              // FadeInImage.assetNetwork(
              //   placeholder: loadingspinnerGIF,
              //   image: url!,
              //   imageErrorBuilder: (_, __, ___) => Container(
              //       width: radius, height: radius, child: Icon(Icons.error)),
              //   width: radius,
              //   height: radius,
              //   imageCacheWidth: imageCacheWidth,
              //   imageCacheHeight: imageCacheHeight,
              //   placeholderCacheWidth: imageCacheWidth,
              //   placeholderCacheHeight: imageCacheHeight,
              //   fit: BoxFit.cover,
              // ),
            ),
    );
  }
}
