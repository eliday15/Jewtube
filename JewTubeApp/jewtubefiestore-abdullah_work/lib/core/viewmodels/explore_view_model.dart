import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/category.dart';
import 'package:jewtubefirestore/core/model/channel.dart';
import 'package:jewtubefirestore/core/model/video.dart';
import 'package:jewtubefirestore/core/services/base_model.dart';

class ExploreViewModel extends BaseModel {
  List<Category> categoriesList = [];
  List<Channel> channelsList = [];
  List<Video> popularVideosList = [];
  List<Video> recentVideosList = [];
  final scaffoldKey = GlobalKey<ScaffoldState>();

  getCategoriesFromDB() async {
    // await getCategories();
    // notifyListeners();
  }
  getChannelsFromDB() async {}
  getPopularVideosFromDB() async {}
  getRecentVideoFromDB() async {}

  // addNewCategory(BuildContext context, Category category) async {
  //   var result = await database.addNewCategoryInDB(context, category);
  //   if (result.id == null) {
  //     Methods.showSnackbar(
  //       scafoldKey: scaffoldKey,
  //       message: 'Category not added. Try again!',
  //     );
  //   } else {
  //     Methods.showSnackbar(
  //       scafoldKey: scaffoldKey,
  //       message: 'Category Added Successfully',
  //     );
  //   }
  // }
}
