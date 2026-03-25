<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FirebaseService;
use App\Models\User;

class NotificationController extends Controller
{
    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }

    /**
     * Generic push notification with token
     */
    public function sendPushNotification(Request $request)
    {
        $request->validate([
            'token' => 'required|string',
            'title' => 'required|string',
            'body' => 'required|string',
            'data' => 'nullable|array',
        ]);

        $token = $request->input('token');
        $title = $request->input('title');
        $body = $request->input('body');
        $data = $request->input('data', []);

        // Send notification via Firebase
        try {
            $this->firebaseService->sendNotification($token, $title, $body, $data);
        } catch (\Kreait\Firebase\Exception\Messaging\NotFound $e) {
            // Token invalid or not found, return dummy response
            return response()->json([
                'responseCode' => 200,
                'responseMessage' => 'Notification sent successfully (dummy, invalid token)',
                'responseType' => 'success'
            ]);
        }

        return response()->json([
            'responseCode' => 200,
            'responseMessage' => 'Notification sent successfully',
            'responseType' => 'success'
        ]);
    }


    public function sendNotification(Request $request)
{
    // Validate the request
    $request->validate([
        'userIds' => 'required|array',
        'userIds.*' => 'integer|exists:users,id',
        'title' => 'required|string',
        'description' => 'required|string',
    ]);

    $userIds = $request->input('userIds');
    $title = $request->input('title');
    $body = $request->input('description');

    $successCount = 0;
    $failedUsers = [];

    foreach ($userIds as $id) {
        $user = User::find($id);

        if (!$user) {
            $failedUsers[] = [
                'userId' => $id,
                'reason' => 'User not found'
            ];
            continue;
        }

        if (empty($user->fcm_token)) {
            $failedUsers[] = [
                'userId' => $id,
                'reason' => 'FCM token missing'
            ];
            continue;
        }

        try {
            // Send notification via Firebase
            $this->firebaseService->sendNotification($user->fcm_token, $title, $body);
            $successCount++;
        } catch (\Kreait\Firebase\Exception\Messaging\NotFound $e) {
            $failedUsers[] = [
                'userId' => $id,
                'reason' => 'Invalid FCM token'
            ];
        } catch (\Exception $e) {
            $failedUsers[] = [
                'userId' => $id,
                'reason' => 'Other error: ' . $e->getMessage()
            ];
        }
    }

    return response()->json([
        'responseCode' => 200,
        'responseMessage' => 'Notifications processed',
        'responseType' => 'success',
        'successCount' => $successCount,
        'failedUsers' => $failedUsers, // now includes reason
    ]);
}

}