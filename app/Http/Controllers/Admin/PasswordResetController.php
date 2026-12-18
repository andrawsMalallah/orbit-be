<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ForgotPasswordRequest;
use App\Http\Requests\Admin\ResetPasswordRequest;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/** "Forgot password?" on the dashboard login page, built on Laravel's own password reset. */
class PasswordResetController extends Controller
{
    public function sendLink(ForgotPasswordRequest $request): JsonResponse
    {
        try {
            Password::sendResetLink($request->safe()->only('email'));
        } catch (Throwable $exception) {
            Log::error('The password reset email could not be sent.', ['error' => $exception->getMessage()]);
        }

        // The same answer whatever happened, so nobody can learn which email is the admin's.
        return response()->json([
            'message' => 'If that email belongs to the admin, a link to choose a new password is on its way.',
        ]);
    }

    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $status = Password::reset(
            $request->safe()->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                // Whoever knew the old password is logged out everywhere.
                $user->tokens()->delete();

                event(new PasswordReset($user));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            // A wrong email gets the same answer as a bad link, so the form can't be used to guess the email.
            throw ValidationException::withMessages([
                'email' => ['This link is not valid for this email, or it has expired. Ask for a new link.'],
            ]);
        }

        return response()->json(['message' => 'Password changed. You can log in with your new password.']);
    }
}
