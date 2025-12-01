import 'dart:io';

import 'package:cached_network_image/cached_network_image.dart';
import 'package:carousel_slider/carousel_slider.dart';
import 'package:flutter/material.dart';
import 'package:fluttertoast/fluttertoast.dart';
import 'package:jewtubefirestore/core/enum/ad_type.dart';
import 'package:jewtubefirestore/core/model/ad_model.dart';
import 'package:jewtubefirestore/core/services/dynamic_link_service.dart';
import 'package:jewtubefirestore/core/viewmodels/carousel_slider_view_model.dart';
import 'package:jewtubefirestore/utils/custom_colors.dart';
import 'package:jewtubefirestore/utils/aws_path.dart';
import 'package:url_launcher/url_launcher.dart';

void openWhatsApp({required String phone}) async {
  var whatsappURlAndroid = "whatsapp://send?phone=" + phone;
  var whatsappURLIos = "https://wa.me/$phone";

  final url = Platform.isIOS
      ? Uri.parse(whatsappURLIos)
      : Uri.parse(whatsappURlAndroid);

  if (await canLaunchUrl(url)) {
    await launchUrl(url, mode: LaunchMode.externalApplication);
  } else if (await canLaunchUrl(Uri.parse(whatsappURLIos))) {
    await launchUrl(Uri.parse(whatsappURLIos));
  } else {
    throw 'Could not launch $url';
  }
}

launchInstagram(String username) async {
  final nativeUrl = Uri.parse("instagram://user?username=$username");
  final webUrl = Uri.parse("https://www.instagram.com/$username/");
  if (await canLaunchUrl(nativeUrl)) {
    await launchUrl(nativeUrl, mode: LaunchMode.externalApplication);
  } else if (await canLaunchUrl(webUrl)) {
    await launchUrl(webUrl);
  } else {
    print("can't open Instagram");
  }
}

class HomeSwiperAdsView extends StatefulWidget {
  final CarouselSliderViewModel model;
  const HomeSwiperAdsView(this.model, {super.key});

  @override
  _HomeSwiperAdsViewState createState() => _HomeSwiperAdsViewState();
}

class _HomeSwiperAdsViewState extends State<HomeSwiperAdsView> {
  // Use Sets for O(1) lookup instead of Lists with O(n) contains()
  final Set<String> _countedImpressions = {};
  final Set<String> _countedClicks = {};

  // Cache the DynamicLinkService instance
  late final DynamicLinkService _dynamicLinkService;

  // Cache carousel items to avoid rebuilding on every render
  List<Widget>? _cachedCarouselItems;
  int _lastAdListLength = 0;

  @override
  void initState() {
    super.initState();
    _dynamicLinkService = DynamicLinkService();
    // Track impressions for each ad once when the widget is created
    if (widget.model.imageAdsList.isNotEmpty && !_countedImpressions.contains(widget.model.imageAdsList[0].id)) {
      widget.model.incrementAdImpression(widget.model.imageAdsList[0].id!);
      _countedImpressions.add(widget.model.imageAdsList[0].id!);
    }
  }

  /// Build carousel items - only rebuild if ad list changes
  List<Widget> _buildCarouselItems() {
    if (_cachedCarouselItems != null && _lastAdListLength == widget.model.imageAdsList.length) {
      return _cachedCarouselItems!;
    }

    _lastAdListLength = widget.model.imageAdsList.length;
    _cachedCarouselItems = widget.model.imageAdsList.map((ad) {
      return GestureDetector(
        onTap: () async {
          if (!_countedClicks.contains(ad.id)) {
            widget.model.incrementAdClick(ad.id!);
            _countedClicks.add(ad.id!);
          }
          if (ad.linkUrl.isNotEmpty) {
            if (ad.adType == AdType.whatsapp) {
              openWhatsApp(phone: ad.linkUrl);
            } else if (ad.adType == AdType.instagram) {
              launchInstagram(ad.linkUrl);
            } else if (ad.adType == AdType.jewtube) {
              // Handle JewTube deep link using app_links
              final uri = Uri.parse(ad.linkUrl);
              _dynamicLinkService.handleDeepLink(context, uri);
            } else {
              final uri = Uri.parse(ad.linkUrl);
              if (await canLaunchUrl(uri)) {
                await launchUrl(uri);
              }
            }
          }
        },
        child: SizedBox(
          width: double.infinity,
          child: ClipRRect(
            child: CachedNetworkImage(
              fit: BoxFit.cover,
              imageUrl: AWSPath.adImageUrl(ad.id!),
              errorWidget: (context, url, error) => Container(
                color: MyColors.lightGreyColor,
                height: 200.0,
                child: const Center(child: Icon(Icons.error)),
              ),
            ),
          ),
        ),
      );
    }).toList();

    return _cachedCarouselItems!;
  }

  @override
  Widget build(BuildContext context) {
    return Visibility(
      visible: widget.model.imageAdsList.isNotEmpty,
      child: Column(
        children: [
          SizedBox(
            height: 200.0,
            width: MediaQuery.of(context).size.width,
            child: CarouselSlider(
              items: _buildCarouselItems(),
              options: CarouselOptions(
                scrollDirection: Axis.horizontal,
                autoPlay: true,
                enlargeCenterPage: true,
                viewportFraction: 1.0,
                autoPlayInterval: const Duration(seconds: 10),
                onPageChanged: (index, reason) {
                  widget.model.changeIndex(index);

                  if (!_countedImpressions.contains(widget.model.imageAdsList[index].id)) {
                    widget.model.incrementAdImpression(widget.model.imageAdsList[index].id!);
                    _countedImpressions.add(widget.model.imageAdsList[index].id!);
                  }
                },
              ),
              carouselController: widget.model.carouselController,
            ),
          ),
          // space between
          SizedBox(height: 10.0),
          // swiper indicators
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: List.generate(widget.model.imageAdsList.length, (i) {
              return Container(
                height: 10,
                width: 10,
                margin: const EdgeInsets.only(right: 5.0),
                decoration: BoxDecoration(
                  color: (i == widget.model.currentIndex)
                      ? Colors.red
                      : Colors.red.withOpacity(0.3),
                  borderRadius: BorderRadius.circular(10.0),
                ),
                child: SizedBox(),
              );
            }),
          ),
        ],
      ),
    );
  }
}