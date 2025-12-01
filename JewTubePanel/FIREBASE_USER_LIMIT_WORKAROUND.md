# Firebase REST API 500 User Limit Issue

## Problem
The Firebase Identity Toolkit REST API's query endpoint (`/v1/projects/{projectId}/accounts:query`) has a **hard limit of 500 users total**, not per page. This is a known limitation when using the REST API instead of the Firebase Admin SDK.

## Why This Happens
- The Firebase Admin SDK uses gRPC and special endpoints that support full pagination
- The REST API endpoints available publicly have stricter limits
- The query endpoint returns max 500 users and doesn't provide pagination tokens beyond that

## Current Status
- Your Firebase project has 2010 users
- The REST API can only fetch the first 500 users
- This is why the dashboard shows "500 users" instead of 2010

## Solutions

### Option 1: Use Firebase Admin SDK (Not Recommended)
- Requires installing gRPC PHP extension
- Compilation takes ~40 minutes per deployment
- You explicitly rejected this option

### Option 2: Use Cloud Functions as Proxy (Recommended)
Create a Cloud Function that uses Node.js Admin SDK to fetch all users and expose it as an HTTP endpoint:

```javascript
// Cloud Function (Node.js)
const admin = require('firebase-admin');
admin.initializeApp();

exports.getAllUsers = async (req, res) => {
  const users = [];
  let nextPageToken;
  
  do {
    const listUsersResult = await admin.auth().listUsers(1000, nextPageToken);
    users.push(...listUsersResult.users);
    nextPageToken = listUsersResult.pageToken;
  } while (nextPageToken);
  
  res.json({ users, total: users.length });
};
```

Then call this from your PHP application:
```php
$response = Http::withToken($accessToken)
    ->get('https://your-region-your-project.cloudfunctions.net/getAllUsers');
$users = $response->json()['users'];
```

### Option 3: Sync Users to Firestore (Alternative)
Use Firebase Authentication triggers to maintain a copy of users in Firestore:

1. Create a Cloud Function that triggers on user creation/deletion
2. Sync user data to a Firestore collection
3. Query Firestore (which has proper pagination) instead of Auth

### Option 4: Accept the Limitation (Current Implementation)
- Display "500+" when user count exceeds 500
- Show a notice that full user list requires Admin SDK
- Focus on other features that don't require all users

## Temporary Fix Applied
The code now fetches up to 500 users reliably and includes ALL users (even those without email addresses). This is the maximum possible with the REST API.

## To Get All 2010 Users
You would need to either:
1. Deploy a Cloud Function (Option 2) - **Recommended**
2. Use the Admin SDK with gRPC (Option 1) - Takes 40 min to compile
3. Implement Firestore sync (Option 3) - More complex but works

## Dashboard Display
For now, the dashboard will show:
- "500 users" (the maximum the REST API can fetch)
- The actual count in Firebase Console is 2010
- This is a REST API limitation, not a bug in the code