<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\OtpMail;
use App\Models\Otp;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class EmailVerificationController extends Controller
{
    public function send(Request $request)
    {
        $code = (string) random_int(100000, 999999);

        $result = DB::transaction(function () use ($request, $code) {
            $user = User::lockForUpdate()
                ->findOrFail($request->user()->id);

            if ($user->email_verified_at !== null) {
                return ['status' => 409, 'message' => 'Email already verified'];
            }

            $otp = Otp::where('user_id', $user->id)->first();

            if ($otp && $otp->sent_at->gt(now()->subSeconds(60))) {
                return ['status' => 429, 'message' => 'Wait before requesting another code'];
            }

            Otp::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'email' => $user->email,
                    'code_hash' => Hash::make($code),
                    'attempts' => 0,
                    'sent_at' => now(),
                    'expires_at' => now()->addMinutes(5),
                ]
            );

            return ['status' => 200, 'email' => $user->email];
        });

        if ($result['status'] !== 200) {
            return response()->json([
                'message' => $result['message']
            ], $result['status']);
        }

        try {
            Mail::to($result['email'])->send(new OtpMail($code));
        } catch (\Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Could not send verification email. Try again after 60 seconds.'
            ], 503);
        }

        return response()->json([
            'message' => 'OTP sent successfully'
        ]);
    }

    public function verify(Request $request)
    {
        $data = $request->validate([
            'code' => 'required|string|regex:/^[0-9]{6}$/',
        ]);

        $result = DB::transaction(function () use ($request, $data) {
            $user = User::lockForUpdate()
                ->findOrFail($request->user()->id);

            if ($user->email_verified_at !== null) {
                return ['status' => 409, 'message' => 'Email already verified'];
            }

            $otp = Otp::where('user_id', $user->id)->first();

            if (!$otp || $otp->email !== $user->email ||
                $otp->expires_at->lte(now())) {
                return ['status' => 422, 'message' => 'OTP missing or expired'];
            }

            if ($otp->attempts >= 5) {
                return ['status' => 429, 'message' => 'Too many attempts. Request a new OTP'];
            }

            if (!Hash::check($data['code'], $otp->code_hash)) {
                $otp->increment('attempts');

                return ['status' => 422, 'message' => 'Invalid OTP'];
            }

            $user->email_verified_at = now();
            $user->save();

            $otp->delete();

            return ['status' => 200, 'message' => 'Email verified successfully'];
        });

        return response()->json([
            'message' => $result['message']
        ], $result['status']);
    }
}
