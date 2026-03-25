<?php

namespace App\Http\Controllers;


use App\Models\ForumQuestion;
use App\Models\Forum;
use App\Models\FourmQuestionReaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ForumQuestionController extends Controller
{

    public function forumcategory(){

        // form Category fetch
        $Category = Forum::select('id', 'name')->where('status',1)->get();
        if (count($Category) > 0) {
            $response = [
                'responseCode' => '200',
                'responseMessage' => count($Category) . ' Category found',
                'responseType' => 'success',
                'data' => $Category,
            ];
        } else {
            $response = [
                'responseCode' => '200',
                'responseMessage' => count($Category) . ' Question found',
                'responseType' => 'success',
                'data'=> []

            ];
        }
        return response()->json($response, 200);
    }

    public function index(Request $request)
    {
        try {
            // Get the current user ID
            $userId = Auth::id();

            // Query to fetch the questions along with user reactions
            $question = DB::table('forum_question')
                ->join('users', 'forum_question.user_id', '=', 'users.id')
               // ->join('forum', 'forum_question.categories', '=', 'forum.id')
                ->leftJoin('forum_question_reaction as reaction', function($join) use ($userId) {
                    $join->on('forum_question.id', '=', 'reaction.question_id')
                         ->where('reaction.user_id', '=', $userId);
                })
                ->select(
                    'forum_question.id',
                    'users.id as user_id',
                    'users.name as username',
                    'users.profile as userprofile',
                    'forum_question.title',
                    //'forum.name as categories',
                    'forum_question.file',
                    'forum_question.upvote',
                    'forum_question.downvote',
                    'forum_question.created_at',
                    DB::raw('IFNULL(reaction.status, 2) as current_user_reaction')
                )
               ->orderBy('forum_question.created_at', 'desc'); // Order by creation date in descending order

            $perPage = $request->perpage ?? 15; // Number of items per page
            $paginatedData = $question->paginate($perPage);

            // Prepare the response
            $response = [
                'responseCode' => '200',
                'responseType' => 'success',
                'data' => $paginatedData->items(),
                'pagination' => [
                    'total' => $paginatedData->total(),
                    'per_page' => $paginatedData->perPage(),
                    'current_page' => $paginatedData->currentPage(),
                    'last_page' => $paginatedData->lastPage(),
                ],
            ];

            return response()->json($response, 200);

        } catch (\Exception $e) {
            // Handle any errors that may occur
            return response()->json([
                'responseCode' => '401',
                'responseMessage' => 'An error occurred: ' . $e->getMessage(),
                'responseType' => 'error'
            ], 200);
        }
    }


    public function store(Request $request)
    {

        $validator = Validator::make($request->all(), [
            'title' => 'required|unique:forum_question,title',
            'categories' => 'required',
            'file' => 'nullable|file|mimes:jpeg,jpg,png,pdf',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'responseCode' => '400',
                'responseMessage' => $validator->errors()->first(),
                'responseType' => 'success'
            ],
                200);
        } else {
            $userId = Auth::id();

            // Handle file upload
            if ($request->hasFile('file')) {
                $filename = time() . "_question." . $request->file('file')->getClientOriginalExtension();

                // Store file in public/uploads directory
                $request->file('file')->storeAs('uploads', $filename, 'public');
                $file_path = 'uploads/' . $filename; // Save path to the database
            } else {
                $file_path = '';
            }

            $data = [
                'user_id' => $userId,
                'title' => $request->title,
                'categories' => $request->categories,
                'file' => $file_path,
                'upvote' => 0,
                'downvote' => 0,
            ];

            DB::beginTransaction();
            try {
                $question = ForumQuestion::create($data);
                DB::commit();
            } catch (\Exception $e) {
                DB::rollBack();
                $question = '';
            }

            if ($question != '') {
                return response()->json([
                    'responseCode' => '200',
                    'responseMessage' => 'Forum Question added Successfully',
                    'responseType' => 'success',
                ], 200);
            } else {
                return response()->json([
                    'responseCode' => '401',
                    'responseMessage' => $e->getMessage(),
                    'responseType' => 'success',
                ], 200);
            }
        }
    }

    public function bycategories(Request $request)
    {

        $id = $request->categories_id;

        $data = ForumQuestion::where('categories',$id)->get();
        if (count($data) > 0) {
            $response = [
                'message' => count($data) . ' Question found',
                'status' => 'success',
                'data' => $data,
            ];
        } else {
            $response = [
                'message' => count($data) . ' Question found',
                'status' => 'fail',

            ];
        }
        return response()->json($response, 200);

    }





    public function questionReaction(Request $request)
{
    // Validate request
    $validator = Validator::make($request->all(), [
        'question_id' => 'required|exists:forum_question,id',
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
    $questionId = $request->question_id;
    $newStatus = $request->status;

    try {
        // Fetch the question
        $question = ForumQuestion::findOrFail($questionId);

        // Check if user has already reacted
        $existingReaction = FourmQuestionReaction::where('user_id', $userId)
            ->where('question_id', $questionId)
            ->latest('created_at')
            ->first();

        // Toggle off (same reaction again)
        if ($existingReaction && $existingReaction->status == $newStatus) {
            if ($newStatus == 1) {
                $question->upvote = max(0, $question->upvote - 1);
            } elseif ($newStatus == 2) {
                $question->downvote = max(0, $question->downvote - 1);
            }
            $existingReaction->delete();
            $question->save();

            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Reaction removed',
                'responseType' => 'success',
                'data' => $question,
            ], 200);
        }

        $message = '';

        if ($existingReaction) {
            if ($existingReaction->status == 1) {
                if ($newStatus == 2) { 
                    $question->upvote = max(0, $question->upvote - 1); 
                    $question->downvote++; 
                    $message = "like -1, dislike +1"; 
                } elseif ($newStatus == 0) { 
                    $question->upvote = max(0, $question->upvote - 1); 
                    $message = "like -1"; 
                }
            } elseif ($existingReaction->status == 2) {
                if ($newStatus == 1) { 
                    $question->downvote = max(0, $question->downvote - 1); 
                    $question->upvote++; 
                    $message = "dislike -1, like +1"; 
                } elseif ($newStatus == 0) { 
                    $question->downvote = max(0, $question->downvote - 1); 
                    $message = "dislike -1"; 
                }
            } elseif ($existingReaction->status == 0) {
                if ($newStatus == 1) { 
                    $question->upvote++; 
                    $message = "like +1"; 
                } elseif ($newStatus == 2) { 
                    $question->downvote++; 
                    $message = "dislike +1"; 
                }
            }

            $existingReaction->update(['status' => $newStatus]);

        } else {
            // New reaction
            if ($newStatus == 1) { 
                $question->upvote++; 
                $message = "like +1"; 
            } elseif ($newStatus == 2) { 
                $question->downvote++; 
                $message = "dislike +1"; 
            }

            FourmQuestionReaction::create([
                'question_id' => $questionId,
                'user_id' => $userId,
                'status' => $newStatus,
            ]);
        }

        $question->save();

        return response()->json([
            'responseCode' => '200',
            'responseMessage' => 'Status updated successfully',
            'responseType' => 'success',
            'data' => $question,
            'action' => $message,
        ], 200);

    } catch (ModelNotFoundException $e) {
        return response()->json([
            'responseCode' => '404',
            'responseMessage' => 'Question not found',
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



public function questionsByUser(Request $request)
{
    try {
        $userId = $request->get('user_id'); // Request se user_id lo
        if (!$userId) {
            return response()->json([
                'responseCode' => '400',
                'responseMessage' => 'user_id is required.',
                'responseType' => 'fail'
            ], 200);
        }

        // Current logged in user ki id nikal lo (reaction check ke liye)
        $currentUserId = Auth::id();

        // Same query jo index me hai, bas filter user_id ke hisaab se
        $question = DB::table('forum_question')
            ->join('users', 'forum_question.user_id', '=', 'users.id')
            ->leftJoin('forum_question_reaction as reaction', function($join) use ($currentUserId) {
                $join->on('forum_question.id', '=', 'reaction.question_id')
                     ->where('reaction.user_id', '=', $currentUserId);
            })
            ->select(
                'forum_question.id',
                'users.id as user_id',
                'users.name as username',
                'users.profile as userprofile',
                'forum_question.title',
                'forum_question.file',
                'forum_question.upvote',
                'forum_question.downvote',
                'forum_question.created_at',
                DB::raw('IFNULL(reaction.status, 2) as current_user_reaction')
            )
            ->where('forum_question.user_id', $userId) // User filter
            ->orderBy('forum_question.created_at', 'desc');

        $perPage = $request->perpage ?? 15; 
        $paginatedData = $question->paginate($perPage);

        $response = [
            'responseCode' => '200',
            'responseType' => 'success',
            'data' => $paginatedData->items(),
            'pagination' => [
                'total' => $paginatedData->total(),
                'per_page' => $paginatedData->perPage(),
                'current_page' => $paginatedData->currentPage(),
                'last_page' => $paginatedData->lastPage(),
            ],
        ];

        return response()->json($response, 200);

    } catch (\Exception $e) {
        return response()->json([
            'responseCode' => '401',
            'responseMessage' => 'An error occurred: ' . $e->getMessage(),
            'responseType' => 'error'
        ], 200);
    }
}




}
