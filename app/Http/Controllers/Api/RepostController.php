<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\Repost;
use App\Models\User;   // <--- ADD THIS

use App\Models\ForumNormalPost;
use App\Models\ForumOfflineEventPost;
use App\Models\ForumOnlineEventPost;
use App\Models\ForumPollPost;       
use App\Models\Kudo;
use App\Models\Welcome;
use App\Models\Certificate;
use App\Models\NewPosition;
use App\Models\Education;
use App\Models\WorkAnniversary;
use App\Models\Services;
use App\Models\Poll;
use App\Models\Post; 

use App\Models\RepostReaction;
use App\Traits\PostTypeResolver; // 👈 import trait


class RepostController extends Controller
{

use PostTypeResolver; // 👈 use trait
 public function store(Request $request)
    {
        try {
            $repost = Repost::create([
                'user_id'     => auth()->id(),
                'post_id'     => $request->post_id,
                'description' => $request->description,
                'post_type'   => $request->post_type,
            ]);

            return response()->json([
                'responseCode'    => "200",
                'responseMessage' => "Repost created successfully",
                'responseType'    => "success",
                'data'            => $repost
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'responseCode'    => "500",
                'responseMessage' => "Internal Server Error: " . $e->getMessage(),
                'responseType'    => "fail"
            ], 500);
        }
    }

    // ✅ Define getOriginalPost if you need it
    public function getOriginalPost($postId)
    {
        $post = Post::find($postId); // Assuming your main posts are in "posts" table

        if (!$post) {
            return response()->json([
                'responseCode'    => "404",
                'responseMessage' => "Post not found",
                'responseType'    => "fail"
            ], 404);
        }

        return response()->json([
            'responseCode'    => "200",
            'responseMessage' => "Original Post fetched successfully",
            'responseType'    => "success",
            'data'            => $post
        ], 200);
    }




}
