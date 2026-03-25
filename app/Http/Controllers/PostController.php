<?php
namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Poll;
use App\Models\Choice;
use App\Models\Kudo;
use App\Models\Welcome;
use App\Models\Certificate;
use App\Models\NewPosition;
use App\Models\Education;
use App\Models\WorkAniversary;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Models\Repost;
use App\Models\ForumNormalPost;
use App\Models\ForumOnlineEventPost;
use App\Models\ForumPollPost;
use App\Models\WorkAnniversary;
use App\Models\PollReaction;
use App\Models\RepostReaction;
use App\Models\KudosReaction;
use App\Models\Hashtag;  

use App\Models\ServiceReaction;
use App\Models\WelcomeReaction;
use App\Models\ForumNormalPostReaction;
use App\Models\ForumOfflineEventPostReaction;
use App\Models\ForumOfflineEventPost;
use App\Models\ForumOnlineEventPostReaction;
use App\Models\CertificateReaction;
use App\Models\NewPositionReaction;
use App\Models\EducationReaction;
use App\Models\WorkAniversaryReaction;
use App\Models\Services;
use \App\Traits\PostTypeResolver;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;



use Illuminate\Support\Facades\Auth;


class PostController extends Controller
{

     use PostTypeResolver;


     
     public function getPosts(Request $request)
{
    try {
        $page = (int) $request->get('page', 1);
        $limit = (int) $request->get('limit', 10);
        $fetchLimit = $limit * 5;
        $offset = 0;

        $tables = [
            'forum_normal_post',
            'forum_offline_event_post',
            'forum_online_event_post',
            'forum_poll_post',
            'kudos',
            'welcomes',
            'certificates',
            'new_positions',
            'education',
            'workaniversary',
            'services',
            'polls',
        ];

        $all_posts = [];
        $total = 0;

        // ✅ Fetch all tables
        foreach ($tables as $table) {
            $result = $this->fetchPosts($table, $fetchLimit, $offset, true);
            if (is_array($result) && isset($result['data']) && is_array($result['data'])) {
                // Add type to each post (important for repost filtering)
                foreach ($result['data'] as &$post) {
                    $post['type'] = $table; 
                }
                unset($post);

                $all_posts = array_merge($all_posts, $result['data']);
                $total += (int) ($result['total'] ?? 0);
            }
        }

        // ✅ Latest posts first
        usort($all_posts, function ($a, $b) {
            return strtotime($b['created_at']) <=> strtotime($a['created_at']);
        });

        // ✅ Pagination
        $paginatedPosts = array_slice($all_posts, ($page - 1) * $limit, $limit);

        $user_ids = array_filter(array_unique(array_column($paginatedPosts, 'user_id')));
        $users = User::whereIn('id', $user_ids)->get()->keyBy('id');

        $post_ids = array_column($paginatedPosts, 'id');

        // ✅ Reposts fetch with type+id check
        $reposts = Repost::with('user')
            ->whereIn('post_id', $post_ids)
            ->get()
            ->groupBy(function($repost) {
                return $repost->post_type . '_' . $repost->post_id; // unique key
            });

        $formatted = array_map(function ($post) use ($users, $reposts) {
            $user = $users->get($post['user_id']);

            // ✅ hashtags ko array bana do
            if (!is_array($post['hashtags'])) {
                $post['hashtags'] = $post['hashtags'] ? [$post['hashtags']] : [];
            }

            // ✅ files ko array banado
            if (isset($post['files']) && !is_array($post['files'])) {
                $post['files'] = json_decode($post['files'], true) ?: [];
            }

            // ✅ Reposted data only if type+id match
            $reposted_data = [];
            $key = $post['type'] . '_' . $post['id'];
            if (isset($reposts[$key])) {
                foreach ($reposts[$key] as $repost) {
                    $reposted_data[] = [
                        'repost_id' => $repost->id,
                        'posts_data' => $post,
                        'user_data' => [
                            'id' => $repost->user->id ?? $repost->user_id,
                            'user_id' => $repost->user_id,
                            'name' => $repost->user->name ?? '',
                            'email' => $repost->user->email ?? '',
                            'profile' => $repost->user->profile ?? '',
                            'bannerImage' => $repost->user->bannerImage ?? '',
                            'description' => $repost->description,
                            'created_at' => $repost->created_at,
                            'updated_at' => $repost->updated_at
                        ]
                    ];
                }
            }

            return [
                'postdata' => $post,
                'userdata' => [
                    'name' => $user->name ?? '',
                    'email' => $user->email ?? '',
                    'profile' => $user->profile ?? '',
                    'bannerImage' => $user->bannerImage ?? '',
                ],
                'reposted_data' => $reposted_data // empty array if no reposts
            ];
        }, $paginatedPosts);

        return response()->json([
            'responseCode' => '200',
            'responseMessage' => 'Posts fetched successfully',
            'responseType' => 'success',
            'data' => $formatted,
            'total' => $total,
            'current_page' => $page,
            'per_page' => $limit,
            'last_page' => ceil($total / $limit),
        ]);

    } catch (\Throwable $e) {
        logger()->error('Error in getPosts()', [
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong while fetching posts.',
            'error' => $e->getMessage(),
        ], 500);
    }
}












public function getHashtagPost(Request $request)
{
    try {
        $hashtag = $request->get('hashtag');
        if (!$hashtag) {
            return response()->json([
                'responseCode' => 400,
                'responseMessage' => 'Hashtag is required.',
                'responseType' => 'error'
            ], 400);
        }

        $page = (int) $request->get('page', 1);
        $limit = (int) $request->get('limit', 10);
        $fetchLimit = $limit * 5;

        $tables = [
            'forum_normal_post',
            'forum_offline_event_post',
            'forum_online_event_post',
            'forum_poll_post',
            'kudos',
            'welcomes',
            'certificates',
            'new_positions',
            'education',
            'workaniversary',
            'services',
            'polls',
        ];

        $all_posts = [];

        foreach ($tables as $table) {
            $result = $this->fetchPosts($table, $fetchLimit, 0, true);

            if (is_array($result) && isset($result['data'])) {
                foreach ($result['data'] as &$post) {
                    $post['type'] = $table;

                    // Make hashtags array
                    if (!is_array($post['hashtags'])) {
                        $post['hashtags'] = $post['hashtags'] ? [$post['hashtags']] : [];
                    }
                }

                // Filter by hashtag (case-insensitive)
                $filtered = array_filter($result['data'], function ($post) use ($hashtag) {
                    return in_array("#" . strtolower($hashtag), array_map('strtolower', $post['hashtags']));
                });

                $all_posts = array_merge($all_posts, $filtered);
            }
        }

        // Sort by latest
        usort($all_posts, function ($a, $b) {
            return strtotime($b['created_at']) <=> strtotime($a['created_at']);
        });

        // Paginate
        $paginatedPosts = array_slice($all_posts, ($page - 1) * $limit, $limit);
        $user_ids = array_filter(array_unique(array_column($paginatedPosts, 'user_id')));
        $users = User::whereIn('id', $user_ids)->get()->keyBy('id');

        $formatted = array_map(function ($post) use ($users) {
            $user = $users->get($post['user_id']);

            if (isset($post['files']) && !is_array($post['files'])) {
                $post['files'] = json_decode($post['files'], true) ?: [];
            }

            return [
                'postdata' => $post,
                'userdata' => [
                    'name' => $user->name ?? '',
                    'email' => $user->email ?? '',
                    'profile' => $user->profile ?? '',
                    'bannerImage' => $user->bannerImage ?? '',
                ],
                'reposted_data' => [] // optional
            ];
        }, $paginatedPosts);

        return response()->json([
            'responseCode' => 200,
            'responseMessage' => 'Posts with hashtag fetched successfully',
            'responseType' => 'success',
            'data' => $formatted,
            'total' => count($all_posts),
            'current_page' => $page,
            'per_page' => $limit,
            'last_page' => ceil(count($all_posts) / $limit),
        ]);

    } catch (\Throwable $e) {
        logger()->error('Error in getHashtagPosts()', [
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong while fetching hashtag posts.',
            'error' => $e->getMessage(),
        ], 500);
    }
}


// public function getPostById(Request $request)
// {
//     try {
//         $post_id = $request->get('post_id');
//         $post_type = $request->get('type'); // same as table name

//         if (!$post_id || !$post_type) {
//             return response()->json([
//                 'responseCode' => 400,
//                 'responseMessage' => 'post_id and type are required.',
//                 'responseType' => 'error',
//                 'data' => [],
//             ], 400);
//         }

//         // Validate table exists
//         if (!\Schema::hasTable($post_type)) {
//             return response()->json([
//                 'responseCode' => 404,
//                 'responseMessage' => "Table '$post_type' does not exist.",
//                 'responseType' => 'error',
//                 'data' => [],
//             ], 404);
//         }

//         // Fetch the post
//         $postData = $this->fetchPosts($post_type, 1, 0, true)['data'];
//         $post = collect($postData)->firstWhere('id', $post_id);

//         if (!$post) {
//             return response()->json([
//                 'responseCode' => 404,
//                 'responseMessage' => 'Post not found.',
//                 'responseType' => 'error',
//                 'data' => [],
//             ], 404);
//         }

//         $user = User::find($post['user_id']);

//         // Hashtags as array
//         if (!is_array($post['hashtags'])) {
//             $post['hashtags'] = $post['hashtags'] ? [$post['hashtags']] : [];
//         }

//         // Files as array
//         if (isset($post['files']) && !is_array($post['files'])) {
//             $post['files'] = json_decode($post['files'], true) ?: [];
//         }

//         // Reposts
//         $reposts = Repost::with('user')
//             ->where('post_id', $post_id)
//             ->where('post_type', $post_type)
//             ->get();

//         $reposted_data = $reposts->map(function($repost) use ($post) {
//             return [
//                 'repost_id' => $repost->id,
//                 'posts_data' => $post,
//                 'user_data' => [
//                     'id' => $repost->user->id ?? $repost->user_id,
//                     'user_id' => $repost->user_id,
//                     'name' => $repost->user->name ?? '',
//                     'email' => $repost->user->email ?? '',
//                     'profile' => $repost->user->profile ?? '',
//                     'bannerImage' => $repost->user->bannerImage ?? '',
//                     'description' => $repost->description,
//                     'created_at' => $repost->created_at,
//                     'updated_at' => $repost->updated_at,
//                 ]
//             ];
//         })->toArray();

//         $formatted = [
//             [
//                 'postdata' => $post,
//                 'userdata' => [
//                     'name' => $user->name ?? '',
//                     'email' => $user->email ?? '',
//                     'profile' => $user->profile ?? '',
//                     'bannerImage' => $user->bannerImage ?? '',
//                 ],
//                 'reposted_data' => $reposted_data
//             ]
//         ];

//         return response()->json([
//             'responseCode' => '200',
//             'responseMessage' => 'Post fetched successfully',
//             'responseType' => 'success',
//             'data' => $formatted,
//             'total' => 1,
//             'current_page' => 1,
//             'per_page' => 1,
//             'last_page' => 1,
//         ]);

//     } catch (\Throwable $e) {
//         logger()->error('Error in getPostById()', [
//             'error' => $e->getMessage(),
//         ]);

//         return response()->json([
//             'success' => false,
//             'message' => 'Something went wrong while fetching post.',
//             'error' => $e->getMessage(),
//         ], 500);
//     }
// }


public function getPostById(Request $request)
{
    try {
        // 1️⃣ Get parameters
        $postId = (int) $request->query('id');           // ID of the post
        $postType = $request->query('post_type');        // Type of post

        // 2️⃣ Validate
        if (empty($postId) || empty($postType)) {
            return response()->json([
                'responseCode' => '400',
                'responseMessage' => 'Missing id or post_type parameter.',
                'responseType' => 'error',
                'data' => null,
            ], 400);
        }

        // 3️⃣ All valid tables (same as getPosts)
        $tables = [
            'forum_normal_post',
            'forum_offline_event_post',
            'forum_online_event_post',
            'forum_poll_post',
            'kudos',
            'welcomes',
            'certificates',
            'new_positions',
            'education',
            'workaniversary',
            'services',
            'polls',
        ];

        if (!in_array($postType, $tables)) {
            return response()->json([
                'responseCode' => '404',
                'responseMessage' => 'Invalid post_type.',
                'responseType' => 'error',
                'data' => null,
            ], 404);
        }

        // 4️⃣ Fetch posts using same fetchPosts logic as getPosts
        $allPosts = [];
        $result = $this->fetchPosts($postType, 100, 0, true); // fetch enough posts
        if (!empty($result['data'])) {
            foreach ($result['data'] as $post) {
                $post['type'] = $postType; // ensure type key exists
                $allPosts[] = $post;
            }
        }

        // 5️⃣ Filter by post ID
        $postArray = array_filter($allPosts, fn($p) => $p['id'] == $postId);
        if (empty($postArray)) {
            return response()->json([
                'responseCode' => '404',
                'responseMessage' => 'Post not found.',
                'responseType' => 'error',
                'data' => null,
            ], 404);
        }

        $post = array_values($postArray)[0];

        // 6️⃣ Fetch user data
        $user = isset($post['user_id']) ? User::find($post['user_id']) : null;

        // 7️⃣ Fetch reposts
        $reposts = Repost::with('user')
            ->where('post_type', $postType)
            ->where('post_id', $postId)
            ->get()
            ->groupBy(function($repost) {
                return $repost->post_type . '_' . $repost->post_id;
            });

        $reposted_data = [];
        $key = $postType . '_' . $postId;
        if (isset($reposts[$key])) {
            foreach ($reposts[$key] as $repost) {
                $reposted_data[] = [
                    'repost_id' => $repost->id,
                    'posts_data' => $post,
                    'user_data' => [
                        'id' => $repost->user->id ?? $repost->user_id,
                        'user_id' => $repost->user_id,
                        'name' => $repost->user->name ?? '',
                        'email' => $repost->user->email ?? '',
                        'profile' => $repost->user->profile ?? '',
                        'bannerImage' => $repost->user->bannerImage ?? '',
                        'description' => $repost->description,
                        'created_at' => $repost->created_at,
                        'updated_at' => $repost->updated_at
                    ]
                ];
            }
        }

        // 8️⃣ Ensure hashtags and files are arrays
        if (!is_array($post['hashtags'] ?? null)) {
            $post['hashtags'] = ($post['hashtags'] ?? null) ? [$post['hashtags']] : [];
        }

        if (isset($post['files']) && !is_array($post['files'])) {
            $post['files'] = json_decode($post['files'], true) ?: [];
        }

        // 9️⃣ Format response exactly like getPosts
        $formatted = [
            'postdata' => $post,
            'userdata' => [
                'name' => $user->name ?? '',
                'email' => $user->email ?? '',
                'profile' => $user->profile ?? '',
                'bannerImage' => $user->bannerImage ?? '',
            ],
            'reposted_data' => $reposted_data
        ];

        // 10️⃣ Return
        return response()->json([
            'responseCode' => '200',
            'responseMessage' => 'Post fetched successfully',
            'responseType' => 'success',
            'data' => $formatted,
            'total' => 1,
            'current_page' => 1,
            'per_page' => 1,
            'last_page' => 1,
        ]);

    } catch (\Throwable $e) {
        logger()->error('Error in getPostById()', [
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong while fetching post details.',
            'error' => $e->getMessage(),
        ], 500);
    }
}












    protected function extractUserData($user)
    {
        if (!$user) {
            return [
                'name' => '',
                'email' => '',
                'profile' => '',
                'bannerImage' => '',
            ];
        }

        return [
            'name' => $user->name,
            'email' => $user->email,
            'profile' => $user->profile ?? '', // Return empty string if profile is not provided
            'bannerImage' => $user->bannerImage ?? '', // Return empty string if bannerImage is not provided
        ];
    }


    private function fetchPosts($table_name, $limit, $offset, $includeUser = false)
{
    try {
        // Validate if table exists
        if (!\Schema::hasTable($table_name)) {
            logger()->warning("Table '$table_name' does not exist.");
            return [
                'data' => [],
                'total' => 0,
            ];
        }

        $query = DB::table($table_name)
            ->limit($limit)
            ->offset($offset);

        if ($includeUser) {
            $query->leftJoin('users', $table_name . '.user_id', '=', 'users.id')
                ->select(
                    $table_name . '.*',
                    'users.name',
                    'users.email',
                    'users.profile',
                    'users.bannerImage'
                );
        } else {
            $query->select($table_name . '.*');
        }

        $total = DB::table($table_name)->count();

        $posts = $query->orderBy('created_at', 'desc')->get()
            ->map(function ($row) use ($table_name) {
                return $this->mapPost((array) $row, $table_name);
            })->toArray();

        return [
            'data' => $posts,
            'total' => $total,
        ];
    } catch (\Throwable $e) {
        logger()->error("Error fetching posts from table: $table_name", [
            'error' => $e->getMessage(),
        ]);

        return [
            'data' => [],
            'total' => 0,
        ];
    }
}


    // public function trendinghashtags(Request $request)
    // {

    //     // Get the date from one week ago
    //     $oneWeekAgo = Carbon::now()->subWeek();
    
    //     // Fetch full post data from various tables
    //     $kudoHashtags = Kudo::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $welcomeHashtags = Welcome::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $normalpostHashtags = ForumNormalPost::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $certificateHashtags = Certificate::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $newPositionHashtags = NewPosition::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $educationHashtags = Education::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $workanniversaryHashtags = WorkAniversary::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $servicesHashtags = Services::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $offlineeventHashtags = ForumOfflineEventPost::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $onlineeventHashtags = ForumOnlineEventPost::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();
    //     $pollHashtags = Poll::where('updated_at', '>=', $oneWeekAgo)->get()->toArray();

    //     // Merge hashtags from all tables
    //     $allHashtags = array_merge(
    //         $kudoHashtags,
    //         $welcomeHashtags,
    //         $normalpostHashtags,
    //         $certificateHashtags,
    //         $newPositionHashtags,
    //         $educationHashtags,
    //         $workanniversaryHashtags,
    //         $servicesHashtags,
    //         $offlineeventHashtags,
    //         $onlineeventHashtags,
    //         $pollHashtags,
    //     );

    //     // Function to split hashtags
    //     $splitHashtags = function ($hashtags) {
    //         return preg_split('/(?=#)/', $hashtags, -1, PREG_SPLIT_NO_EMPTY);
    //     };
    
    //     // Store final structured data
    //     $hashtagData = [];
    //     $postsWithHashtags = [];
    
    //     // Define all possible fields with default empty values
    //     $allFields = [
    //         //common fields
    //         'id' => 0,
    //         'user_id' => 0,
    //         'title' => '',
    //         'hashtags' => [],
    //         'post_type' => '',
    //         'path' => '',
    //         'description' => '',
    //         'files' => [],
    //         'upvote' => 0,
    //         'downvote' => 0,
    //         'share' => 0,
    //         'repost' => 0,
    //         'created_at' => '',
    //         'updated_at' => '',
           

    //         'job_title' => '',
    //         'entity_name' => '',
    //         'workplace' => '',
    //         'job_location' => '',
    //         'job_description' => '',
    //         'job_type' => '',

    //         //celebrate
    //         'card_title' => '',
    //         'card_description' => '',
    //         'card_image' => '',
    //         'card_id' => 0,
    //         'image_by_user' => '',
    //         'following_members' => [],
    //         //event fields
    //         'event_link' => '',
    //         'event_name' => '',
    //         'venue_address'=>'',
    //         'event_date_time' => '',
    //         'event_image' => '',
    //         'speakers' => '',

    //         //polls
    //         'pollQuestion' => '', 
    //         'pollsRespondCount' => 0,
    //         'poll_duration' => 0,
    //         'choices' => [],
    //         'user_respond' => 0,
    //         'user_vote' => 0,
            
    //         //services
    //         'service_title'=>'',
    //         'service_location'=>'',
    //         // 'userdata' => [
    //         //     'name' => '',
    //         //     'email' => '',
    //         //     'profile' => '',
    //         //     'banner_image' => '',              
    //         // ],
            
    //     ];
    
    //     // Loop through each record, split hashtags, and group them
    //     foreach ($allHashtags as $item) {
    //         $hashtags = implode(',', $splitHashtags($item['hashtags']));
    //         $updatedAt = $item['updated_at'];
    //         $postType = $item['post_type'];
    
    //         // Split combined hashtags
    //         $splitHashtagsArray = explode(',', $hashtags);
    
    //         foreach ($splitHashtagsArray as $hashtag) {
    //             $hashtag = trim($hashtag);
    //             if (!empty($hashtag)) {
    //                 if (!isset($hashtagData[$hashtag])) {
    //                     $hashtagData[$hashtag] = [
    //                         'count' => 0,
    //                         'last_updated' => $updatedAt
    //                     ];
    //                 }
    
    //                 // Increase count
    //                 $hashtagData[$hashtag]['count'] += 1;
    
    //                 // Update the 'last_updated' if more recent
    //                 if ($updatedAt > $hashtagData[$hashtag]['last_updated']) {
    //                     $hashtagData[$hashtag]['last_updated'] = $updatedAt;
    //                 }
    //             }
    //         }
    //        // dd($item);
    
    //         // Collect full post data based on hashtags
    //         $postWithDefaultFields = array_merge($allFields, $item);
            
    //             // Add user data to the post if available
    //             if (isset($item['user_id'])) {
    //                 $user = User::find($item['user_id']);
    //                 // $postWithDefaultFields['userdata'] = [
    //                 //     'name' => $user->name ?? '',
    //                 //     'email' => $user->email ?? '',
    //                 //     'profile' => $user->profile_image ?? '',
    //                 //     'banner_image' => $user->banner_image ?? ''
    //                 // ];
    //             }

    //         // Adjust fields for kudo posts
    //         if ($postType === 'kudos') {
    //             $postWithDefaultFields['card_id'] = $item['kudos_card_id'] ?? 0;
    //             $postWithDefaultFields['card_title'] = $item['kudos_title'] ?? '';
    //             $postWithDefaultFields['card_description'] = $item['kudos_description'] ?? '';
    //             $postWithDefaultFields['card_image'] = $item['kudos_image'] ?? '';
    //             $postWithDefaultFields['image_by_user'] = $item['file_image'] ?? '';            
            
    //             // Remove old kudos fields
    //             unset($postWithDefaultFields['kudos_card_id']);
    //             unset($postWithDefaultFields['kudos_title']);
    //             unset($postWithDefaultFields['kudos_description']);
    //             unset($postWithDefaultFields['kudos_image']);
    //             unset($postWithDefaultFields['file_image']);
    //             if (isset($item['following_ids'])) {
    //                 // Check if following_ids is a string and decode it, or use it directly if it's already an array
    //                 $followingIds = is_string($item['following_ids']) ? json_decode($item['following_ids'], true) : $item['following_ids'];
                
    //                 // Ensure followingIds is an array
    //                 if (is_array($followingIds)) {
    //                     $followingMembers = User::whereIn('id', $followingIds)->get(['id', 'name']);
                
    //                     // Map the results to the desired format
    //                     $postWithDefaultFields['following_members'] = $followingMembers->map(function($user) {
    //                         return [
    //                             'user_id' => $user->id,
    //                             'user_name' => $user->name,
    //                         ];
    //                     })->toArray(); // Convert the collection to an array
    //                 } else {
    //                     $postWithDefaultFields['following_members'] = []; // Fallback
    //                 }
    //             }
    //         }                
            
    //         if ($postType === 'polls') {
    //             $postWithDefaultFields['pollQuestion'] = $item['ask_a_question'] ?? '';
            
    //             // Fetch choices related to the poll
    //             $pollId = $item['id'];
    //             $pollChoices = Choice::where('poll_id', $pollId)->get(['id', 'poll_id', 'title', 'respondCount', 'respondedUsers']);
    //             $choices = [];
    //             $totalRespondCount = 0;
            
    //             // Track if the user has responded
    //             $user_respond = 0;  
    //             $authUserId = auth()->id();  
            
    //             foreach ($pollChoices as $choice) {
    //                 $respondedUsers = is_string($choice->respondedUsers) ? json_decode($choice->respondedUsers, true) : ($choice->respondedUsers ?? []);
    //                 $respondedUsers = is_array($respondedUsers) ? $respondedUsers : [];
            
    //                 // Add choice data
    //                 $choices[] = [
    //                     'id' => $choice->id,
    //                     'poll_id' => $choice->poll_id,
    //                     'title' => $choice->title,
    //                     'respondCount' => $choice->respondCount,
    //                     'respondedUsers' => $respondedUsers,
    //                 ];
            
    //                 // Check if the authenticated user has responded to this choice
    //                 if (in_array($authUserId, $respondedUsers)) {
    //                     $user_respond = $choice->id;  // Set user_respond to the choice ID the user selected
    //                 }
            
    //                 $totalRespondCount += $choice->respondCount;
    //             }
            
    //             // Add poll-related data to the post
    //             $postWithDefaultFields['choices'] = $choices;
    //             $postWithDefaultFields['pollsRespondCount'] = $totalRespondCount;
    //             $postWithDefaultFields['user_respond'] = $user_respond;  // Include the user_respond value
            
    //             // Remove old poll question field
    //             unset($postWithDefaultFields['ask_a_question']);
    //         }

    //         if($postType === 'forum_offline_event_post'){
    //             $postWithDefaultFields['event_image'] = $item['image'] ?? '';

    //             unset($postWithDefaultFields['image']);
    //         }
    //         if($postType === 'services'){
    //             $postWithDefaultFields['service_title'] = $item['need_help'] ?? '';
    //             $postWithDefaultFields['service_location'] = $item['location'] ?? '';
    //             unset($postWithDefaultFields['need_help']);
    //             unset($postWithDefaultFields['location']);
    //         }
    
    //         $postsWithHashtags[] = [
    //             'post' => $postWithDefaultFields,
    //             'post_type' => $postType,
    //             'hashtags' => $item['hashtags'],
    //             'last_updated' => $item['updated_at']
    //         ];
    //     }
    
    //     // Sort hashtags by count (descending) and then last_updated (descending)
    //     uasort($hashtagData, function ($a, $b) {
    //         return $b['count'] <=> $a['count'] ?: strcmp($b['last_updated'], $a['last_updated']);
    //     });
    
    //     // Create response data for trending hashtags
    //     $responseData = [];
    //     foreach ($hashtagData as $hashtag => $data) {
    //         $responseData[] = [
    //             'hashtag' => $hashtag,
    //             'count' => $data['count'],
    //             'last_updated' => $data['last_updated'],
    //         ];
    //     }
    
    //     // Check if a specific hashtag is requested
    //     $specificHashtag = $request->input('hashtag');
    //     $matchedPosts = [];
    
    //     if ($specificHashtag) {
    //         // Pagination parameters
    //         $page = (int) $request->get('page', 1);
    //         $limit = (int) $request->get('limit', 10);
    //         $offset = ($page - 1) * $limit;
    
    //         // Normalize the specific hashtag (remove leading '#')
    //         $specificHashtag = ltrim($specificHashtag, '#');
    
    //         // Filter posts that contain the specific hashtag
    //         foreach ($postsWithHashtags as $post) {
    //             unset($post['post']['status']);
    //             unset($post['post']['following_ids']);
 
    //             // Process hashtags to be in array format
    //             $hashtagsArray = $splitHashtags($post['post']['hashtags']); 
    //             $hashtagsArray = array_map(fn($tag) => ltrim(trim($tag), '#'), $hashtagsArray);
                
    //             // Update the post's hashtags field to be an array
    //             $post['post']['hashtags'] = $hashtagsArray;
            
    //             // Check if the specific hashtag is present
    //             if (in_array($specificHashtag, $hashtagsArray)) {
    //                 // Add the processed post to the matchedPosts array
    //                 $matchedPosts[] = $post['post'];
    //             }
    //         }
            
    //         // Total posts and pagination calculation
    //         $totalPosts = count($matchedPosts);
    //         $totalPages = ceil($totalPosts / $limit);
    
    //         // Slice the array for the current page
    //         $currentPosts = array_slice($matchedPosts, $offset, $limit);
    
    //         // Return paginated response for posts with the specific hashtag
    //         return response()->json([
    //             'responseCode' => '200',
    //             'responseMessage' => 'Posts fetched successfully',
    //             'responseType' => 'success',
    //             //'data' => $currentPosts,
    //             // 'data' => [
    //             //     'postdata' => $currentPosts,
    //             //     'userdata' => $this->extractUserData($user)
    //             // ],

    //             'data' => array_map(function ($post) use ($user) {
    //                 return [
    //                     'postdata' => array_merge(
    //                         $this->filterPostData($post),
    //                         ['following_members' => $this->getFollowingNames($post['user_id'])]
    //                     ),
    //                     'userdata' => $this->extractUserData($user),
    //                 ];
    //             }, $currentPosts),
    //             'pagination' => [
    //                 'current_page' => $page,
    //                 'per_page' => $limit,
    //                 'total_posts' => $totalPosts,
    //                 'total_pages' => $totalPages
    //             ]
    //         ], 200);
    //     } else {
    //         // If no specific hashtag, return all posts containing any trending hashtags
    //         foreach ($postsWithHashtags as $post) {
    //             foreach ($responseData as $trendingHashtag) {
    //                 if (str_contains($post['post']['hashtags'], $trendingHashtag['hashtag'])) {
    //                     // Add the processed post to the matchedPosts array
    //                     $matchedPosts[] = $post['post'];
    //                 }
    //             }
    //         }
    
    //         // Return trending hashtags and their posts
    //         return response()->json([
    //             'responseCode' => '200',
    //             'responseMessage' => 'success',
    //             'trending_hashtags' => $responseData
    //         ], 200);
    //     }
    // }


public function trendinghashtags(Request $request)
{
    try {
        $oneWeekAgo = Carbon::now()->subWeek();

        $tables = [
            'forum_normal_post',
            'forum_offline_event_post',
            'forum_online_event_post',
            'forum_poll_post',
            'kudos',
            'welcomes',
            'certificates',
            'new_positions',
            'education',
            'workaniversary',
            'services',
            'polls',
        ];

        $allPosts = [];

        // ✅ Fetch posts from all tables
        foreach ($tables as $table) {
            $result = $this->fetchPosts($table, 100, 0, false);
            if (is_array($result) && isset($result['data'])) {
                foreach ($result['data'] as &$post) {
                    $post['type'] = $table;
                }
                $allPosts = array_merge($allPosts, $result['data']);
            }
        }

        // ✅ Only consider posts updated in the last 7 days
        $recentPosts = array_filter($allPosts, function ($post) use ($oneWeekAgo) {
            return isset($post['updated_at']) && Carbon::parse($post['updated_at'])->greaterThanOrEqualTo($oneWeekAgo);
        });

        // ✅ Collect hashtag stats and posts (no duplicate posts)
        $hashtagStats = [];
        $postsWithHashtags = [];

        foreach ($recentPosts as $post) {
            if (empty($post['hashtags'])) continue;

            // Convert to array
            $hashtags = is_array($post['hashtags'])
                ? $post['hashtags']
                : preg_split('/(?=#)/', $post['hashtags'], -1, PREG_SPLIT_NO_EMPTY);

            $hashtags = array_map('trim', $hashtags);

            // Count each hashtag once per post
            foreach ($hashtags as $tag) {
                if ($tag === '') continue;

                if (!isset($hashtagStats[$tag])) {
                    $hashtagStats[$tag] = [
                        'count' => 0,
                        'last_updated' => $post['updated_at'],
                    ];
                }

                $hashtagStats[$tag]['count']++;
                if ($post['updated_at'] > $hashtagStats[$tag]['last_updated']) {
                    $hashtagStats[$tag]['last_updated'] = $post['updated_at'];
                }
            }

            // Add post once
            $postsWithHashtags[] = [
                'post' => $post,
                'hashtags' => $hashtags,
                'type' => $post['type'],
            ];
        }

        // ✅ Sort hashtags by count and last updated
        uasort($hashtagStats, function ($a, $b) {
            return $b['count'] <=> $a['count'] ?: strcmp($b['last_updated'], $a['last_updated']);
        });

        // ✅ Format trending hashtags
        $trendingHashtags = [];
        foreach ($hashtagStats as $tag => $data) {
            $trendingHashtags[] = [
                'hashtag' => $tag,
                'count' => $data['count'],
                'last_updated' => $data['last_updated'],
            ];
        }

        // ✅ Handle specific hashtag filter
        $specificHashtag = $request->input('hashtag');
        if ($specificHashtag) {
            $specificHashtag = ltrim($specificHashtag, '#');
            $page = (int) $request->get('page', 1);
            $limit = (int) $request->get('limit', 10);
            $offset = ($page - 1) * $limit;

            $matchedPosts = array_filter($postsWithHashtags, function ($item) use ($specificHashtag) {
                $tags = array_map(fn($t) => strtolower(ltrim(trim($t), '#')), $item['hashtags']);
                return in_array(strtolower($specificHashtag), $tags);
            });

            $total = count($matchedPosts);
            $pagedPosts = array_slice(array_values($matchedPosts), $offset, $limit);

            // ✅ Fetch user data
            $userIds = array_filter(array_unique(array_column(array_column($pagedPosts, 'post'), 'user_id')));
            $users = User::whereIn('id', $userIds)->get()->keyBy('id');

            $formattedPosts = array_map(function ($item) use ($users) {
                $post = $item['post'];
                $user = $users->get($post['user_id']);

                if (!is_array($post['hashtags'])) {
                    $post['hashtags'] = $post['hashtags'] ? [$post['hashtags']] : [];
                }

                if (isset($post['files']) && !is_array($post['files'])) {
                    $post['files'] = json_decode($post['files'], true) ?: [];
                }

                return [
                    'postdata' => $post,
                    'userdata' => [
                        'name' => $user->name ?? '',
                        'email' => $user->email ?? '',
                        'profile' => $user->profile ?? '',
                        'bannerImage' => $user->bannerImage ?? '',
                    ],
                ];
            }, $pagedPosts);

            return response()->json([
                'responseCode' => 200,
                'responseMessage' => 'Posts fetched successfully',
                'responseType' => 'success',
                'data' => $formattedPosts,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total_posts' => $total,
                    'total_pages' => ceil($total / $limit),
                ],
            ]);
        }

        // ✅ Default: trending hashtags response
        return response()->json([
            'responseCode' => 200,
            'responseMessage' => 'Trending hashtags fetched successfully',
            'responseType' => 'success',
            'trending_hashtags' => $trendingHashtags,
        ]);

    } catch (\Throwable $e) {
        logger()->error('Error in trendinghashtags()', ['error' => $e->getMessage()]);
        return response()->json([
            'responseCode' => 500,
            'responseMessage' => 'Something went wrong while fetching trending hashtags.',
            'responseType' => 'error',
            'error' => $e->getMessage(),
        ], 500);
    }
}


    
    // Helper function to determine the post type based on the source table
    private function getPostType($post)
    {
        // we can define our post types based on how we distinguish them
        if ($post instanceof Kudo) {
            return 'kudo';
        } elseif ($post instanceof Welcome) {
            return 'welcome';
        } elseif ($post instanceof ForumNormalPost) {
            return 'forum_normal_post';
        } elseif ($post instanceof Certificate) {
            return 'certificate';
        } elseif ($post instanceof NewPosition) {
            return 'new_position';
        } elseif ($post instanceof Education) {
            return 'education';
        } elseif ($post instanceof WorkAniversary) {
            return 'work_anniversary';
        } elseif ($post instanceof Services) {
            return 'services';
        } elseif ($post instanceof ForumOfflineEventPost) {
            return 'forum_offline_event_post';
        } elseif ($post instanceof ForumOnlineEventPost) {
            return 'forum_online_event_post';
        }
    
        return 'unknown';
    }
    //hashtags logic ends here

   private function mapPost($row, $type)
    {
            \Log::info('Mapping Post Data:', [
        'type' => $type,
        'row' => $row,
    ]);
        
        $authUserId = auth()->id();
    
       // Initialize user_vote to 0
        $user_vote = 0; // Default to no vote

        if (!empty($row['upvote']) && $row['upvote'] > 0) {
            $user_vote = 1; // User has upvoted
        } elseif (!empty($row['downvote']) && $row['downvote'] > 0) {
            $user_vote = 2; // User has downvoted
        }
    
        // Poll related logic
        $choices = [];
        $totalRespondCount = 0;
        $user_respond = 0;
    
        if ($type === 'polls' && isset($row['id'])) {
            $pollId = $row['id'];
            $pollChoices = Choice::where('poll_id', $pollId)->get(['id', 'title', 'respondCount', 'respondedUsers']);
            $loggedInUserId = $authUserId;
    
            foreach ($pollChoices as $choice) {
                $respondedUsers = is_string($choice->respondedUsers) ? json_decode($choice->respondedUsers, true) : ($choice->respondedUsers ?? []);
                $respondedUsers = is_array($respondedUsers) ? $respondedUsers : [];
    
                $choices[] = [
                    'choice_id' => $choice->id,
                    'title' => $choice->title,
                    'respondCount' => $choice->respondCount,
                    'respondedUsers' => $respondedUsers,
                ];
                $totalRespondCount += $choice->respondCount;
    
                // Check if the logged-in user has responded to this choice
                if (in_array($loggedInUserId, $respondedUsers)) {
                    $user_respond = $choice->id;
                }
            }
        }
    
        // Additional logic for options and hashtags
        $options = [];
        if (!empty($row['option_1'])) $options[] = $row['option_1'];
        if (!empty($row['option_2'])) $options[] = $row['option_2'];
        if (!empty($row['option_3'])) $options[] = $row['option_3'];
        if (!empty($row['option_4'])) $options[] = $row['option_4'];
    
        $hashtags = [];
        if (isset($row['hashtags']) && is_string($row['hashtags'])) {
            $hashtags = array_filter(array_map('trim', explode(',', $row['hashtags'])));
        }


     // Handle card_image selection
     $card_image = '';
      if (!empty($row['path'])) {
          $card_image = $row['path'];
     }elseif(!empty($row['kudos_image'])) {
          $card_image = $row['kudos_image'];
     }elseif (!empty($row['welcomes_image'])) {
          $card_image = $row['welcomes_image'];
     }
      
   // Determine card ID, title, and description based on type
$card_id = $type === 'kudos' ? ($row['kudos_card_id'] ?? null) : ($row['welcomes_card_id'] ?? null);
$card_title = $type === 'kudos' ? ($row['kudos_title'] ?? '') : ($row['welcomes_title'] ?? '');
$card_description = $type === 'kudos' ? ($row['kudos_description'] ?? '') : ($row['welcomes_description'] ?? '');

// Log card data
\Log::info('Card Data:', [
    'card_id' => $card_id,
    'card_title' => $card_title,
    'card_description' => $card_description,
]);

        // Return the final mapped post data
        return [
            'id' => $row['id'] ?? '',
            'title' => $row['title'] ?? '',
            'user_id' => $row['user_id'] ?? '',
            'description' => $row['description'] ?? '',
            'files' => !empty($row['files']) ? json_decode($row['files'], true) : [],
            'card_image' => $card_image,
            'upvote' => $row['upvote']??0, 
            'downvote' => $row['downvote']??0, 
            'share' => $row['share'] ?? 0,
            'repost' => $row['repost'] ?? 0,
            'created_at' => $row['created_at'] ?? '',
            'updated_at' => $row['updated_at'] ?? '',
    
            // Event details
            'event_image' => $row['image'] ?? '',
            'event_name' => $row['event_name'] ?? '',
            'event_date_time' => $row['event_date_time'] ?? '',
            'venue_address' => $row['venue_address'] ?? '',
            'event_link' => $row['event_link'] ?? '',
            'speakers' => $row['speakers'] ?? '',
    
            // Kudos details
            'card_id' => $card_id,
            'card_title' => $card_title,
            'card_description' => $card_description,
            'hashtags' => $hashtags,
            'image_by_user' => $row['file_image'] ?? '',
            
            // services data
            'service_title' => $row['need_help'] ?? '',
            'service_location'=>$row['location'] ??'',
    
            // Table name
            'post_type' => $type,
    
            // User details
            'name' => $row['name'] ?? '',
            'email' => $row['email'] ?? '',
            'profile' => $row['profile'] ?? '',
            'bannerImage' => $row['bannerImage'] ?? '',
    
            // Polls-related details
            'pollQuestion' => $type === 'polls' ? $row['ask_a_question'] : '',
            'choices' => $type === 'polls' ? $choices : [],
            'poll_duration' => $type === 'polls' ? ($row['poll_duration'] ?? 0) : 0, // Default to 0
            'PollsRespondCount' => $type === 'polls' ? ($totalRespondCount ?: 0) : 0, // Default to 0
            'user_respond' => $user_respond,
    
            // Authenticated user's vote (remains unchanged by other users' actions)
            'user_vote' => $user_vote, // User's own vote status: 0 (no vote), 1 (upvoted), or 2 (downvoted)
        ];
    }
    
    private function filterPostData($post)
    {
        $choices = $post['choices'] ?? [];
        \Log::info('Filter Post Data:', $post);
        
        return [
            'id' => $post['id'] ?? '',
            'title' => $post['title'] ?? '',
            'user_id' => $post['user_id'] ?? '',
            'description' => $post['description'] ?? '',
            'files' => $post['files'] ?? [],
            'card_image'=> $post['card_image']??'',
           'upvote' => $post['upvote'] ?? 0,
           'downvote' => $post['downvote'] ?? 0,
           'share' => $post['share'] ?? 0,
           'repost' => $post['repost'] ?? 0,
           'created_at' => $post['created_at'] ?? '',
           'updated_at' => $post['updated_at'] ?? '',
           
           //event variables
           'event_image' => $post['event_image'] ?? '',
           'event_name' => $post['event_name'] ?? '',
           'event_date_time' => $post['event_date_time'] ?? '',
           'venue_address' => $post['venue_address'] ?? '',
           'event_link' => $post['event_link'] ?? '',
           'speakers' => $post['speakers'] ?? '',
      

          //kudos and card variables
          'card_id' => $post['card_id'] ?? 0,
          'card_title' => $post['card_title'] ?? '',
          'card_description' => $post['card_description'] ?? '',
          'hashtags' => $post['hashtags'] ?? '',
          'image_by_user' => $post['image_by_user'] ?? '',      
          'following_members' => $this->getFollowingNames($post['user_id']),

         // Poll details 
         'pollQuestion' => $post['post_type'] === 'polls' ? $post['pollQuestion'] : '',
         'choices' => $post['post_type'] === 'polls' ? $choices : [],
        'poll_duration' => $post['post_type'] === 'polls' ? ($post['poll_duration'] ?? 0) : 0, // Default to 0
        'PollsRespondCount' => $post['post_type'] === 'polls' ? ($post['PollsRespondCount'] ?? 0) : 0, // Default to 0
         'user_respond' => $post['user_respond'] ?? 0,
         
         //services data 
          'service_title' => $post['service_title'] ?? '',
          'service_location' => $post['service_location'] ?? '',

          //user details
          'post_type' => $post['post_type'] ?? '',

          //uservote
          'user_vote' => $post['user_vote']??'',
    ];
}
    



public function reaction(Request $request)
{
    $validator = Validator::make($request->all(), [
        'post_id' => 'required',
        'status' => 'required|in:0,1,2', // 0=no reaction, 1=like/upvote, 2=dislike/downvote
        'type' => 'required|in:poll,repost,service,welcome,forum,forum_offline_event_post,forum_online_event_post,certificate,new_position,education,work_anniversary,kudo',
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
    $type = $request->type;

    // Map type to post and reaction models
    $map = [
        'poll' => ['post' => \App\Models\Poll::class, 'reaction' => \App\Models\PollReaction::class],
        'repost' => ['post' => \App\Models\Repost::class, 'reaction' => \App\Models\RepostReaction::class],
        'service' => ['post' => \App\Models\Services::class, 'reaction' => \App\Models\ServiceReaction::class],
        'welcome' => ['post' => \App\Models\Welcome::class, 'reaction' => \App\Models\WelcomeReaction::class],
        'forum' => ['post' => \App\Models\ForumNormalPost::class, 'reaction' => \App\Models\ForumNormalPostReaction::class],
        'kudo' => ['post' => \App\Models\Kudo::class, 'reaction' => \App\Models\KudosReaction::class],
        'certificate' => ['post' => \App\Models\Certificate::class, 'reaction' => \App\Models\CertificateReaction::class],
        'education' => ['post' => \App\Models\Education::class, 'reaction' => \App\Models\EducationReaction::class],
        'new_position' => ['post' => \App\Models\NewPosition::class, 'reaction' => \App\Models\NewPositionReaction::class],
        'work_anniversary' => ['post' => \App\Models\WorkAniversary::class, 'reaction' => \App\Models\WorkAniversaryReaction::class],
        'forum_offline_event_post' => ['post' => \App\Models\ForumOfflineEventPost::class, 'reaction' => \App\Models\ForumOfflineEventPostReaction::class],
        'forum_online_event_post' => ['post' => \App\Models\ForumOnlineEventPost::class, 'reaction' => \App\Models\ForumOnlineEventPostReaction::class],
    ];

    try {
        $postModel = $map[$type]['post'];
        $reactionModel = $map[$type]['reaction'];

        $post = $postModel::findOrFail($postId);

        $existingRecord = $reactionModel::where('user_id', $userId)
            ->where('post_id', $postId)
            ->latest('created_at')
            ->first();

        $message = '';

        // If the same status exists, remove reaction
        if ($existingRecord && $existingRecord->status == $newStatus) {
            if ($newStatus == 1) $post->upvote = max(0, $post->upvote - 1);
            elseif ($newStatus == 2) $post->downvote = max(0, $post->downvote - 1);

            $existingRecord->delete();
            $post->save();

            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Status is already set to ' . $newStatus,
                'responseType' => 'fail',
                'data' => $post,
            ], 200);
        }

        // Update existing reaction
        if ($existingRecord) {
            if ($existingRecord->status == 1) {
                if ($newStatus == 2) { $post->upvote--; $post->downvote++; $message = "like -1, dislike +1"; }
                elseif ($newStatus == 0) { $post->upvote--; $message = "like -1"; }
            } elseif ($existingRecord->status == 2) {
                if ($newStatus == 1) { $post->downvote--; $post->upvote++; $message = "dislike -1, like +1"; }
                elseif ($newStatus == 0) { $post->downvote--; $message = "dislike -1"; }
            } elseif ($existingRecord->status == 0) {
                if ($newStatus == 1) { $post->upvote++; $message = "like +1"; }
                elseif ($newStatus == 2) { $post->downvote++; $message = "dislike +1"; }
            }
            $existingRecord->update(['status' => $newStatus]);
        } else {
            // New reaction
            if ($newStatus == 1) { $post->upvote++; $message = "like +1"; }
            elseif ($newStatus == 2) { $post->downvote++; $message = "dislike +1"; }

            $reactionModel::create([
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

    } catch (ModelNotFoundException $e) {
        return response()->json([
            'responseCode' => '404',
            'responseMessage' => 'Post not found',
            'responseType' => 'fail',
        ], 200);
    } catch (\Exception $e) {
        return response()->json([
            'responseCode' => '500',
            'responseMessage' => 'Internal Server Error: ' . $e->getMessage(),
            'responseType' => 'fail',
        ], 500);
    }
}



public function getPostsByUser(Request $request, $user_id)
{
    try {
        $page = (int) $request->get('page', 1);
        $limit = (int) $request->get('limit', 10);
        $fetchLimit = $limit * 5;
        $offset = 0;

        $tables = [
            'forum_normal_post',
            'forum_offline_event_post',
            'forum_online_event_post',
            'forum_poll_post',
            'kudos',
            'welcomes',
            'certificates',
            'new_positions',
            'education',
            'workaniversary',
            'services',
            'polls',
        ];

        $all_posts = [];
        $total = 0;

        foreach ($tables as $table) {
            $result = $this->fetchPostsByUser($table, $fetchLimit, $offset, $user_id, true);

            if (is_array($result) && isset($result['data']) && is_array($result['data'])) {
                foreach ($result['data'] as &$post) {
                    $post['type'] = $table;
                }
                unset($post);

                $all_posts = array_merge($all_posts, $result['data']);
                $total += (int) ($result['total'] ?? 0);
            }
        }

        usort($all_posts, function ($a, $b) {
            return strtotime($b['created_at']) <=> strtotime($a['created_at']);
        });

        $paginatedPosts = array_slice($all_posts, ($page - 1) * $limit, $limit);

        $user_ids = array_filter(array_unique(array_column($paginatedPosts, 'user_id')));
        $users = User::whereIn('id', $user_ids)->get()->keyBy('id');

        $post_ids = array_column($paginatedPosts, 'id');

        $reposts = Repost::with('user')
            ->whereIn('post_id', $post_ids)
            ->get()
            ->groupBy(function($repost) {
                return $repost->post_type . '_' . $repost->post_id;
            });

        $formatted = array_map(function ($post) use ($users, $reposts) {
            $user = $users->get($post['user_id']);

            if (!is_array($post['hashtags'])) {
                $post['hashtags'] = $post['hashtags'] ? [$post['hashtags']] : [];
            }

            if (isset($post['files']) && !is_array($post['files'])) {
                $post['files'] = json_decode($post['files'], true) ?: [];
            }

            $reposted_data = [];
            $key = $post['type'] . '_' . $post['id'];
            if (isset($reposts[$key])) {
                foreach ($reposts[$key] as $repost) {
                    $reposted_data[] = [
                        'repost_id' => $repost->id,
                        'posts_data' => $post,
                        'user_data' => [
                            'id' => $repost->user->id ?? $repost->user_id,
                            'user_id' => $repost->user_id,
                            'name' => $repost->user->name ?? '',
                            'email' => $repost->user->email ?? '',
                            'profile' => $repost->user->profile ?? '',
                            'bannerImage' => $repost->user->bannerImage ?? '',
                            'description' => $repost->description,
                            'created_at' => $repost->created_at,
                            'updated_at' => $repost->updated_at
                        ]
                    ];
                }
            }

            return [
                'postdata' => $post,
                'userdata' => [
                    'name' => $user->name ?? '',
                    'email' => $user->email ?? '',
                    'profile' => $user->profile ?? '',
                    'bannerImage' => $user->bannerImage ?? '',
                ],
                'reposted_data' => $reposted_data
            ];
        }, $paginatedPosts);

        return response()->json([
            'responseCode' => '200',
            'responseMessage' => 'Posts fetched successfully',
            'responseType' => 'success',
            'data' => $formatted,
            'total' => $total,
            'current_page' => $page,
            'per_page' => $limit,
            'last_page' => ceil($total / $limit),
        ]);

    } catch (\Throwable $e) {
        logger()->error('Error in getPostsByUser()', [
            'error' => $e->getMessage(),
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Something went wrong while fetching posts.',
            'error' => $e->getMessage(),
        ], 500);
    }
}



private function fetchPostsByUser($table_name, $limit, $offset, $user_id, $includeUser = false)
{
    try {
        if (!\Schema::hasTable($table_name)) {
            logger()->warning("Table '$table_name' does not exist.");
            return ['data' => [], 'total' => 0];
        }

        $query = DB::table($table_name)
            ->where('user_id', $user_id)
            ->limit($limit)
            ->offset($offset);

        if ($includeUser) {
            $query->leftJoin('users', $table_name . '.user_id', '=', 'users.id')
                ->select(
                    $table_name . '.*',
                    'users.name',
                    'users.email',
                    'users.profile',
                    'users.bannerImage'
                );
        } else {
            $query->select($table_name . '.*');
        }

        $total = DB::table($table_name)->where('user_id', $user_id)->count();

        $posts = $query->orderBy('created_at', 'desc')->get()
            ->map(function ($row) use ($table_name) {
                return $this->mapPost((array) $row, $table_name);
            })->toArray();

        return ['data' => $posts, 'total' => $total];

    } catch (\Throwable $e) {
        logger()->error("Error fetching posts from table: $table_name", [
            'error' => $e->getMessage(),
        ]);

        return ['data' => [], 'total' => 0];
    }
}


}