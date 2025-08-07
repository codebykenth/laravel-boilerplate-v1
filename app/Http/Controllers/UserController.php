<?php

namespace App\Http\Controllers;

use App\Services\UserService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    protected $userService;
    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }
   
    /**
     * * Get all users
     * 
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $users = $this->userService->getAllUsers();
        return response()->json([
            'success' => true,
            'count' => count($users),
            'data' => $users
        ]);
    }

    /**
     * * Create a user / Register
     * 
     * @param Request $request
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'password' => 'required|min:4|string|max:255',
            'profile_picture' => 'nullable',
        ]);

        $data['password'] = bcrypt($data['password']);
        $data['created_at'] = now();
        $data['updated_at'] = now();

        DB::beginTransaction();
        $user = $this->userService->createUser($request, $data);
        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'User created successfully',
            'data' => $user
        ]);
    }

    /**
     * * Get user by id
     * 
     * @param string $id
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function show(string $id)
    {
        $user = $this->userService->getUser($id);

        return response()->json([
            'success' => true,
            'data' => $user
        ]);
    }

    /**
     * * Update user data
     * 
     * @param \Illuminate\Http\Request $request
     * @param string $id
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'email' => 'nullable|string|max:255',
            'password' => 'nullable|min:4|string|max:255',
        ]);

        $data['updated_at'] = now();

        DB::beginTransaction();
        $user = $this->userService->updateUser($id, $data);
        DB::commit();
        
        return response()->json([
            'success' => true,
            'message' => 'User updated successfully',
            'data' => $user
        ]);
    }

    /**
     * * Update user profile picture
     * 
     * @param \Illuminate\Http\Request $request
     * @param string $id
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function updateProfilePicture(Request $request)
    {
        $request->validate([
            'profile_picture' => 'required|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        DB::beginTransaction();
        $this->userService->updateUserProfilePicture($request);
        DB::commit();

        return response()->json([
            'success' => true,
            'message' => 'Profile picture updated successfully',
        ]);
    }

    /**
     * * Delete user 
     * 
     * @param string $id
     * @return mixed|\Illuminate\Http\JsonResponse
     */
    public function destroy(string $id)
    {
        $this->userService->deleteUser($id);
        return response()->json([
            'success' => true,
            'message' => 'User deleted successfully'
        ]);
    }
}
