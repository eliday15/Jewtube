import 'package:algolia/algolia.dart';

void main() async {
  // Initialize Algolia
  final algolia = Algolia.init(
    applicationId: '8VY198OYNW',
    apiKey: '2bbb583c6beca229053f5f9a5f287864',
  );

  print('=== Checking Video Duration Values ===\n');
  
  // Get a sample of videos to see their duration values
  var query = algolia.instance.index('all_videos')
      .query('')
      .setHitsPerPage(100);
  var snap = await query.getObjects();
  
  print('Analyzing ${snap.hits.length} videos...\n');
  
  Map<String, int> durationCategories = {
    '< 5 min (< 300s)': 0,
    '5-20 min (300-1200s)': 0,
    '20-60 min (1200-3600s)': 0,
    '> 60 min (> 3600s)': 0,
    'null or 0': 0,
  };
  
  List<double> durations = [];
  
  for (var hit in snap.hits) {
    var duration = hit.data['videoduration'];
    
    if (duration == null || duration == 0) {
      durationCategories['null or 0'] = durationCategories['null or 0']! + 1;
    } else {
      double dur = duration is int ? duration.toDouble() : duration;
      durations.add(dur);
      
      if (dur < 300) {
        durationCategories['< 5 min (< 300s)'] = durationCategories['< 5 min (< 300s)']! + 1;
      } else if (dur < 1200) {
        durationCategories['5-20 min (300-1200s)'] = durationCategories['5-20 min (300-1200s)']! + 1;
      } else if (dur < 3600) {
        durationCategories['20-60 min (1200-3600s)'] = durationCategories['20-60 min (1200-3600s)']! + 1;
      } else {
        durationCategories['> 60 min (> 3600s)'] = durationCategories['> 60 min (> 3600s)']! + 1;
      }
    }
  }
  
  print('Duration Distribution:');
  durationCategories.forEach((key, value) {
    print('  $key: $value videos');
  });
  
  if (durations.isNotEmpty) {
    durations.sort();
    print('\nDuration Statistics:');
    print('  Min: ${durations.first} seconds (${(durations.first / 60).toStringAsFixed(1)} min)');
    print('  Max: ${durations.last} seconds (${(durations.last / 60).toStringAsFixed(1)} min)');
    print('  Median: ${durations[durations.length ~/ 2]} seconds');
    
    print('\nFirst 5 durations:');
    for (int i = 0; i < 5 && i < durations.length; i++) {
      print('  ${durations[i]} seconds (${(durations[i] / 60).toStringAsFixed(1)} min)');
    }
    
    print('\nLast 5 durations:');
    for (int i = durations.length - 5; i < durations.length && i >= 0; i++) {
      print('  ${durations[i]} seconds (${(durations[i] / 60).toStringAsFixed(1)} min)');
    }
  }
  
  // Now test specific queries
  print('\n=== Testing Specific Duration Filters ===');
  
  // Test for videos with duration = 0 or null
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration = 0')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('\nVideos with duration = 0: ${snap.nbHits}');
  
  // Test for videos with any duration > 0
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration > 0')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('Videos with duration > 0: ${snap.nbHits}');
}