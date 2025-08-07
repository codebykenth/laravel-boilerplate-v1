<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use App\Services\CRUDService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    protected $authService, $crudService;
    public function __construct(AuthService $authService, CRUDService $crudService)
    {
        $this->authService = $authService;
        $this->crudService = $crudService;
    }

    /**
     * * Authenticates the user
     * 
     * @param $request Get email and password
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $user = $this->authService->login($credentials);

        $token = $this->authService->createApiToken($user);

        return response()->json([
            'success' => true,
            'token' => $token,
            'data' => $user
        ]);
    }

    /**
     * * Remove the current token of authenticated user
     * 
     * @return \Illuminate\Http\JsonResponse|mixed
     */
    public function logout()
    {
        $this->authService->logout();
        return response()->json([
            'success' => true,
            'message' => 'User logout successfully'
        ]);
    }

    /**
     * * Send email verification notification to user
     * 
     * @param $request Get user email
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function sendEmailVerification(Request $request)
    {
        $request->validate(['email' => 'required|email|exists:users,email'], [
            'email.required' => 'The email field is required.',
            'email.email' => 'Please provide a valid email address.',
            'email.exists' => 'The email address does not exist in our records.',
        ]);

        $this->authService->sendEmailVerificationLink($request);

        return response()->json([
            'success' => true,
            'message' => 'Verification link sent.'
        ]);
    }

    /**
     * * Verify the email of user
     * 
     * Marks the email as verified
     * Send an verify email notification gmail
     * @param int $id
     * @param string $hash
     * @return \Illuminate\Contracts\View\View
     */
    public function verifyEmail(int $id, string $hash)
    {
        DB::beginTransaction();

        $validator = Validator::make(['id' => $id], [
            'id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            DB::rollBack();
            return view('email-verification-error', ['error' => 'Invalid user id.']);
        }

        $this->authService->verifyEmail($id, $hash);

        DB::commit();

        return view('email-verification-success');
    }

    /**
     * * Send a password reset notification to user
     * 
     * @param $request Get user email
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function sendPasswordResetLink(Request $request)
    {
        DB::beginTransaction();
        $data = $request->validate(['email' => 'required|email']);
        $response = $this->authService->sendPasswordResetLink($data);
        DB::commit();
        return response()->json([
            'success' => true,
            'message' => $response
        ]);
    }

    /**
     * * Reset the password in database
     * 
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\View\View
     */
    public function resetPassword(Request $request)
    {
        try {
            // Validate the request
            $request->validate([
                'email' => 'required|email',
                'token' => 'required',
                'password' => 'required|min:8|confirmed',
            ]);

            return $this->authService->resetPassword($request);

        } catch (ValidationException $e) {
            return view('password-reset', [
                'errors' => $e->validator->errors(),
                'email' => $request->email,
                'token' => $request->token,
            ]);
        } catch (Exception $e) {
            return view('password-reset-error', ['error' => $e->getMessage()]);
        }
    }
    
    /**
     * * Get provider link where user can login
     * 
     * @param mixed $provider facebook or google
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function redirectToProvider($provider)
    {
        $targetUrl = $this->authService->getTargetSocialUrl($provider);
        return response()->json([
            'success' => true,
            'url' => $targetUrl,
        ]);
    }

    /**
     * * Creates user and return token if there is no error
     * 
     * @param string $provider facebook or google
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function handleProviderCallback(string $provider)
    {
        $user = $this->authService->handleProviderCallback($provider);

        $token = $this->authService->createApiToken($user); // $user->createToken($user->name)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Logged in',
            'token' => $token,
        ]);
    }
}
