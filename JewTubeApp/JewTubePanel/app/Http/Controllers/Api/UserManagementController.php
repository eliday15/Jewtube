<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Api\FirebaseAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class UserManagementController extends Controller
{
    protected $firebaseAuthService;

    public function __construct(FirebaseAuthService $firebaseAuthService)
    {
        $this->firebaseAuthService = $firebaseAuthService;
    }

    /**
     * Get user details
     */
    public function getUser($uid)
    {
        try {
            $user = $this->firebaseAuthService->getUserObject($uid);
            
            // Convert Firebase User object to array for JSON serialization
            $userData = [
                'uid' => $user->uid,
                'email' => $user->email,
                'emailVerified' => $user->emailVerified,
                'displayName' => $user->displayName,
                'photoUrl' => $user->photoUrl ?? null,
                'phoneNumber' => $user->phoneNumber ?? null,
                'disabled' => $user->disabled,
                'metadata' => [
                    'creationTime' => $user->metadata->createdAt ? $user->metadata->createdAt->format('Y-m-d H:i:s') : null,
                    'lastSignInTime' => $user->metadata->lastLoginAt ? $user->metadata->lastLoginAt->format('Y-m-d H:i:s') : null,
                    'lastRefreshTime' => $user->metadata->lastRefreshAt ? $user->metadata->lastRefreshAt->format('Y-m-d H:i:s') : null,
                ],
                'customClaims' => $user->customClaims ?? [],
                'providerData' => $user->providerData ?? []
            ];
            
            return response()->json([
                'success' => true,
                'user' => $userData
            ]);
        } catch (\Exception $e) {
            Log::error('Error fetching user: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error fetching user details: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update user
     */
    public function updateUser(Request $request, $uid)
    {
        try {
            $request->validate([
                'displayName' => 'nullable|string|max:255',
                'email' => 'nullable|email',
                'password' => 'nullable|string|min:6',
                'phoneNumber' => 'nullable|string',
                'disabled' => 'nullable|boolean'
            ]);

            $properties = [];
            
            if ($request->has('displayName')) {
                $properties['displayName'] = $request->displayName;
            }
            
            if ($request->has('email')) {
                $properties['email'] = $request->email;
            }
            
            if ($request->has('password')) {
                $properties['password'] = $request->password;
            }
            
            if ($request->has('phoneNumber')) {
                $properties['phoneNumber'] = $request->phoneNumber;
            }
            
            if ($request->has('disabled')) {
                $properties['disabled'] = $request->disabled;
            }

            $updatedUser = $this->firebaseAuthService->updateUser($uid, $properties);

            // Convert Firebase User object to array for JSON serialization
            $userData = [
                'uid' => $updatedUser->uid,
                'email' => $updatedUser->email,
                'emailVerified' => $updatedUser->emailVerified,
                'displayName' => $updatedUser->displayName,
                'phoneNumber' => $updatedUser->phoneNumber ?? null,
                'disabled' => $updatedUser->disabled
            ];

            return response()->json([
                'success' => true,
                'message' => 'User updated successfully',
                'user' => $userData
            ]);
        } catch (\Exception $e) {
            Log::error('Error updating user: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete user
     */
    public function deleteUser($uid)
    {
        try {
            $this->firebaseAuthService->deleteUser($uid);
            
            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);
        } catch (\Exception $e) {
            Log::error('Error deleting user: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error deleting user'
            ], 500);
        }
    }

    /**
     * Disable/Enable user
     */
    public function toggleUserStatus($uid)
    {
        try {
            $user = $this->firebaseAuthService->getUserObject($uid);
            $newStatus = !($user->disabled ?? false);
            
            $this->firebaseAuthService->updateUser($uid, [
                'disabled' => $newStatus
            ]);
            
            return response()->json([
                'success' => true,
                'message' => $newStatus ? 'User disabled successfully' : 'User enabled successfully',
                'disabled' => $newStatus
            ]);
        } catch (\Exception $e) {
            Log::error('Error toggling user status: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error updating user status'
            ], 500);
        }
    }
}