const algoliasearch = require('algoliasearch');

// Initialize Algolia
const client = algoliasearch('8VY198OYNW', '2bbb583c6beca229053f5f9a5f287864');
const index = client.initIndex('all_videos');

async function addUploadTimestamp() {
  console.log('Starting manual re-index to add uploadTimestamp...\n');
  
  try {
    // Search for videos without uploadTimestamp
    const { hits } = await index.search('', { 
      hitsPerPage: 100,
      attributesToRetrieve: ['*']
    });
    
    console.log(`Found ${hits.length} videos to process\n`);
    
    const updates = [];
    let processedCount = 0;
    
    for (const hit of hits) {
      // Skip if already has uploadTimestamp
      if (hit.uploadTimestamp) {
        console.log(`✓ ${hit.videoTitle} already has uploadTimestamp`);
        continue;
      }
      
      // Extract timestamp from uploadTime object
      let uploadTimestamp;
      
      if (hit.uploadTime) {
        if (hit.uploadTime._seconds) {
          uploadTimestamp = hit.uploadTime._seconds;
        } else if (hit.uploadTime.seconds) {
          uploadTimestamp = hit.uploadTime.seconds;
        } else if (typeof hit.uploadTime === 'string') {
          // Try to parse ISO string
          uploadTimestamp = Math.floor(new Date(hit.uploadTime).getTime() / 1000);
        } else {
          // Default to a year ago
          uploadTimestamp = Math.floor((Date.now() - 365 * 24 * 60 * 60 * 1000) / 1000);
        }
      } else {
        // Default to a year ago if no uploadTime
        uploadTimestamp = Math.floor((Date.now() - 365 * 24 * 60 * 60 * 1000) / 1000);
      }
      
      // Prepare update
      updates.push({
        objectID: hit.objectID,
        uploadTimestamp: uploadTimestamp
      });
      
      processedCount++;
      
      // Log progress
      if (processedCount % 10 === 0) {
        console.log(`Processing... ${processedCount} videos`);
      }
    }
    
    if (updates.length > 0) {
      console.log(`\nUpdating ${updates.length} videos with uploadTimestamp...`);
      
      // Update in batches
      const batchSize = 100;
      for (let i = 0; i < updates.length; i += batchSize) {
        const batch = updates.slice(i, i + batchSize);
        await index.partialUpdateObjects(batch);
        console.log(`✓ Updated batch ${Math.floor(i/batchSize) + 1}/${Math.ceil(updates.length/batchSize)}`);
      }
      
      console.log('\n✅ SUCCESS! Videos have been updated with uploadTimestamp');
      console.log('Upload time filters should now work in the app!');
    } else {
      console.log('\nAll videos already have uploadTimestamp or no videos found');
    }
    
    // Verify the update
    console.log('\n=== Verification ===');
    const { hits: verifyHits } = await index.search('', { 
      hitsPerPage: 5,
      filters: 'uploadTimestamp > 0'
    });
    
    console.log(`Found ${verifyHits.length} videos with uploadTimestamp > 0`);
    
    if (verifyHits.length > 0) {
      console.log('\nSample videos with uploadTimestamp:');
      for (const hit of verifyHits.slice(0, 3)) {
        const date = new Date(hit.uploadTimestamp * 1000);
        console.log(`  - ${hit.videoTitle}`);
        console.log(`    uploadTimestamp: ${hit.uploadTimestamp} (${date.toISOString()})`);
      }
    }
    
  } catch (error) {
    console.error('Error:', error.message);
  }
}

addUploadTimestamp();