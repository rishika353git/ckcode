<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\FirebaseService;
use App\Models\User; // <-- Add this


class NotificationController extends Controller
{
    protected $firebaseService;

    public function __construct(FirebaseService $firebaseService)
    {
        $this->firebaseService = $firebaseService;
    }

    // Existing method
    public function sendPushNotification(Request $request)
    {
        $request->validate([
            'token'=>'required|string',
            'title'=>'required|string',
            'body'=>'required|string',
            'data'=>'nullable|array',
        ]);

        $token = $request->input('token');
        $title = $request->input('title');
        $body = $request->input('body');
        $data = $request->input('data',[]);

        $this->firebaseService->sendNotification($token, $title, $body, $data);
        return response()->json(['message'=>'Notification sent successfully']);
    }

    // New method to send notification by user ID
    public function sendNotificationByUserId(Request $request)
    {
        $request->validate([
            'userId' => 'required|integer|exists:users,id',
            'title' => 'required|string',
            'description' => 'required|string',
        ]);

        // Fetch user FCM token
        $user = User::find($request->input('userId'));
        if (!$user || !$user->fcm_token) {
            return response()->json([
                'responseCode' => 404,
                'responseMessage' => 'User or FCM token not found',
                'responseType' => 'error'
            ], 404);
        }

        $title = $request->input('title');
        $body = $request->input('description');

        // Send notification via FirebaseService
        $this->firebaseService->sendNotification($user->fcm_token, $title, $body);

        return response()->json([
            'responseCode' => 200,
            'responseMessage' => 'Notification sent successfully',
            'responseType' => 'success'
        ]);
    }
}
