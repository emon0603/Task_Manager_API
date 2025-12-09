<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Mail\SendRegistrationCode;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;



class AuthController extends Controller
{
    // Step 1: Request code (POST /api/register/request-code)
    public function requestRegistrationCode(Request $request)
    {
        $request->validate([
            'firstname' => 'required|string|max:255',
            'lastname' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'mobile' => 'required|string|max:20',
            'password' => 'required|string|min:6|confirmed',
            'profile_pic' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:5120', // max 5MB
        ]);

        $code = rand(100000, 999999);
        $expiresAt = now()->addMinutes(10);

        $profilePicPath = null;

        if ($request->hasFile('profile_pic')) {
            $image = $request->file('profile_pic');

            // Resize image (example: 300x300) & compress
            $resizedImage = Image::make($image)->resize(300, 300, function ($constraint) {
                $constraint->aspectRatio();
                $constraint->upsize();
            })->encode('jpg', 75); // 75% quality

            // Save to storage
            $profilePicPath = 'profile_pics/' . uniqid() . '.jpg';
            Storage::disk('public')->put($profilePicPath, $resizedImage);
        }

        // Store temp info + code for verification
        DB::table('email_verifications')->insert([
            'email' => $request->email,
            'code' => $code,
            'expires_at' => $expiresAt,
            'created_at' => now(),
            'updated_at' => now(),
            'profile_pic_path' => $profilePicPath,
            'firstname' => $request->firstname,
            'lastname' => $request->lastname,
            'mobile' => $request->mobile,
            'password' => Hash::make($request->password),
        ]);

        Mail::to($request->email)->send(new SendRegistrationCode($code));

        return response()->json([
            'status' => 'success',
            'message' => 'Verification code sent to your email.',
        ]);
    }

    // Step 2: Verify code (POST /api/register/verify-code)
    public function verifyRegistrationCode(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
        ]);

        $record = DB::table('email_verifications')
                    ->where('email', $request->email)
                    ->where('code', $request->code)
                    ->where('expires_at', '>=', now())
                    ->where('used', false)
                    ->latest()
                    ->first();

        if (!$record) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        // mark code used
        DB::table('email_verifications')->where('id', $record->id)->update(['used' => true]);

        return response()->json(['message' => 'Code verified. You can complete registration.']);
    }

    // Step 3: Complete registration (POST /api/register/complete)
    public function completeRegistration(Request $request)
    {
        $request->validate([
            'email' => 'required|email|unique:users,email',
        ]);

        $record = DB::table('email_verifications')
                    ->where('email', $request->email)
                    ->where('used', true)
                    ->latest()
                    ->first();

        if (!$record) {
            return response()->json(['message' => 'Email not verified yet.'], 422);
        }

        $user = User::create([
            'firstname' => $record->firstname,
            'lastname' => $record->lastname,
            'email' => $record->email,
            'mobile' => $record->mobile,
            'password' => $record->password,
            'profile_pic' => $record->profile_pic_path,
        ]);

        // Generate URL to access image

        $profilePicUrl = url(Storage::url($user->profile_pic));




        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'profile_pic_url' => $profilePicUrl,
            'token' => $token,
        ], 201);
    }

    // Login
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Invalid credentials'], 401);
        }

        $token = $user->createToken('api_token')->plainTextToken;

        return response()->json([
            'user' => $user,
            'token' => $token,
        ]);
    }

    // Logout
    public function logout(Request $request)
    {
        $request->user()->tokens()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }
}
