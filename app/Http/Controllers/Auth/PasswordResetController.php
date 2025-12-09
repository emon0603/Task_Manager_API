<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\SendPasswordResetCode;
use App\Models\PasswordResetCode;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;

class PasswordResetController extends Controller
{
    // 1) Request a code -> POST /api/password/request-code
    public function requestCode(Request $request)
{
    $request->validate([
        'email' => 'required|email',
    ]);

    $userExists = DB::table('users')->where('email', $request->email)->exists();

    if (!$userExists) {
        return response()->json([
            'status' => 'error',
            'message' => 'The email address you entered is not registered in our system.'
        ], 404);
    }

    $code = rand(100000, 999999);
    $expiresAt = now()->addMinutes(10);

    DB::table('password_reset_codes')->insert([
        'email' => $request->email,
        'code' => $code,
        'expires_at' => $expiresAt,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Mail::to($request->email)->send(new SendPasswordResetCode($code, $expiresAt));

    return response()->json([
        'status' => 'success',
        'message' => 'A verification code has been sent to your email.'
    ]);
}


   public function verifyCode(Request $request)
{
    $request->validate([
        'email' => 'required|email',
        'code' => 'required|string|size:6',
    ]);

    $record = PasswordResetCode::where('email', $request->email)
        ->where('code', $request->code)
        ->where('expires_at', '>=', Carbon::now())
        ->latest()
        ->first();

    if (! $record) {
        return response()->json(['message' => 'Invalid or expired code.'], 422);
    }

    $maxAttempts = 1;

    // check if verify_count column exists and increment
    if ($record->verify_count >= $maxAttempts) {
        return response()->json(['message' => 'Invalid or expired code.'], 422);
    }

    // increment verify count
    $record->increment('verify_count');

    return response()->json([
        'message' => 'Code verified. You may now reset your password.',
        'attempts_left' => $maxAttempts - $record->verify_count
    ], 200);
}



    // 3) Reset password -> POST /api/password/reset
    public function reset(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'code' => 'required|string|size:6',
            'password' => 'required|string|min:8|confirmed', // password_confirmation
        ]);

        $record = PasswordResetCode::where('email', $request->email)
            ->where('code', $request->code)
            // either not used (we allowed verify to mark used) or allow last valid not used
            ->where('expires_at', '>=', Carbon::now())
            ->latest()
            ->first();

        if (! $record || $record->used) {
            return response()->json(['message' => 'Invalid or expired code.'], 422);
        }

        $user = User::where('email', $request->email)->first();
        if (! $user) {
            return response()->json(['message' => 'Invalid user.'], 422);
        }

        // update password
        $user->password = Hash::make($request->password);
        $user->save();

        // mark code used
        $record->update(['used' => true]);

        return response()->json(['message' => 'Password has been reset successfully.'], 200);
    }
}
