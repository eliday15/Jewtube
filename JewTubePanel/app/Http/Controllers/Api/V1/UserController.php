<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\PlatformUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    /**
     * Get current user profile
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function me(Request $request)
    {
        try {
            // Get user from Firebase auth middleware (this is a PlatformUser, not Firebase user)
            $user = $request->user();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Get user's subscribed channel IDs (firebase_id for Flutter compatibility)
            $subscribedChannelIds = \App\Models\Subscription::where('user_id', $user->id)
                ->join('platform_channels', 'subscriptions.channel_id', '=', 'platform_channels.id')
                ->pluck('platform_channels.firebase_id')
                ->toArray();

            // The middleware already resolved the user, no need to look up again
            return response()->json([
                'success' => true,
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'firebase_uid' => $user->firebase_uid,
                        'userId' => (string)$user->id,
                        'name' => $user->name ?? $user->display_name, // Maps to firstname in AppUser.fromApi
                        'email' => $user->email,
                        'isadmin' => $user->is_admin ?? false, // Key field for admin menu
                        'profileurl' => $user->photo_url,
                        'subscribedTo' => $subscribedChannelIds, // Channel IDs the user is subscribed to
                        'created_at' => $user->created_at,
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching user profile: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch user profile',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Update current user profile
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateProfile(Request $request)
    {
        try {
            $firebaseUser = $request->user();

            if (!$firebaseUser) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            $user = PlatformUser::where('firebase_uid', $firebaseUser->uid)->first();

            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            // Validate and update allowed fields
            $validated = $request->validate([
                'name' => 'sometimes|string|max:255',
                // Add other updatable fields here
            ]);

            $user->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'Profile updated successfully',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'firebase_uid' => $user->firebase_uid,
                        'name' => $user->name,
                        'email' => $user->email,
                        'isadmin' => $user->is_admin ?? false,
                        'created_at' => $user->created_at,
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error updating user profile: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Failed to update profile',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }
}
