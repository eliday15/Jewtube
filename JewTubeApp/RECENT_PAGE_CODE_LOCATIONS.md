# Recent Page - Exact Code Locations

## File Tree Structure

```
jewtubefiestore-abdullah_work/
└── lib/
    └── screens/
        └── explore/
            ├── explore_screen.dart                     (Main Explore tab)
            ├── explore_navigator.dart                 (Route handler)
            ├── single_category_all_videos_screen.dart (Recent/Popular/Category view)
            └── local_widgets/
                └── single_category_videoList_tile.dart (Video tile)
```

## 1. Horizontal Recent Section in Explore Screen

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/explore_screen.dart`

**Lines 69-71**: Building Recent Videos Query

```dart
69→    // Build the base query for recent videos
70→    Query recentVideosBaseQuery = FirebasePath.allVideosC
71→        .where('isPublic', isEqualTo: true)
72→        .orderBy('uploadTime', descending: true);
```

**Lines 343-444**: Displaying Recent Videos Section

```dart
343→                // Heading: Recent Videos and VideosListView
344→                Column(
345→                  crossAxisAlignment: CrossAxisAlignment.start,
346→                  children: [
347→                    Padding(
348→                      padding:
349→                      const EdgeInsets.symmetric(horizontal: 16.0),
350→                      child: Row(
351→                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
352→                        children: [
353→                          Text(
354→                            'Recent Videos',
355→                            style: TextStyle(
356→                              fontWeight: FontWeight.bold,
357→                              fontSize: 20.0,
358→                            ),
359→                          ),
360→                          Padding(
361→                            padding: const EdgeInsets.only(right: 10.0),
362→                            child: GestureDetector(
363→                              onTap: () {
364→                                Navigator.pushNamed(
365→                                  context,
366→                                  SingleCategoryVideoRoute,
367→                                  arguments: [false, null, 'recent'],  // ← KEY PARAMETER
368→                                );
369→                              },
370→                              child: Text(
371→                                'View All',
372→                                style: TextStyle(
373→                                  fontWeight: FontWeight.bold,
374→                                  fontSize: 13.0,
375→                                  color: Theme.of(context).hintColor,
376→                                ),
377→                              ),
378→                            ),
379→                          ),
380→                        ],
381→                      ),
382→                    ),
383→                    SizedBox(height: 20.0),
384→                    // Horizontal recent watch videos list
385→                    SizedBox(
386→                      height: 200.0,
387→                      child: ScrollConfiguration(
388→                        behavior: ScrollBehavior(),
389→                        child: PaginateFirestore(
390→                          padding: EdgeInsets.only(left: 16.0),
391→                          scrollDirection: Axis.horizontal,
392→                          itemBuilder: (context, docSnap, index) {
393→                            final video = Video.fromJson(
394→                              docSnap[index].data(),
395→                              videoid: docSnap[index].id,
396→                              reference: docSnap[index].reference,
397→                            );
398→                            final channel = videoPlayModel.getChannelFromCache(video.channelID);
399→
400→                            if (channel != null) {
401→                              return Padding(
402→                                padding: const EdgeInsets.only(right: 10.0),
403→                                child: CustomVideosTile(video: video, channel: channel),
404→                              );
405→                            }
406→
407→                            // Use FutureBuilder to fetch channel asynchronously
408→                            return FutureBuilder(
409→                              future: videoPlayModel.getChannelWithCache(video.channelID),
410→                              builder: (context, AsyncSnapshot<Channel> snapshot) {
411→                                if (snapshot.connectionState == ConnectionState.waiting) {
412→                                  return const Center(child: CircularProgressIndicator());
413→                                }
414→                                if (snapshot.hasError) {
415→                                  return Center(child: Text('Error fetching channel'));
416→                                }
417→                                if (!snapshot.hasData || snapshot.data == null) {
418→                                  return Center(child: Text('Channel data not found'));
419→                                }
420→
421→                                final channel = snapshot.data!;
422→                                return Padding(
423→                                  padding: const EdgeInsets.only(right: 10.0),
423→                                  child: CustomVideosTile(video: video, channel: channel),
424→                                );
425→                              },
426→                            );
427→                          },
428→                          query: recentVideosQuery,  // ← Uses recent videos query
429→                          itemBuilderType: PaginateBuilderType.listView,
430→                          itemsPerPage: 6,
431→                          initialLoader:
432→                          const Center(child: spinkitcircle),
433→                          bottomLoader:
434→                          const Center(child: spinkitcircle),
435→                        ),
436→                      ),
437→                    ),
438→                  ],
439→                ),
440→            ],
441→          ),
442→        ),
443→      ),
444→    );
```

## 2. Navigation Route Handler

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/explore_navigator.dart`

**Lines 40-56**: SingleCategoryVideoRoute handling

```dart
40→              case SingleCategoryVideoRoute:
41→                {
42→                  var navigationInfo = settings.arguments as List<Object?>;
43→                  var isCategorySelected = navigationInfo[0] as bool;
44→                  var categoryName = navigationInfo[1] as String?;
45→                  var videosType = navigationInfo[2] as String?;
46→
47→                  // debugPrint("isCategorySelected: $isCategorySelected");
48→                  // debugPrint("categoryName: $categoryName");
49→                  // debugPrint("videosType: $videosType");
50→
51→                  return SingleCategoryVideosScreen(
52→                    isCategorySelected: isCategorySelected,
53→                    categoryName: categoryName,
54→                    videosType: videosType,
55→                  );
56→                }
```

## 3. Recent Page Full Screen Implementation

**File**: `/Users/ech/Documents/Programacion/Jewtube/jewtubefiestore-abdullah_work/lib/screens/explore/single_category_all_videos_screen.dart`

**Lines 17-31**: Screen Class Definition

```dart
17→class SingleCategoryVideosScreen extends StatefulWidget {
18→  final String? categoryName;
19→  final String? videosType;
20→  final bool isCategorySelected;
21→
22→  SingleCategoryVideosScreen({
23→    required this.isCategorySelected,
24→    this.categoryName,
25→    this.videosType,
26→  });
27→
28→  @override
29→  State<SingleCategoryVideosScreen> createState() =>
30→      _SingleCategoryVideosScreenState();
31→}
```

**Lines 36-61**: Query Building Logic

```dart
36→  @override
37→  Widget build(BuildContext context) {
38→    final selectedLanguages = SharedPreferencesService.instance.languageFilter;
39→
40→    // Helper function to create Firestore queries for multiple languages
41→    Query _buildQueryForLanguages(Query baseQuery, List<String> languages) {
42→      if (languages.isEmpty || languages.contains('All')) {
43→        return baseQuery;
44→      }
45→      return baseQuery.where('language', whereIn: languages);
46→    }
47→
48→    // Build the base query depending on whether a category is selected and the video type
49→    Query baseQuery;
50→    if (widget.isCategorySelected) {
51→      baseQuery = FirebasePath.allVideosC
52→          .where('isPublic', isEqualTo: true)
53→          .where('category', isEqualTo: widget.categoryName)
54→          .orderBy('uploadTime', descending: true);
55│    } else {
56→      baseQuery = FirebasePath.allVideosC
57→          .where('isPublic', isEqualTo: true)
58→          .orderBy(widget.videosType == 'popular' ? 'views' : 'uploadTime', descending: true);
59│    }
60→
61→    // Add language filters to the query
62→    final query = _buildQueryForLanguages(baseQuery, selectedLanguages);
```

**KEY LINE 58**: The sorting decision

```dart
.orderBy(widget.videosType == 'popular' ? 'views' : 'uploadTime', descending: true)
```

This single line determines:
- If `videosType == 'popular'`: Sort by `views` descending (most viewed first)
- Otherwise (including 'recent'): Sort by `uploadTime` descending (newest first)

**Lines 65-83**: App Bar with Dynamic Title

```dart
65→    return Scaffold(
66→      appBar: AppBar(
67→        backgroundColor: Theme.of(context).scaffoldBackgroundColor,
68→        leading: IconButton(
69→          icon: Icon(Icons.adaptive.arrow_back,
70│              color: Theme.of(context).colorScheme.secondary),
71→          onPressed: () => Navigator.pop(context),
72│        ),
73→        title: Text(
74→          widget.isCategorySelected
75│              ? widget.categoryName!
76│              : (widget.videosType == 'popular')
77│              ? 'Popular'
78│              : 'Recent',  // ← Shows "Recent" title when videosType != 'popular'
79→          style: TextStyle(color: Theme.of(context).colorScheme.secondary),
80→        ),
81→        centerTitle: true,
82→        elevation: kAppBarElevation,
83→      ),
```

**Lines 84-158**: Pagination and Display

```dart
84→      body: SingleChildScrollView(
85│        child: Column(
86│          children: [
87│            Container(
88│              padding: EdgeInsets.symmetric(vertical: 10.0, horizontal: 20.0),
89│              height: MediaQuery.of(context).size.height * 0.88,
90│              child: PaginateFirestore(
91│                itemBuilder: (context, documentSnapshots, index) {
92│                  final singleVideo = Video.fromJson(
93│                    documentSnapshots[index].data(),
94│                    videoid: documentSnapshots[index].id,
95│                    reference: documentSnapshots[index].reference,
96│                  );
97│                  final channel = videoPlayModel.getChannelFromCache(singleVideo.channelID);
98│
99│                  bool isLastItem = index == documentSnapshots.length - 1;
100│
101│                  if (isLastItem) {
102│                    return SizedBox(height: 100);
103│                  }
104│
105│                  if (channel != null) {
106│                    return Padding(
107│                      padding: const EdgeInsets.only(bottom: 16.0),
108│                      child: SingleCategoryVideoListTile(
109│                        video: singleVideo,
110│                        channel: channel,
111│                      ),
112│                    );
113│                  }
114│
115│                  // Using FutureBuilder for the asynchronous fetching of channel data
116│                  return FutureBuilder(
117│                    future: videoPlayModel.getChannelWithCache(singleVideo.channelID),
118│                    builder: (context, AsyncSnapshot<Channel> snapshot) {
119│                      if (snapshot.connectionState == ConnectionState.waiting) {
120│                        return Container(width: 0, height: 0, color: Colors.red,);
121│                      }
122│                      if (snapshot.hasError) {
123│                        print('Error loading channel: ${snapshot.error}');
124│                        return Center(child: Text('Error loading channel'));
125│                      }
126│                      if (!snapshot.hasData) {
127│                        return Center(child: Text('No channel data found'));
128│                      }
129│
130│                      final channel = snapshot.data!;
131│                      return Padding(
132│                        padding: const EdgeInsets.only(bottom: 16.0),
133│                        child: SingleCategoryVideoListTile(
134│                          video: singleVideo,
135│                          channel: channel,
136│                        ),
137│                      );
138│                    },
139│                  );
140│                },
141│                query: query,           // ← Uses the sorted query
142│                itemBuilderType: PaginateBuilderType.listView,
143│                isLive: true,           // ← Real-time updates enabled
144│                itemsPerPage: 50,       // ← 50 items per page
145│                initialLoader: const Center(child: spinkitcircle),
146│                bottomLoader: const Center(child: spinkitcircle),
147│                onEmpty: Center(child: Text(S.of(context).no_video_found)),
148│              ),
149│            ),
150│          ],
151│        ),
152│      ),
153│    );
154│  }
155│}
```

## Summary of Key Code Locations

| Component | File | Lines | Purpose |
|-----------|------|-------|---------|
| Recent Videos Query | explore_screen.dart | 69-72 | Builds query for horizontal list |
| View All Button | explore_screen.dart | 362-378 | Navigates with params: [false, null, 'recent'] |
| Recent Section Display | explore_screen.dart | 343-444 | Horizontal scrollable section |
| Route Handler | explore_navigator.dart | 40-56 | Routes arguments to screen |
| Query Decision Logic | single_category_all_videos_screen.dart | 48-62 | Chooses sort order |
| **SORT LOGIC** | single_category_all_videos_screen.dart | **58** | **`.orderBy(...'uploadTime'...)`** |
| App Title | single_category_all_videos_screen.dart | 73-80 | Displays "Recent" title |
| Pagination | single_category_all_videos_screen.dart | 90-148 | Shows 50 videos per page |

## Parameter Flow

```
User taps "View All"
        ↓
Navigator.pushNamed(
  context,
  SingleCategoryVideoRoute,
  arguments: [false, null, 'recent']  ← THREE PARAMETERS
)
        ↓
ExploreNavigator.onGenerateRoute
        ↓
Extract parameters:
  - isCategorySelected = false
  - categoryName = null
  - videosType = 'recent'
        ↓
Create SingleCategoryVideosScreen(
  isCategorySelected: false,
  categoryName: null,
  videosType: 'recent'
)
        ↓
Build query logic (line 58):
  Since isCategorySelected == false AND videosType != 'popular'
  → orderBy('uploadTime', descending: true)
        ↓
App displays "Recent" with newest videos first
```

## All Three Views Using Same Screen

```
Recent:   arguments: [false, null, 'recent']     → orderBy('uploadTime')
Popular:  arguments: [false, null, 'popular']    → orderBy('views')
Category: arguments: [true, categoryName, null]  → orderBy('uploadTime') + category filter
```

