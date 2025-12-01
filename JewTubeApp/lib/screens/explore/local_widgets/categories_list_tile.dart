import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/category.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';

import '../../../generated/l10n.dart';

class CategoriesTile extends StatelessWidget {
  final Category category;
  // final Video video;
  const CategoriesTile(
      {
      // required this.video,
      required this.category,
      Key? key})
      : super(key: key);

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        SizedBox(
          width: 110.0,
          child: Text(
            category.categoryName,
            style: TextStyle(
                fontSize: 14.0,
                fontWeight: FontWeight.bold,
                color: Theme.of(context).colorScheme.secondary
                // color: Theme.of(context).buttonColor,
                ),
            maxLines: 1,
          ),
        ),
        SizedBox(height: 10.0),
        ClipRRect(
          borderRadius: BorderRadius.circular(5.0),
          child: CachedNetworkImage(
            imageUrl: AWSPath.categoryImageUrl(
              category.id!,
              imageUrl: category.imageUrl,
            ),
            fit: BoxFit.cover,
            width: 110.0,
            height: 160.0,
            // placeholder: (context, url) => Container(
            //     // height: 200.0,
            //     color: MyColors.lightGreyColor,
            //     child:
            //         // Center(child: spinkitcircle),
            //         Center(
            //             child: Column(
            //       mainAxisAlignment: MainAxisAlignment.center,
            //       children: [
            //         Icon(Icons.image),
            //         SizedBox(
            //           height: 6.0,
            //         ),
            //         Text(
            //           'Loading...',
            //           style:
            //               TextStyle(fontSize: 12.0, color: MyColors.greyColor),
            //         ),
            //       ],
            //     ))),
            // progressIndicatorBuilder: (context, url, downloadProgress) =>
            //     Container(
            //         // height: 200.0,
            //         color: MyColors.lightGreyColor,
            //         child:
            //             // Center(child: spinkitcircle),
            //             Center(
            //                 child: Column(
            //           mainAxisAlignment: MainAxisAlignment.center,
            //           children: [
            //             Icon(Icons.image),
            //             SizedBox(
            //               height: 6.0,
            //             ),
            //             Text(
            //               'Loading...',
            //               style: TextStyle(
            //                   fontSize: 12.0, color: MyColors.greyColor),
            //             ),
            //           ],
            //         ))),
            errorWidget: (context, url, error) {
              // Show generic image error icon for all errors (including 403)
              if (error is Exception) {
                if (error.toString().contains('403')) {
                  return Container(
                    color: MyColors.lightGreyColor,
                    child: Center(child: Icon(Icons.image_not_supported, color: Colors.grey[600], size: 40)),
                  );
                }
              }
              // For other errors, show broken image icon
              return Container(
                color: MyColors.lightGreyColor,
                child: Center(child: Icon(Icons.broken_image, color: Colors.grey[600], size: 40)),
              );
            },
          ),
        ),
      ],
    );
  }
}
