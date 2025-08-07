<?php

namespace App\Services;

use App\Jobs\EmailVerificationJob;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Str;

class AuthService
{
    protected $crudService;

    public function __construct(CRUDService $crudService)
    {
        $this->crudService = $crudService;
    }

    /**
     * * Get the currently logged in user
     * 
     * Will throw an default laravel authentication execption if there is no user found when "auth:sanctum" middleware is used in route
     * @return User
     */
    public function getAuthenticatedUser()
    {
        $user = Auth::user(); 
        return $user;
    }

    /**
     * * Check if user email exists in database
     * 
     * @param string $email
     * @return User|null
     */
    public function checkIfUserExists(string $email)
    {
        $existingUser = User::where('email', $email)->first();
        return $existingUser ?? null;
    }

    /**
     * * Attempt to login the user
     * 
     * @param array $credentials
     * @throws \Illuminate\Auth\AuthenticationException
     * @return User Authenticated user
     */
    public function login(array $credentials)
    {
        if (!Auth::attempt($credentials))
            throw new AuthenticationException('Invalid credentials');

        $user = Auth::user();

        if (!$user->hasVerifiedEmail()) {
            EmailVerificationJob::dispatch($user);
            throw new AuthenticationException('Email not verified. Verification email is resent, please check your email.');
        }

        return $user;
    }

    /**
     * * Create API token for user to be used for authrization for protected routes
     * 
     * @param mixed $user
     */
    public function createApiToken($user)
    {
        return $user->createToken($user->name)->plainTextToken;
    }

    /**
     * * Removes the current token used of authenticated user
     * 
     * @return void
     */
    public function logout()
    {
        $user = $this->getAuthenticatedUser();
        $user->currentAccessToken()->delete();
    }

    /**
     * * Send an email notification to verify their account
     * 
     * @param \Illuminate\Http\Request $request
     * @throws \Illuminate\Auth\AuthenticationException
     * @return void
     */
    public function sendEmailVerificationLink(Request $request)
    {
        $user = $this->checkIfUserExists($request->email);
        if ($user->hasVerifiedEmail())
            throw new AuthenticationException('Email is already verified.');

        $user->sendEmailVerificationNotification(); // A method provided by Laravel to send the verification email.
    }

    /**
     * * Check if email is in database and mark it as verified if there is no errors
     * 
     * @param int $id
     * @param string $hash
     * @return \Illuminate\Contracts\View\View | null Returns a view if there is an error
     */
    public function verifyEmail(int $id, string $hash)
    {
        // Find the user
        $user = $this->crudService->getRecordById(User::class, $id);

        if (!$user) {
            DB::rollBack();
            return view('email-verification-error', ['error' => 'User not found.']);
        }

        // Verify the hash matches the user's email
        if (!hash_equals((string) $hash, sha1($user->getEmailForVerification()))) {
            DB::rollBack();
            return view('email-verification-error', ['error' => 'Invalid verification link.']);
        }

        // Mark the user's email as verified
        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }
    }

    /**
     * * Send a password reset link to the user's email address
     * 
     * This method generates a password reset token and sends it to the user's email for password recovery.
     * Must be called from frontend to initiate the password reset process.
     * @param array $data User's email address
     * @return array{message: array|string|null}
     */
    public function sendPasswordResetLink($data)
    {
        $status = Password::sendResetLink($data);


        return $status === Password::RESET_LINK_SENT
            ? __($status)
            : throw new AuthenticationException(__($status));
    }

    /**
     * * Resets the password in database
     * Remove all tokens from account
     * 
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function resetPassword(Request $request)
    {
        // Attempt to reset the password
        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => bcrypt($password),
                ])->save();

                $user->tokens()->delete(); // Revoke all tokens if using Sanctum
            }
        );
        if ($status === Password::PASSWORD_RESET) {
            // Return the success Blade view
            return view('password-reset-success');
        }

        return view('password-reset-error', ['error' => __($status)]);
    }

    /**
     * * Get url for social login
     * 
     * @param string $provider
     * @return string
     */
    public function getTargetSocialUrl(string $provider)
    {
        return Socialite::driver($provider)->redirect()->getTargetUrl();
    }

    /**
     * * Get the autheticated user from socialite
     * 
     * @param string $provider
     * @return \Laravel\Socialite\Contracts\User|null
     */
    public function getSocialiteUser(string $provider)
    {
        $socialiteUser = Socialite::driver($provider)->user();
        return $socialiteUser ?? null;
    }

    /**
     * * Handle authentication for social login
     * @param string $provider
     * @return User
     */
    public function handleProviderCallback(string $provider)
    {
        $socialiteUser = $this->getSocialiteUser($provider);

        // Save profile picture of user
        $profilePictureUrl = match ($provider) {
            'facebook' => $socialiteUser->getAvatar() . '?type=large&access_token=' . $socialiteUser->token,
            'google' => $socialiteUser->getAvatar(),
            default => 'https://via.placeholder.com/150'
        };

        // Find user, if it is not existing create a new user
        $user = User::firstOrCreate(
            ['email' => $socialiteUser->getEmail()],
            [
                'name' => $socialiteUser->getName() ?: $socialiteUser->getEmail(),
                'password' => bcrypt(Str::random(16)), // Generate a random password
                'email_verified_at' => now(),
                'profile_picture_url' => $profilePictureUrl,
                'provider_id' => $socialiteUser->getId(),
                'provider' => $provider,
            ]
        );

        return $user;
    }
}