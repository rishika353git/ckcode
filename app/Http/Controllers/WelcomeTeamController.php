<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Welcome;
use Illuminate\Support\Facades\Auth;
use App\Models\WelcomeReaction;
use Illuminate\Support\Facades\Validator;
use App\Models\User;
use App\Models\Hashtag;


class WelcomeTeamController extends Controller
{
    private $cardtypes = [
    [
            "id" => 1,
            "card_title" => "Thank you",
            "card_description" => "@Thankyou",
            "card_image" => "upload/card1.png",
            // "created_at" => "2024-07-31T07:47:12.000000Z",
            // "updated_at" => "2024-07-31T07:47:12.000000Z"
        ],
        [
            "id" => 2,
            "card_title" => "Team Player",
            "card_description" => "@Team Player",
            "card_image" => "upload/card2.png",
            // "created_at" => "2024-08-02T05:23:24.000000Z",
            // "updated_at" => "2024-08-02T05:23:24.000000Z"
        ],
        [
            "id" => 3,
            "card_title" => "Great Job",
            "card_description" => "@Great Job",
            "card_image" => "upload/card3.png",
            // "created_at" => "2024-08-03T05:55:11.000000Z",
            // "updated_at" => "2024-08-03T05:55:11.000000Z"
        ],
        [
            "id" => 4,
            "card_title" => "Making Work fun",
            "card_description" => "@Making work fun",
            "card_image" => "upload/card4.png",
            // "created_at" => "2024-08-03T10:39:45.000000Z",
            // "updated_at" => "2024-08-03T10:39:45.000000Z"
        ],
        [
            "id" => 5,
            "card_title" => "Amazing Mentor",
            "card_description" => "@Amazing Mentor",
            "card_image" => "upload/card5.png",
            // "created_at" => "2024-08-03T10:39:45.000000Z",
            // "updated_at" => "2024-08-03T10:39:45.000000Z"
        ],
        [
            "id" => 6,
            "card_title" => "Outside the Box Thinker",
            "card_description" => "@Outside the Box Thinker",
            "card_image" => "upload/card6.png",
            // "created_at" => "2024-08-03T10:41:17.000000Z",
            // "updated_at" => "2024-08-03T10:41:17.000000Z"
        ],
    ];

    public function index()
    {
        return response()->json([
            'responseCode' => '200',
            'responseType' => 'success',
            'cardtype' => $this->cardtypes
        ], 200);
    }

public function getCardById($cardId)
{
    $cardId = (int) $cardId; //  cardId is an integer
    \Log::info('Searching for card with ID:', ['cardId' => $cardId]);
    
    foreach ($this->cardtypes as $card) {
        \Log::info('Checking card:', ['card' => $card]);
        if ((int) $card['id'] === $cardId) { // Cast card['id'] to integer
            \Log::info('Card found:', ['card' => $card]);
            return $card;
        }
    }
    \Log::info('Card not found for ID:', ['cardId' => $cardId]);
    return '';
}


   public function store(Request $request)
{
    // Validation rules
    $validator = Validator::make($request->all(), [
        'user_id' => 'required|exists:users,id',
        'description' => 'required|string',
        'file_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'title' => 'required|string|max:255',
        'welcomes_card_id' => 'integer',
        'hashtags' => 'nullable|string',
        'following_id' => 'nullable|json'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'responseCode' => '400',
            'responseType' => 'error',
            'errors' => $validator->errors()
        ], 400);
    }

    // Prepare initial data
    $data = $request->only([
        'user_id',
        'title',
        'description',
        'hashtags'
    ]);

    $data['post_type'] = (new Welcome())->getTable(); // Sets post_type as 'welcomes'

    // Fetch the predefined welcome card data if provided
    if ($request->filled('welcomes_card_id')) {
        $WelcomesCard = $this->getCardById($request->input('welcomes_card_id'));

        if ($WelcomesCard) {
            $data['welcomes_title'] = $WelcomesCard['card_title'];
            $data['welcomes_description'] = $WelcomesCard['card_description'];
            $data['welcomes_image'] = $WelcomesCard['card_image'];
            $data['welcomes_card_id'] = $WelcomesCard['id'];
        }
    }

    // Handle file_image upload
    if ($request->hasFile('file_image')) {
        $fileImagePath = $request->file('file_image')->store('uploads', 'public');
        $data['file_image'] = $fileImagePath;
    }

    // Process following_id if present
    $followingNames = collect();
    if ($request->filled('following_id')) {
        $followingIds = json_decode($request->input('following_id'), true);

        if (is_array($followingIds)) {
            $data['following_ids'] = $followingIds;

            // Fetch user names
            $followingNames = User::whereIn('id', $followingIds)
                ->get(['id', 'name'])
                ->map(function ($user) {
                    return [
                        'user_name' => $user->name,
                        'user_id' => $user->id,
                    ];
                });
        } else {
            $data['following_ids'] = [];
        }
    } else {
        $data['following_ids'] = [];
    }

    // Filter out null values
    $data = array_filter($data, fn($value) => !is_null($value));

    // Create post (only once!)
    $welcome = Welcome::create($data);

    // Process hashtags if provided
    if ($request->filled('hashtags')) {
        $hashtagsArray = array_map('trim', explode(',', $request->hashtags));

        foreach ($hashtagsArray as $hashtagName) {
            $hashtag = Hashtag::firstOrCreate(['name' => $hashtagName]);
            $hashtag->increment('useCount');
            $welcome->hashtags()->attach($hashtag->id);
        }
    }

    // Return success response
    return response()->json([
        'responseCode' => '200',
        'responseType' => 'success',
        'message' => 'Post created successfully',
        'data' => $welcome,
        'following_id' => $followingNames
    ], 200);
}


  //to show hashtag
public function trendingHashtags()
{
    // Get hashtags sorted by use count in descending order
    $hashtags = Hashtag::orderBy('useCount', 'desc')->get();

    return response()->json($hashtags);
}


public function reaction(Request $request)
{
    // Validate request data
    $validator = Validator::make($request->all(), [
        'post_id' => 'required|exists:welcomes,id',
        'status' => 'required|in:0,1,2', // 0 = no reaction, 1 = upvote, 2 = downvote
    ]);

    if ($validator->fails()) {
        return response()->json([
            'responseCode' => '400',
            'responseMessage' => $validator->errors()->first(),
            'responseType' => 'fail'
        ], 200);
    }

    $userId = Auth::id();
    $postId = $request->post_id;
    $newStatus = $request->status;

    try {
        // Fetch the welcome post
        $post = Welcome::findOrFail($postId);

        // Fetch the latest reaction of this user for this post
        $existingRecord = WelcomeReaction::where('user_id', $userId)
            ->where('post_id', $postId)
            ->latest('created_at')
            ->first();

        // If same reaction already exists, remove it
        if ($existingRecord && $existingRecord->status == $newStatus) {
            if ($newStatus == 1) {
                $post->upvote--;
            } elseif ($newStatus == 2) {
                $post->downvote--;
            }
            $existingRecord->delete();
            $post->save();

            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Error: Status is already set to ' . $newStatus,
                'responseType' => 'fail',
                'data' => $post,
            ], 200);
        }

        $message = '';

        if ($existingRecord) {
            // Adjust counts based on previous reaction
            if ($existingRecord->status == 1) {
                if ($newStatus == 2) { $post->upvote--; $post->downvote++; $message = "like - 1, dislike + 1"; }
                elseif ($newStatus == 0) { $post->upvote--; $message = "like - 1"; }
            } elseif ($existingRecord->status == 2) {
                if ($newStatus == 1) { $post->upvote++; $post->downvote--; $message = "dislike - 1, like + 1"; }
                elseif ($newStatus == 0) { $post->downvote--; $message = "dislike - 1"; }
            } elseif ($existingRecord->status == 0) {
                if ($newStatus == 1) { $post->upvote++; $message = "like + 1"; }
                elseif ($newStatus == 2) { $post->downvote++; $message = "dislike + 1"; }
            }
            $existingRecord->update(['status' => $newStatus]);
        } else {
            // No existing reaction, create new
            if ($newStatus == 1) { $post->upvote++; $message = "like + 1"; }
            elseif ($newStatus == 2) { $post->downvote++; $message = "dislike + 1"; }

            WelcomeReaction::create([
                'post_id' => $postId,
                'user_id' => $userId,
                'status' => $newStatus,
            ]);
        }

        $post->save();

        return response()->json([
            'responseCode' => '200',
            'responseMessage' => 'Status updated successfully',
            'responseType' => 'success',
            'data' => $post,
            'action' => $message,
        ], 200);

    } catch (\Exception $e) {
        return response()->json([
            'responseCode' => '500',
            'responseMessage' => 'Internal Server Error: ' . $e->getMessage(),
            'responseType' => 'fail',
        ], 500);
    }
}




}
