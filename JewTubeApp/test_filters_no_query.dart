import 'package:algolia/algolia.dart';

void main() async {
  // Initialize Algolia
  final algolia = Algolia.init(
    applicationId: '8VY198OYNW',
    apiKey: '2bbb583c6beca229053f5f9a5f287864',
  );

  print('=== Testing Filters Without Search Query ===\n');
  
  // Test 1: Get all videos without any filters
  print('1. All videos (no filters, no query):');
  var query = algolia.instance.index('all_videos').query('');
  var snap = await query.getObjects();
  print('   Total: ${snap.nbHits} videos\n');
  
  // Test 2: Duration filter only (no search query)
  print('2. Duration filter only (< 5 minutes):');
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration < 300')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('   Videos < 5 min: ${snap.nbHits} videos');
  if (snap.hits.isNotEmpty) {
    print('   Sample: ${snap.hits.first.data['videoTitle']}');
  }
  
  print('\n3. Duration filter only (20-60 minutes):');
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration >= 1200')
      .setNumericFilter('videoduration < 3600')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('   Videos 20-60 min: ${snap.nbHits} videos');
  if (snap.hits.isNotEmpty) {
    print('   Sample: ${snap.hits.first.data['videoTitle']}');
  }
  
  print('\n4. Duration filter only (> 60 minutes):');
  query = algolia.instance.index('all_videos')
      .query('')
      .setNumericFilter('videoduration >= 3600')
      .facetFilter('isPublic:true');
  snap = await query.getObjects();
  print('   Videos > 60 min: ${snap.nbHits} videos');
  if (snap.hits.isNotEmpty) {
    print('   Sample: ${snap.hits.first.data['videoTitle']}');
  }
  
  // Test 3: Category filter only
  print('\n5. Category filter only:');
  query = algolia.instance.index('all_videos')
      .query('')
      .facetFilter('isPublic:true')
      .facetFilter('category:Torah Classes');
  snap = await query.getObjects();
  print('   Torah Classes: ${snap.nbHits} videos');
  
  // Test 4: Combined filters (no search query)
  print('\n6. Combined filters (Torah Classes + > 60 min):');
  query = algolia.instance.index('all_videos')
      .query('')
      .facetFilter('isPublic:true')
      .facetFilter('category:Torah Classes')
      .setNumericFilter('videoduration >= 3600');
  snap = await query.getObjects();
  print('   Result: ${snap.nbHits} videos');
  
  print('\n=== All tests completed ===');
}