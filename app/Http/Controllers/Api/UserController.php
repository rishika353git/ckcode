<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Otp;
use App\Models\Profile;
use App\Models\User;
use App\Models\Wallet;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use App\Models\Court;
use App\Models\AreaPractice;
use App\Models\Skill;

/** @OA\Info(
    *    title="Councel Connect",
    *    version="1.0.0",
    * )
    */
class UserController extends Controller
{
    public function index()
    {
        $users = User::select('name', 'email', 'mobile')->get();
        if (count($users) > 0) {
            $response = [
                'responseMessage' => count($users) . ' users found',
                'responseType' => 'success',
                'responseData' => $users,
            ];
        } else {
            $response = [
                'responseMessage' => count($users) . ' users found',
                'responseType' => 'fail',

            ];
        }
        return response()->json($response, 200);
    }

    function generateOTP()
    {
        $otp = rand(1000, 9999);
        return $otp;
    }

    public function register(Request $request)
{
    // Validating the incoming request with optimized validation rules
    $validator = Validator::make($request->all(), [
        'name' => 'required|string',
        'email' => 'required|email|unique:users,email',
        'mobile' => ['required', 'min:10', 'unique:users,mobile', 'regex:/^[1-9]\d{9}$/'],
        'password' => ['required', 'min:8', 'confirmed'],
        'password_confirmation' => 'required',
        'fcm_token' => 'required|string',
    ]);

    // Early return if validation fails
    if ($validator->fails()) {
        return response()->json([
            'responseCode' => '400',
            'responseMessage' => $validator->errors()->first(),
            'responseType' => 'fail',
        ], 200);
    }

    // Check if the mobile number already exists, earlier for efficiency
    $mobile = $request->input('mobile');
    $user = User::where('mobile', $mobile)->first();

    if ($user) {
        return response()->json([
            'responseCode' => '400',
            'responseMessage' => 'Mobile number already exists',
            'responseType' => 'fail',
        ], 200);
    }

    // Prepare user data for creation
    $data = [
        'name' => $request->input('name'),
        'email' => $request->input('email'),
        'mobile' => $request->input('mobile'),
        'password' => Hash::make($request->input('password')),
        'fcm_token' => $request->input('fcm_token'),
    ];

    // Wrap user creation and OTP generation in one transaction for better performance
    DB::beginTransaction();
    try {
        // Create the user
        $user = User::create($data);

        // Generate OTP
        $generatedOTP = $this->generateOTP();
        Otp::create([
            'mobile' => $request->input('mobile'),
            'otp' => $generatedOTP,
            'generatetime' => now()->addMinutes(10),
        ]);

        // Create profile for the user
        Profile::create([
            'user_id' => $user->id,
            'previous_experiences' => "[]",
            'description' => "not set",
            'home_courts' => "[]",
            'area_of_practice' => "[]",
            'top_5_skills' => "[]",
        ]);

        // Create wallet for the user
        Wallet::create([
            'user_id' => $user->id,
            'total_coins' => "[]",
        ]);

        // Commit transaction
        DB::commit();
    } catch (\Exception $e) {
        // Rollback on failure
        DB::rollBack();
        return response()->json([
            'responseCode' => '200',
            'responseMessage' => $e->getMessage(),
            'responseType' => 'fail',
        ], 500);
    }

    // Return success response with OTP and other data
    return response()->json([
        'responseCode' => '200',
        'responseMessage' => 'OTP Sent Successfully',
        'responseType' => 'success',
        'otp' => $generatedOTP,
        'mobile' => $request->input('mobile'),
        'fcm_token' => $request->input('fcm_token'),
    ], 200);
}



    public function verification(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile' => ['required', 'min:10', 'regex:/^[1-9]\d{9}$/'],
            'otp' => ['required', 'min:4', 'max:4'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'responseCode' => '200',
                'responseMessage' => $validator->errors()->first(),
                'responseType' => 'fail'],
                200);
        }

        $user = User::where('mobile', $request->mobile)->first();

        if (!$user) {
            return response()->json(['responseCode' => '200','responseMessage' => 'User not found', 'responseType' => 'fail'], 200);
        }

        $otp = Otp::where('mobile', $request->mobile)->where('otp', $request->otp)->where('generatetime','>',now())->orderBy('id','desc')->first();
        if (!$otp) {
            return response()->json(['responseCode' => '200','responseMessage' => 'Invalid otp', 'responseType' => 'fail'], 200);
        }

        $token = $user->createToken('auth-token')->plainTextToken;
        DB::beginTransaction();

        try {
        	if($user->mobile_verified != 1){
            $user->mobile_verified_at = Carbon::now();
            $user->mobile_verified = 1;
        	}
            $user->remember_token = $token;
            $user->save();
            $otp->delete();
            // Wallet creation

            DB::commit();
            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'User Verified Successfully',
                'responseType' => 'success',
                'token' => $token,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Internal Server Error',
                'responseType' => 'fail',
                'error_msg' => $e->getMessage()], 200);
        }
    }

    public function resendotp(Request $request)
    {
        // Validate the input
        $validator = Validator::make($request->all(), [
            'mobile' => ['required', 'min:10', 'regex:/^[1-9]\d{9}$/'],
        ]);

        // Return validation errors, if any
        if ($validator->fails()) {
            return response()->json([
                'responseCode' => '200',
                'responseMessage' => $validator->messages()->first(),
                'responseType' => 'fail'
            ], 200);
        }

        // Check if the mobile number is registered
        $otpRecord = Otp::where('mobile', $request->mobile)->first();
        $currentTime = time();

        if (is_null($otpRecord)) {
            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Please enter the registered mobile number.',
                'responseType' => 'error',
            ], 200);
        }

        $generate_otp_time = strtotime($otpRecord->generatetime);

        // Check if the OTP was generated recently
        // if ($currentTime - $generate_otp_time < 95) {
        //     return response()->json([
        //         'responseCode' => '200',
        //         'responseMessage' => 'Please try after some time.',
        //         'responseType' => 'error',
        //     ], 200);
        // }

        // Generate a new OTP and update the record
        DB::beginTransaction();
        try {
            $generatedOTP = $this->generateOTP();
            $otpRecord->otp = $generatedOTP;
            $otpRecord->generatetime = date('Y-m-d H:i:s', $currentTime + 10 * 60);
            $otpRecord->save();
            DB::commit();
        } catch (\Exception $err) {
            DB::rollBack();
            Log::error($err->getMessage());

            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Internal Server Error',
                'responseType' => 'fail',
                'error_msg' => $err->getMessage(),
            ], 500);
        }

        return response()->json([
            'responseCode' => '200',
            'responseMessage' => 'OTP Sent Successfully',
            'responseType' => 'success',
            'otp' => $generatedOTP,
            'mobile' => $request->mobile,
        ], 200);
    }

public function currentuserdetails(Request $request) {
        $userId = Auth::id();
        $user = User::find($userId);

        if (!$user) {
            return response()->json([
                'responseCode' => '404',
                'responseMessage' => 'User not found',
                'responseType' => 'error',
                'responseData' => '',
            ], 404);
        }

        return response()->json([
            'responseCode' => '200',
            'responseMessage' => 'User data',
            'responseType' => 'success',
            'responseData' => $user,
        ], 200);
    }


    public function resetpassword(Request $request){

        $validator = Validator::make($request->all(), [
            'mobile' => ['required', 'min:10', 'regex:/^[1-9]\d{9}$/'],
        ]);

        // Return validation errors, if any
        if ($validator->fails()) {
            return response()->json([
                'responseCode' => '200',
                'responseMessage' => $validator->messages()->first(),
                'responseType' => 'fail'
            ], 200);
        }

        $user = User::where('mobile', $request->mobile)->first();

        if (!$user) {
            return response()->json(['responseCode' => '200','responseMessage' => 'User not found', 'responseType' => 'fail'], 200);
        }

                $generatedOTP = $this->generateOTP();
                $otpdata = [
                    'mobile' => $request->mobile,
                    'otp' => $generatedOTP,
                    'generatetime' => date('Y-m-d H:i:s', strtotime('+10 minutes')),
                ];

                DB::beginTransaction();
                try {
                    $otp = Otp::create($otpdata);
                    DB::commit();

                    return response()->json([
                        'responseCode' => '200',
                        'responseMessage' => 'OTP Sent Successfully',
                        'responseType' => 'success',
                        'otp' => $generatedOTP,
                        'mobile' => $request->mobile,
                    ], 200);

                } catch (\Exception $e) {
                    DB::rollBack();
                    return response()->json([
                        'responseCode' => '200',
                        'responseMessage' => $e->getMessage(),
                        'responseType'=>'fail',
                    ], 200);
                }
    }

    public function rpotp_verfication(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'mobile' => ['required', 'min:10', 'regex:/^[1-9]\d{9}$/'],
            'otp' => ['required', 'min:4', 'max:4'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'responseCode' => '200',
                'responseMessage' => $validator->errors()->first(),
                'responseType' => 'fail'],
                200);
        }

        $user = User::where('mobile', $request->mobile)->first();

        if (!$user) {
            return response()->json(['responseCode' => '200','responseMessage' => 'User not found', 'responseType' => 'fail'], 200);
        }

        $otp = Otp::where('mobile', $request->mobile)->where('otp', $request->otp)->where('generatetime','>',now())->orderBy('id','desc')->first();
        if (!$otp) {
            return response()->json(['responseCode' => '200','responseMessage' => 'Invalid otp', 'responseType' => 'fail'], 200);
        }

        $token = $user->createToken('auth-token')->plainTextToken;
        DB::beginTransaction();

        try {
        	if($user->mobile_verified != 1){
            $user->mobile_verified_at = Carbon::now();
            $user->mobile_verified = 1;
        	}
            $user->remember_token = $token;
            $user->save();
            $otp->delete();
            // Wallet creation

            DB::commit();
            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Resend Password Otp Verified  Successfully',
                'responseType' => 'success',
                'token' => $token,
            ], 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Internal Server Error',
                'responseType' => 'fail',
                'error_msg' => $e->getMessage()], 200);
        }
    }

    public function updatePassword(Request $request)
    {
        // Validate the input
        $validator = Validator::make($request->all(), [
            'password' => ['required', 'min:8', 'confirmed'],
            'password_confirmation' => 'required',
        ]);

        // Return validation errors, if any
        if ($validator->fails()) {
            return response()->json([
                'responseCode' => '400',
                'responseMessage' => $validator->errors()->first(),
                'responseType' => 'fail'
            ], 200);
        }

        // Get the authenticated user's ID
        $userId = Auth::id();

        // Begin a database transaction
        DB::beginTransaction();
        try {
            // Find the authenticated user
            $user = User::find($userId);

            // Update the user's password
            if ($user) {
                $user->password = Hash::make($request->password);
                $user->save();

                DB::commit();
                $request->user()->currentAccessToken()->delete();
                return response()->json([
                    'responseCode' => '200',
                    'responseMessage' => 'Password updated successfully',
                    'responseType' => 'success'
                ], 200);
            } else {
                throw new \Exception('User not found');
            }
        } catch (\Exception $e) {
            // Rollback the transaction on error
            DB::rollBack();
            // Log the error message
            Log::error($e->getMessage());

            return response()->json([
                'responseCode' => '500',
                'responseMessage' => 'Internal Server Error: ' . $e->getMessage(),
                'responseType' => 'fail'
            ], 200);
        }
    }
    
    public function getUserProfile(Request $request)
    {
        try {
            // Fetch the authenticated user's profile
            $user = User::find($request->user()->id);
    
            if (!$user) {
                return response()->json([
                    'message' => 'User not found',
                    'status' => 'fail',
                ], 404);
            }
    
            // Handle fields that may be stored as JSON strings or arrays
            foreach (['previous_experiences'] as $field) {
                if (isset($user->$field)) {
                    if (!is_array($user->$field)) {
                        $decoded = json_decode($user->$field, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $user->$field = $decoded;
                        }
                    }
                } else {
                    $user[$field] = [];
                }
            }
    
            // home_courts
            if (is_array($user->home_courts)) {
                $courtIds = $user->home_courts;
                $courts = DB::table('court')->whereIn('id', $courtIds)->get(['id', 'name']);
                $user->home_courts = $courts->map(function ($court) {
                    return [
                        'id' => $court->id,
                        'name' => $court->name
                    ];
                })->toArray();
            } else {
                $user->home_courts = [];
            }
    
            // area_of_practice
            if (is_array($user->area_of_practice)) {
                $practiceAreaIds = $user->area_of_practice;
                $practices = DB::table('area_practice')->whereIn('id', $practiceAreaIds)->get(['id', 'name']);
                $user->area_of_practice = $practices->map(function ($practice) {
                    return [
                        'id' => $practice->id,
                        'name' => $practice->name
                    ];
                })->toArray();
            } else {
                $user['area_of_practice'] = [];
            }
    
            // top_5_skills
            if (is_array($user->top_5_skills)) {
                $skillIds = $user->top_5_skills;
                $skills = DB::table('skill')->whereIn('id', $skillIds)->get(['id', 'name']);
                $user->top_5_skills = $skills->map(function ($skill) {
                    return [
                        'id' => $skill->id,
                        'name' => $skill->name
                    ];
                })->toArray();
            } else {
                $user['top_5_skills'] = [];
            }
    
            // Followers and followings count
            $followersCount = DB::table('followers')
                ->where('following_id', $user->id)
                ->count();
    
            $followingsCount = DB::table('followers')
                ->where('follower_id', $user->id)
                ->count();
    
            $user->followers_count = $followersCount;
            $user->followings_count = $followingsCount;
    
            // Get following user IDs
            $followingIds = DB::table('followers')
                ->where('follower_id', $user->id)
                ->pluck('following_id')
                ->toArray();
    
            $user->followings = $followingIds;
    
            // ✅ Also get followers IDs
            $followersIds = DB::table('followers')
                ->where('following_id', $user->id)
                ->pluck('follower_id')
                ->toArray();
    
            $user->followers = $followersIds;
    
            return response()->json([
                'responseMessage' => 'User profile fetched successfully',
                'responseType' => 'success',
                'responseCode' => '200',
                'data' => $user,
            ], 200);
    
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'An error occurred while fetching the profile',
                'status' => 'fail',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
    
 public function updateProfile(Request $request)
    {
        // Validate incoming fields
        $validator = Validator::make($request->all(), [
            'year_of_enrollment' => 'sometimes|required|integer',
            'name' => 'sometimes|required|string|max:255',
            'current_designation' => 'sometimes|required|string',
            'previous_experiences.*' => 'sometimes|required|string',
            'home_courts'=>  'nullable|json',
            'area_of_practice'=>  'nullable|json',
            'law_school' => 'sometimes|required|string',
            'batch' => 'sometimes|required|string',
            'linkedin_profile' => 'sometimes|required|url',
            'description' => 'sometimes|required|string',
            'profile_tagline' => 'sometimes|required|string',
            'top_5_skills'=>  'nullable|json',
            'total_follow' => 'sometimes|required|integer',
            'total_followers' => 'sometimes|required|integer',
            'questions_asked' => 'sometimes|required|integer',
            'answers_given' => 'sometimes|required|integer',
            'profile' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'bannerImage' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'resume' => 'nullable|file|mimes:pdf,doc,docx|max:10240',
            'reason' => 'sometimes|required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'status' => 'fail',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $user = User::find($request->user()->id);
            if (!$user) {
                return response()->json([
                    'message' => 'User not found.',
                    'status' => 'fail',
                ], 404);
            }

$updateData = $request->only([
    'year_of_enrollment',
    'name',
    'current_designation',
    'previous_experiences',
    'home_courts',
    'area_of_practice',
    'law_school',
    'batch',
    'linkedin_profile',
    'description',
    'profile_tagline',
    'top_5_skills',
    'total_follow',
    'total_followers',
    'questions_asked',
    'answers_given',
    'reason',
    'resume', // <-- Add this line
]);


            // Handle profile image
            if ($request->hasFile('profile')) {
                $updateData['profile'] = $request->file('profile')->store('profiles', 'public');
                Log::info('Profile image stored: ' . $updateData['profile']);
            }

            // Handle banner image
            if ($request->hasFile('bannerImage')) {
                $updateData['bannerImage'] = $request->file('bannerImage')->store('uploads', 'public');
                Log::info('Banner image stored: ' . $updateData['bannerImage']);
            }

if ($request->hasFile('resume')) {
    $resumeFile = $request->file('resume');
    Log::info('Resume detected: '.$resumeFile->getClientOriginalName());
    $updateData['resume'] = $resumeFile->store('resumes', 'public');
    Log::info('Resume stored at: ' . $updateData['resume']);
}else {
                Log::warning('No resume detected in request');
            }

            // Handle JSON fields
            foreach (['home_courts', 'area_of_practice', 'top_5_skills'] as $field) {
                if ($request->filled($field)) {
                    $updateData[$field] = json_decode($request->input($field), true);
                } else {
                    $updateData[$field] = [];
                }
            }

            if (isset($updateData['area_of_practice'])) {
                $updateData['area_of_practice'] = array_map('intval', $updateData['area_of_practice']);
            }

            // Remove null values
            $updateData = array_filter($updateData, fn($value) => !is_null($value));

            // Log updateData before updating
            Log::info('UpdateData: ' . json_encode($updateData));

            // Update user
            $result = $user->update($updateData);
            Log::info('Update result: ' . json_encode($result));

            $updatedUser = User::find($request->user()->id);

            // Decode JSON fields
            foreach (['previous_experiences', 'home_courts', 'area_of_practice', 'top_5_skills'] as $field) {
                if (isset($updatedUser->$field) && is_string($updatedUser->$field)) {
                    $updatedUser->$field = json_decode($updatedUser->$field, true);
                }
            }

            return response()->json([
                'responseMessage' => 'Profile updated successfully.',
                'responseType' => 'success',
                'responseCode' => '200',
                'data' => $updatedUser,
            ]);

        } catch (\Exception $e) {
            Log::error('UpdateProfile Error: ' . $e->getMessage());
            return response()->json([
                'message' => 'Internal Server Error: ' . $e->getMessage(),
                'status' => 'fail',
            ], 500);
        }
    }

public function updateProfileImage(Request $request)
{
    try {
        // Validate profile
        $request->validate([
            'profile' => 'required|image|mimes:jpeg,png,jpg,gif', 
        ]);

        // Retrieve the authenticated user
        $user = auth()->user();

        if (!$user) {
            return response()->json([
                'responseCode' => '404',
                'responseMessage' => 'User not found',
                'responseType' => 'fail'
            ], 404);
        }

        // Handle file upload if provided
        if ($request->hasFile('profile')) {
            // Store the uploaded profile image in the 'profiles' directory within the 'public' disk
            $profilePath = $request->file('profile')->store('profiles', 'public');
           // dd($request->hasFile('profile'));
            // Update the user's profile field with the new image path
            $user->profile = $profilePath;
          //dd($profilePath);
        }

        // Set card_front and card_back as empty strings if not provided
        $user->card_front = $user->card_front ?? '';
        $user->card_back = $user->card_back ?? '';
        $user->profile = $user->profile ?? '';
        $user->bannerImage = $user->bannerImage ?? '';
        $user->reason = $user->reason ?? '';

        // Save the user's updated information
        $user->save();

          // Decode JSON fields if they are not arrays already
          $user->previous_experiences = is_array($user->previous_experiences) ? $user->previous_experiences : json_decode($user->previous_experiences, true) ?? [];
          $user->top_5_skills = is_array($user->top_5_skills) ? $user->top_5_skills : json_decode($user->top_5_skills, true) ?? [];

          // Fetch and decode court data for home_courts
          if (is_array($user->home_courts)) {
              $courts = Court::whereIn('id', $user->home_courts)->get(['id', 'name']);
              $user->home_courts = $courts->toArray();
          } else {
              $user->home_courts = json_decode($user->home_courts, true) ?? [];
              $courts = Court::whereIn('id', $user->home_courts)->get(['id', 'name']);
              $user->home_courts = $courts->toArray();
          }

          // Fetch and decode area of practice data for area_of_practice
          if (is_array($user->area_of_practice)) {
              $areasOfPractice = AreaPractice::whereIn('id', $user->area_of_practice)->get(['id', 'name']);
              $user->area_of_practice = $areasOfPractice->toArray();
          } else {
              $user->area_of_practice = json_decode($user->area_of_practice, true) ?? [];
              $areasOfPractice = AreaPractice::whereIn('id', $user->area_of_practice)->get(['id', 'name']);
              $user->area_of_practice = $areasOfPractice->toArray();
          }

          if (is_array($user->top_5_skills)) {
              // If it's already an array, fetch the corresponding skills
              $skills = Skill::whereIn('id', $user->top_5_skills)->get(['id', 'name']);
              $user->top_5_skills = $skills->toArray();
          } else {
              // Try to decode JSON, default to an empty array if decoding fails
              $decodedSkills = json_decode($user->top_5_skills, true);
              
              // If decoded result is null or not an array, set it to an empty array
              if (is_null($decodedSkills) || !is_array($decodedSkills)) {
                  $decodedSkills = [];
              }
          
              // Fetch the corresponding skills based on the decoded array
              $skills = Skill::whereIn('id', $decodedSkills)->get(['id', 'name']);
              $user->top_5_skills = $skills->toArray();
          }
        
        // Return a success response with the updated user data
       // dd($user);
        return response()->json([
            'responseCode' => '200',
            'responseMessage' => 'Profile image updated successfully',
            'responseType' => 'success',
            'data' => $user
        ]);

    } catch (\Exception $e) {
        // Return an error response with the exception message
        return response()->json([
            'responseCode' => '500',
            'responseMessage' => 'Internal Server Error: ' . $e->getMessage(),
            'responseType' => 'fail'
        ], 500);
    }
}

public function updateBannerImage(Request $request)
{
    // Validate the input
    $validator = Validator::make($request->all(), [
        'bannerImage' => 'required|image|mimes:jpeg,png,jpg,gif,svg',
    ]);

    // Return validation errors, if any
    if ($validator->fails()) {
        return response()->json([
            'responseCode' => '400',
            'responseMessage' => $validator->errors()->first(),
            'responseType' => 'fail'
        ], 200);
    }

    // Get the authenticated user's ID
    $userId = Auth::id();

    // Handle the banner image upload
    if ($request->hasFile('bannerImage')) {
        $bannerImageFilename = time() . "_banner." . $request->file('bannerImage')->getClientOriginalExtension();
        $request->file('bannerImage')->storeAs('uploads', $bannerImageFilename, 'public');
        $bannerImage = 'uploads/' . $bannerImageFilename; // Save the path to the database
    } else {
        return response()->json([
            'responseCode' => '400',
            'responseMessage' => 'Banner image is required.',
            'responseType' => 'fail'
        ], 200);
    }

    // Begin a database transaction
    DB::beginTransaction();
    try {
        // Find the user by their ID
        $user = User::find($userId);

        // Update the user's banner image if the user is found
        if ($user) {
            $user->bannerImage = $bannerImage;

            // Set card_front, card_back, profile, bannerImage, and reason as empty strings if not provided
            $user->card_front = $user->card_front ?? '';
            $user->card_back = $user->card_back ?? '';
            $user->profile = $user->profile ?? '';
            $user->reason = $user->reason ?? '';

            // Save the updated user data
            $user->save();
            DB::commit();

            // Decode JSON fields if they are not arrays already
            $user->previous_experiences = is_array($user->previous_experiences) ? $user->previous_experiences : json_decode($user->previous_experiences, true) ?? [];
            $user->top_5_skills = is_array($user->top_5_skills) ? $user->top_5_skills : json_decode($user->top_5_skills, true) ?? [];

            // Fetch and decode court data for home_courts
            if (is_array($user->home_courts)) {
                $courts = Court::whereIn('id', $user->home_courts)->get(['id', 'name']);
                $user->home_courts = $courts->toArray();
            } else {
                $user->home_courts = json_decode($user->home_courts, true) ?? [];
                $courts = Court::whereIn('id', $user->home_courts)->get(['id', 'name']);
                $user->home_courts = $courts->toArray();
            }

            // Fetch and decode area of practice data for area_of_practice
            if (is_array($user->area_of_practice)) {
                $areasOfPractice = AreaPractice::whereIn('id', $user->area_of_practice)->get(['id', 'name']);
                $user->area_of_practice = $areasOfPractice->toArray();
            } else {
                $user->area_of_practice = json_decode($user->area_of_practice, true) ?? [];
                $areasOfPractice = AreaPractice::whereIn('id', $user->area_of_practice)->get(['id', 'name']);
                $user->area_of_practice = $areasOfPractice->toArray();
            }

            if (is_array($user->top_5_skills)) {
                // If it's already an array, fetch the corresponding skills
                $skills = Skill::whereIn('id', $user->top_5_skills)->get(['id', 'name']);
                $user->top_5_skills = $skills->toArray();
            } else {
                // Try to decode JSON, default to an empty array if decoding fails
                $decodedSkills = json_decode($user->top_5_skills, true);
                
                // If decoded result is null or not an array, set it to an empty array
                if (is_null($decodedSkills) || !is_array($decodedSkills)) {
                    $decodedSkills = [];
                }
            
                // Fetch the corresponding skills based on the decoded array
                $skills = Skill::whereIn('id', $decodedSkills)->get(['id', 'name']);
                $user->top_5_skills = $skills->toArray();
            }
            

            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Banner Image uploaded successfully',
                'responseType' => 'success',
                'data' => $user
            ], 200);
        } else {
            throw new \Exception('User not found');
        }
    } catch (\Exception $e) {
        // Rollback the transaction on error
        DB::rollBack();
        // Log the error message
        Log::error($e->getMessage());

        return response()->json([
            'responseCode' => '500',
            'responseMessage' => 'Internal Server Error: ' . $e->getMessage(),
            'responseType' => 'fail',
        ], 500);
    }
}

public function getUserById($id)
{
    try {
        $user = User::find($id);

        if ($user) {
            // Decode JSON fields
            foreach (['previous_experiences', 'top_5_skills'] as $field) {
                if (isset($user->$field)) {
                    if (!is_array($user->$field)) {
                        $decoded = json_decode($user->$field, true);
                        if (json_last_error() === JSON_ERROR_NONE) {
                            $user->$field = $decoded;
                        } else {
                            $user->$field = [];
                        }
                    }
                } else {
                    $user->$field = [];
                }
            }

            // Courts
            if (is_array($user->home_courts)) {
                $courts = Court::whereIn('id', $user->home_courts)->get(['id', 'name']);
                $user->home_courts = $courts->toArray();
            }

            // Area of practice
            if (is_array($user->area_of_practice)) {
                $areasOfPractice = AreaPractice::whereIn('id', $user->area_of_practice)->get(['id', 'name']);
                $user->area_of_practice = $areasOfPractice->toArray();
            }

            // Skills
            if (is_array($user->top_5_skills)) {
                $skills = Skill::whereIn('id', $user->top_5_skills)->get(['id', 'name']);
                $user->top_5_skills = $skills->toArray();
            }

            // Replace null / not set
            $fieldsToReplace = [
                'current_designation', 'law_school', 'batch',
                'linkedin_profile', 'description', 'profile_tagline',
                'top_5_skills', 'reason', 'mobile_verified_at',
                'card_front', 'card_back'
            ];
            foreach ($fieldsToReplace as $field) {
                if (is_null($user->$field) || $user->$field === 'not set') {
                    $user->$field = '';
                }
            }

            // Followers / followings count & IDs
            $followersCount = DB::table('followers')->where('following_id', $user->id)->count();
            $followingsCount = DB::table('followers')->where('follower_id', $user->id)->count();

            $user->followers_count = $followersCount;
            $user->followings_count = $followingsCount;

            $user->followings = DB::table('followers')
                ->where('follower_id', $user->id)
                ->pluck('following_id')
                ->toArray();

            $user->followers = DB::table('followers')
                ->where('following_id', $user->id)
                ->pluck('follower_id')
                ->toArray();

            // is_following check
            $user->is_following = !empty($user->following_id) && $user->following_id > 0;

            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Data retrieved successfully',
                'responseType' => 'success',
                'data' => $user
            ], 200);

        } else {
            return response()->json([
                'responseCode' => '404',
                'responseMessage' => 'User not found',
                'responseType' => 'fail'
            ], 404);
        }

    } catch (\Exception $e) {
        Log::error($e->getMessage());
        return response()->json([
            'responseCode' => '500',
            'responseMessage' => 'Internal Server Error: ' . $e->getMessage(),
            'responseType' => 'fail',
        ], 500);
    }
}




//added method delete it if not works
public function uploadCardImage(Request $request)
{
    // Validate the input
    $validator = Validator::make($request->all(), [
        'front' => 'required|image|mimes:jpeg,png,jpg,gif,svg|',
        'back' => 'required|image|mimes:jpeg,png,jpg,gif,svg|',
    ]);

    // Return validation errors, if any
    if ($validator->fails()) {
        return response()->json([
            'responseCode' => '400',
            'responseMessage' => $validator->errors()->first(),
            'responseType' => 'fail'
        ], 200);
    }

    // Handle the front image
    if ($request->hasFile('front')) {
        $frontImageFilename = time() . "_front." . $request->file('front')->getClientOriginalExtension();
        $request->file('front')->storeAs('uploads', $frontImageFilename, 'public');
        $frontImage = 'uploads/' . $frontImageFilename; 
    } else {
        return response()->json([
            'responseCode' => '400',
            'responseMessage' => 'Front image is required.',
            'responseType' => 'fail'
        ], 200);
    }

    // Handle the back image
    if ($request->hasFile('back')) {
        $backImageFilename = time() . "_back." . $request->file('back')->getClientOriginalExtension();
        $request->file('back')->storeAs('uploads', $backImageFilename, 'public');
        $backImage = 'uploads/' . $backImageFilename; 
    } else {
        return response()->json([
            'responseCode' => '400',
            'responseMessage' => 'Back image is required.',
            'responseType' => 'fail'
        ], 200);
    }

    // Get the authenticated user's ID
    $userId = Auth::id();

    // Begin a database transaction
    DB::beginTransaction();
    try {
        // Find the user by their ID
        $user = User::find($userId);

        // Update the user's card images if user is found
        if ($user) {
            // Update the front and back images
            $user->card_front = $frontImage;
            $user->card_back = $backImage;
            $user->save();
            DB::commit();

            return response()->json([
                'responseCode' => '200',
                'responseMessage' => 'Card Images uploaded successfully',
                'responseType' => 'success',
                'data' => $user
            ], 200);
        } else {
            throw new \Exception('User not found');
        }
    } catch (\Exception $e) {
        // Rollback the transaction on error
        DB::rollBack();
        // Log the error message
        Log::error($e->getMessage());

        return response()->json([
            'responseCode' => '500',
            'responseMessage' => 'Internal Server Error: ' . $e->getMessage(),
            'responseType' => 'fail',
        ], 500);
    }
}

//follow/unfollow


public function followerCount(){
    $followers = DB::table('followers')->where('following_id', Auth::user()->id)->count();
    $followings = DB::table('followers')->where('follower_id', Auth::user()->id)->count();

    return response()->json([
        'responseCode' => '200',
        'responseMessage' => 'Followers fetches successfully',
        'responseType' => 'success',
        'data' => [
            'followers' => $followers,
            'followings'    => $followings
        ]
    ], 200);
}

public function follow(Request $request)
{
    $request->validate([
        'following_id' => 'required|exists:users,id',
    ]);

    $follower = Auth::user();
    $followingId = $request->input('following_id');

    if ($follower->id == $followingId) {
        return response()->json([
            'responseCode' => '400',
            'responseType' => 'error',
            'message' => 'You cannot follow yourself'
        ], 400);
    }

    $alreadyFollowing = DB::table('followers')
        ->where('follower_id', $follower->id)
        ->where('following_id', $followingId)
        ->exists();

    if ($alreadyFollowing) {
        return response()->json([
            'responseCode' => '400',
            'responseType' => 'error',
            'message' => 'You are already following this user'
        ], 400);
    }

    DB::table('followers')->insert([
        'follower_id' => $follower->id,
        'following_id' => $followingId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return response()->json([
        'responseCode' => '200',
        'responseType' => 'success',
        'message' => 'User followed successfully'
    ], 200);
}



// Unfollow a user and update the `users` table
public function unfollow(Request $request)
{
    // Validate the request to ensure following_id is provided
    $request->validate([
        'following_id' => 'required|exists:users,id',
    ]);
    


    $follower = Auth::user();
    $followingId = $request->input('following_id');
    $follower_id = $follower->id;
    
    $is_delete = DB::table('followers')
        ->where(function($q) use($followingId, $follower_id){
            return $q->where('follower_id', $follower_id)
            ->where('following_id', $followingId);
        })
        ->orWhere(function($q) use($followingId, $follower_id){
            return $q->where('following_id', $follower_id)
            ->where('follower_id', $followingId);
        })
        ->delete();
    
    // Set following_id and follower_id to null or 0 to indicate unfollow
    // $follower->following_id = 0;
    // $follower->save();

    // $userToUnfollow = User::find($followingId);
    // if ($userToUnfollow) {
    //     $userToUnfollow->follower_id = 0;
    //     $userToUnfollow->save();
    // }

    return response()->json([
        'responseCode' => '200',
        'responseType' => 'success',
        'message' => 'User unfollowed successfully'
    ], 200);
}

// Get the following users' details
public function getFollowingNames(Request $request)
{
    // $request->validate([
    //     'follow_id' => 'required|exists:users,id',
    // ]);

    // $user = User::find($request->follow_id);
    

    // if (!$user) {
    //     return response()->json([
    //         'responseCode' => '404',
    //         'responseType' => 'error',
    //         'message' => 'User not found'
    //     ], 404);
    // }

    // // Get the following users based on the `following_id`
    // $followingUsers = User::where('id', $user->following_id)->get(['id', 'name', 'email', 'profile', 'user_roll']);

    $follow_ids = DB::table('followers')->where('follower_id', Auth::user()->id)->orWhere('following_id', Auth::user()->id)->get();

    $user_id_array = [];
    foreach($follow_ids as $key => $follow){
        if($follow->follower_id == Auth::user()->id && $follow->follower_id != NULL){
            if(!in_array($follow->following_id, $user_id_array)){
                $user_id_array[] = $follow->following_id;
            }
        }
        else{
            if(!in_array($follow->follower_id, $user_id_array)){
                $user_id_array[] = $follow->follower_id;
            }
        }
    }

    $followingUsers = User::whereIn('id', $user_id_array)->get(['id', 'name', 'email', 'profile', 'user_roll']);

    return response()->json([
        'responseCode' => '200',
        'responseType' => 'success',
        'following' => $followingUsers
    ], 200);
}

// Search following users by name
public function searchFollowingNames(Request $request)
{
    // $request->validate([
    //     'user_id' => 'required|exists:users,id',
    //     'name' => 'nullable|string',
    // ]);

    // $user = User::find($request->user_id);

    // if (!$user) {
    //     return response()->json([
    //         'responseCode' => '404',
    //         'responseType' => 'error',
    //         'message' => 'User not found'
    //     ], 404);
    // }

    // // Search for following users based on name
    // $query = User::where('id', $user->following_id);

    // if (!empty($request->name)) {
    //     $query->where('name', 'like', '%' . $request->name . '%');
    // }

    $follow_ids = DB::table('followers')->where('follower_id', Auth::user()->id)->orWhere('following_id', Auth::user()->id)->get();

    $user_id_array = [];
    foreach($follow_ids as $key => $follow){
        if($follow->follower_id == Auth::user()->id && $follow->follower_id != NULL){
            if(!in_array($follow->following_id, $user_id_array)){
                $user_id_array[] = $follow->following_id;
            }
        }
        else{
            if(!in_array($follow->follower_id, $user_id_array)){
                $user_id_array[] = $follow->follower_id;
            }
        }
    }

    $followingUsersQuery = User::whereIn('id', $user_id_array);
    if($request->name){
        $followingUsersQuery->where('name', 'like', '%'.$request->name.'%');
    }
    
    $followingUsers = $followingUsersQuery->get(['id', 'name', 'email', 'profile', 'user_roll']);

    if ($followingUsers->isEmpty()) {
        return response()->json([
            'responseCode' => '200',
            'responseType' => 'success',
            'message' => 'No following users found',
            'following' => []
        ], 200);
    }

    return response()->json([
        'responseCode' => '200',
        'responseType' => 'success',
        'following' => $followingUsers
    ], 200);
}

}