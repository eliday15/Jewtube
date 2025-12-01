import 'package:algolia/algolia.dart';

void main() async {
  // Initialize Algolia
  final algolia = Algolia.init(
    applicationId: '8VY198OYNW',
    apiKey: '2bbb583c6beca229053f5f9a5f287864',
  );

  print('=== Determining Duration Unit ===\n');
  
  // Get videos and check their actual duration
  var query = algolia.instance.index('all_videos')
      .query('')
      .setHitsPerPage(10);
  var snap = await query.getObjects();
  
  print('Sample videos with duration analysis:\n');
  
  for (var hit in snap.hits) {
    var title = hit.data['videoTitle'];
    var duration = hit.data['videoduration'];
    
    if (duration != null && duration > 0) {
      double dur = duration is int ? duration.toDouble() : duration;
      
      // Try different units
      double seconds = dur;
      double milliseconds = dur / 1000;
      double microseconds = dur / 1000000;
      
      print('Video: ${title?.toString().substring(0, title.length > 50 ? 50 : title.length)}...');
      print('  Raw value: $dur');
      print('  If seconds: ${(seconds / 60).toStringAsFixed(1)} minutes');
      print('  If milliseconds: ${(milliseconds / 60).toStringAsFixed(1)} minutes');
      print('  If microseconds: ${(microseconds / 60).toStringAsFixed(1)} minutes');
      print('');
    }
  }
  
  // Test with millisecond assumption
  print('\n=== Testing with millisecond conversion ===');
  
  // < 5 minutes = < 300,000 milliseconds
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration < 300000')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('Videos < 5 min (assuming ms): ${snap.nbHits}');
  
  // 5-20 minutes = 300,000 - 1,200,000 milliseconds
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration >= 300000')
      .setNumericFilter('videoduration < 1200000')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('Videos 5-20 min (assuming ms): ${snap.nbHits}');
  
  // 20-60 minutes = 1,200,000 - 3,600,000 milliseconds
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration >= 1200000')
      .setNumericFilter('videoduration < 3600000')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('Videos 20-60 min (assuming ms): ${snap.nbHits}');
  
  // > 60 minutes = > 3,600,000 milliseconds
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration >= 3600000')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('Videos > 60 min (assuming ms): ${snap.nbHits}');
}