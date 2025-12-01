import 'package:cached_network_image/cached_network_image.dart';
import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/user.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';

class UsersListTile extends StatelessWidget {
  final AppUser appUser;

  const UsersListTile({required this.appUser, Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    // int statusCode = 0;
    return SizedBox(
      width: MediaQuery.of(context).size.width * 0.85,
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 10.0),
        child: Row(
          children: [
            //DP with Verified badge
            Stack(
              clipBehavior: Clip.none,
              children: [
                CircleAvatar(
                  maxRadius: 25,
                  child: ClipOval(
                    child: CachedNetworkImage(
                      imageUrl: appUser.profileurl ?? "",
                      placeholder: (context, url) => Container(
                        height: 138,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: MyColors.lightGreyColor,
                        ),
                      ),
                      errorWidget: (context, url, error) => Container(
                        height: 138,
                        decoration: BoxDecoration(
                          shape: BoxShape.circle,
                          color: MyColors.lightGreyColor,
                        ),
                        child: Center(
                          child: Icon(Icons.person, color: Colors.red),
                        ),
                      ),
                    ),
                  ),
                ),
                // if (appUser.isChannelOwner == true)
                //   Positioned.directional(
                //     textDirection: Directionality.of(context),
                //     end: -5,
                //     bottom: 0,
                //     child: Icon(Icons.verified, size: 20),
                //   )
              ],
            ),
            SizedBox(width: 15.0),
            Expanded(
              child: Text(
                appUser.firstname ?? '',
                style: TextStyle(fontWeight: FontWeight.bold),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ),
            Icon(
              Icons.keyboard_arrow_right_outlined,
              color: Colors.black,
            )
          ],
        ),
      ),
    );
  }
}
