import 'package:flutter/material.dart';
import 'package:jewtubefirestore/core/model/ad_model.dart';
import 'package:jewtubefirestore/core/viewmodels/carousel_slider_view_model.dart';
import 'package:jewtubefirestore/core/viewmodels/file_picker_view_model.dart';
import 'package:jewtubefirestore/core/enum/viewstate.dart';
import 'package:jewtubefirestore/utils/constant/constants.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/CustomAlertDialog.dart';
import 'package:jewtubefirestore/widgets/alertdialogs/new_ad_dialog.dart';
import 'package:jewtubefirestore/widgets/memory_network_image_view.dart';
import 'package:provider/provider.dart';

import '../../generated/l10n.dart';
import '../../widgets/status_container_widget.dart';

class AllAdsScreen extends StatefulWidget {
  @override
  State<AllAdsScreen> createState() => _AllAdsScreenState();
}

class _AllAdsScreenState extends State<AllAdsScreen> {
  String? selectedFilter;
  String? selectedOrderBy;

  @override
  void initState() {
    super.initState();
    // Load ads on init
    WidgetsBinding.instance.addPostFrameCallback((_) {
      _loadAds();
    });
  }

  void _loadAds() {
    final adProvider = Provider.of<CarouselSliderViewModel>(context, listen: false);
    String filter = 'all';
    if (selectedFilter == 'Image') filter = 'image';
    if (selectedFilter == 'Video') filter = 'video';

    String sortBy = 'created_at';
    if (selectedOrderBy == 'Impressions') sortBy = 'impressions';
    if (selectedOrderBy == 'Clicks') sortBy = 'clicks';

    adProvider.getAllAds(filter: filter, sortBy: sortBy);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
        leading: IconButton(
          icon: Icon(
            Icons.adaptive.arrow_back,
            color: Theme.of(context).colorScheme.secondary,
          ),
          onPressed: () => Navigator.pop(context),
        ),
        title: Text(
          'All Ads',
          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
        ),
        centerTitle: true,
        elevation: kAppBarElevation,
      ),
      floatingActionButton: MyCustomButton(
        text: 'Add Ad',
        backgroundColor: MyColors.primaryColor,
        textColor: Colors.white,
        enableShadow: true,
        onTap: () {
          Provider.of<FilePickerViewModel>(context, listen: false).clearFilePickItem();
          showDialog(
            context: context,
            builder: (context) => CreateNewBannerDialogBox(),
            barrierDismissible: false,
          );
        },
      ),
      body: SingleChildScrollView(
        child: Container(
          padding: EdgeInsets.symmetric(vertical: 10.0, horizontal: 20.0),
          height: MediaQuery.of(context).size.height * 0.88,
          child: Column(
            children: [
              // Add filter and order by controls
              Row(
                children: [
                  StatusContainer(
                    text: 'Image',
                    textColor: selectedFilter == 'Image' ? Colors.white : Colors.black,
                    backgroundColor: selectedFilter == 'Image' ? MyColors.primaryColor : MyColors.lightGreyColor,
                    fontSize: 12.0,
                    onTap: () {
                      setState(() {
                        selectedFilter = 'Image';
                      });
                      Provider.of<CarouselSliderViewModel>(context, listen: false).applyFilter('Image');
                    },
                  ),
                  SizedBox(width: 16.0),
                  StatusContainer(
                    text: 'Video',
                    textColor: selectedFilter == 'Video' ? Colors.white : Colors.black,
                    backgroundColor: selectedFilter == 'Video' ? MyColors.primaryColor : MyColors.lightGreyColor,
                    fontSize: 12.0,
                    onTap: () {
                      setState(() {
                        selectedFilter = 'Video';
                      });
                      Provider.of<CarouselSliderViewModel>(context, listen: false).applyFilter('Video');
                    },
                  ),
                  SizedBox(width: 16.0),
                  StatusContainer(
                    text: 'All',
                    textColor: selectedFilter == null ? Colors.white : Colors.black,
                    backgroundColor: selectedFilter == null ? MyColors.primaryColor : MyColors.lightGreyColor,
                    fontSize: 12.0,
                    onTap: () {
                      setState(() {
                        selectedFilter = null;
                      });
                      Provider.of<CarouselSliderViewModel>(context, listen: false).applyFilter(null);
                    },
                  ),
                  Spacer(),
                  DropdownButton<String>(
                    value: selectedOrderBy,
                    hint: Text(S.of(context).order_by),
                    items: ['Created At', 'Impressions', 'Clicks'].map((String value) {
                      return DropdownMenuItem<String>(
                        value: value,
                        child: Text(value),
                      );
                    }).toList(),
                    onChanged: (value) {
                      setState(() {
                        selectedOrderBy = value;
                      });
                      Provider.of<CarouselSliderViewModel>(context, listen: false).applyOrderBy(value!);
                    },
                  ),
                ],
              ),
              SizedBox(height: 10.0),
              Expanded(
                child: Consumer<CarouselSliderViewModel>(
                  builder: (context, adProvider, child) {
                    // Show loading state
                    if (adProvider.state == ViewState.Busy) {
                      return const Center(child: spinkitcircle);
                    }

                    final ads = adProvider.allAdsList;

                    // Show empty state
                    if (ads.isEmpty) {
                      return Center(
                        child: Text(
                          'No ads found',
                          style: TextStyle(color: Colors.grey, fontSize: 16),
                        ),
                      );
                    }

                    // Show ads list
                    return RefreshIndicator(
                      onRefresh: () async {
                        _loadAds();
                      },
                      child: ListView.builder(
                        itemCount: ads.length,
                        itemBuilder: (context, index) {
                          final singleAd = ads[index];
                          return Padding(
                            padding: const EdgeInsets.only(bottom: 10.0),
                            child: AdListTile(ad: singleAd),
                          );
                        },
                      ),
                    );
                  },
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class AdListTile extends StatelessWidget {
  final AdModel ad;
  const AdListTile({required this.ad, Key? key}) : super(key: key);

  @override
  Widget build(BuildContext context) {
    final adProvider = Provider.of<CarouselSliderViewModel>(context, listen: false);

    return Row(
      children: [
        FadeInNetworkImageView(
          url: AWSPath.adImageUrl(ad.id!),
          radius: 60.0,
          borderRadius: 10,
          height: 72,
        ),
        SizedBox(width: 15.0),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                ad.title,
                style: TextStyle(
                  fontWeight: FontWeight.bold,
                  fontSize: 18.0,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              SizedBox(height: 5.0),
              Text(
                'Type: ${ad.isVideo ? 'Video' : 'Image'}',
                style: TextStyle(
                  color: Colors.grey,
                  fontSize: 14.0,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              Text(
                'Impressions: ${ad.impressions}',
                style: TextStyle(
                  color: Colors.grey,
                  fontSize: 14.0,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
              Text(
                'Clicks: ${ad.clicks}',
                style: TextStyle(
                  color: Colors.grey,
                  fontSize: 14.0,
                ),
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
              ),
            ],
          ),
        ),
        IconButton(
          onPressed: () => adProvider.deleteAd(context, adModel: ad),
          icon: Icon(Icons.delete, color: Colors.red),
        ),
      ],
    );
  }
}
