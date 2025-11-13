<?php

namespace App\Http\Controllers\API\Mobile\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Validator;

class EmailVerificationController extends Controller
{
    use ApiResponse;

    protected EmailService $emailService;

    public function __construct(EmailService $emailService)
    {
        $this->emailService = $emailService;
    }

    /**
     * Send email verification link
     * 
     * POST /api/v1/mobile/auth/email/resend-verification
     */
    public function resendVerification(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return $this->error('Email already verified', 400);
        }

        try {
            // Generate signed verification URL
            $verificationUrl = $this->generateVerificationUrl($user);

            // Send email
            $sent = $this->emailService->sendEmailVerification(
                $user->email,
                $verificationUrl
            );

            if (!$sent) {
                return $this->error('Failed to send verification email', 500);
            }

            return $this->ok(null, 'Verification email has been sent.');

        } catch (\Exception $e) {
            return $this->error('Failed to send verification email: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Verify email with signed URL
     * 
     * GET /api/v1/mobile/auth/email/verify/{id}/{hash}
     */
    public function verify(Request $request)
    {
        $user = User::findOrFail($request->route('id'));

        // Check if hash matches
        if (!hash_equals(
            (string) $request->route('hash'),
            sha1($user->getEmailForVerification())
        )) {
            return $this->error('Invalid verification link', 400);
        }

        // Check if signature is valid
        if (!$request->hasValidSignature()) {
            return $this->error('Invalid or expired verification link', 400);
        }

        if ($user->hasVerifiedEmail()) {
            return $this->ok(null, 'Email already verified');
        }

        try {
            $user->markEmailAsVerified();

            return $this->ok([
                'verified' => true,
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'email_verified_at' => $user->email_verified_at?->toIso8601String(),
                ],
            ], 'Email verified successfully');

        } catch (\Exception $e) {
            return $this->error('Failed to verify email: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Check email verification status
     * 
     * GET /api/v1/mobile/auth/email/verification-status
     */
    public function checkStatus(Request $request)
    {
        $user = $request->user();

        return $this->ok([
            'verified' => $user->hasVerifiedEmail(),
            'email' => $user->email,
            'verified_at' => $user->email_verified_at?->toIso8601String(),
        ]);
    }

    /**
     * Generate signed verification URL
     */
    protected function generateVerificationUrl(User $user): string
    {
        return URL::temporarySignedRoute(
            'mobile.verification.verify',
            now()->addHours(24),
            [
                'id' => $user->id,
                'hash' => sha1($user->getEmailForVerification()),
            ]
        );
    }
}
