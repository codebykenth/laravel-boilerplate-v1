<?php

namespace App\Services;

use App\Jobs\EmailVerificationJob;
use App\Jobs\FileDeleteJob;
use App\Jobs\FileUploadJob;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;


class UserService
{
    protected $crudService, $fileService, $authService;

    public function __construct(CRUDService $crudService, FileService $fileService, AuthService $authService)
    {
        $this->crudService = $crudService;
        $this->fileService = $fileService;
        $this->authService = $authService;
    }

    /**
     * * Get all users
     * @return array|null
     */
    public function getAllUsers()
    {
        $users = $this->crudService->getAllPaginatedRecord(User::class);
        return $users;
    }

    /**
     * * Get user by id
     * @param int $id
     * @return object|null
     */
    public function getUser(int $id)
    {
        $user = $this->crudService->getRecordById(User::class, $id);

        return $user;
    }

    /**
     * * Create a user
     * @param array $data
     * @return object|null
     */
    public function createUser(Request $request, array $data)
    {
        $user = $this->authService->checkIfUserExists($data['email']);
        if ($user)
            throw new AuthenticationException('User already exists. Please create a new account.');

        $user = $this->crudService->createRecord(User::class, $data);

        EmailVerificationJob::dispatch($user);

        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');
            $tempPath = $file->store('temp');

            FileUploadJob::dispatch(
                modelName: 'User',
                filePaths: $tempPath,
                directory: 'users/profile_pictures',
                userId: $user->id,
                modelClass: User::class,
                modelId: $user->id,
                field: 'profile_picture'
            );
        }

        return $user;
    }

    /**
     * * Update user
     * @param int $id
     * @param array $data
     * @return bool|object|null
     */
    public function updateUser(int $id, array $data)
    {
        $user = $this->crudService->updateRecord(User::class, $id, $data);

        return $user;
    }

    /**
     * * Update profile picture of user
     * @param \Illuminate\Http\Request $request
     * @param int $id
     * @return bool|object|null
     */
    public function updateUserProfilePicture(Request $request)
    {
        if ($request->hasFile('profile_picture')) {
            $user = $this->getAuthenticatedUser();

            $file = $request->file('profile_picture');
            $tempPath = $file->store('temp');

            FileDeleteJob::dispatch(
                modelName: 'User',
                publicId: $user->public_id,
                resourceType: $user->resource_type
            );

            FileUploadJob::dispatch(
                'User',
                $tempPath,
                'users/profile_pictures',
                $user->id,
                User::class,
                $user->id,
                'profile_picture'
            );
        }
    }

    /**
     * * Delete an user
     * @param int $id
     * @return void
     */
    public function deleteUser(int $id)
    {
        $user = $this->getUser($id);

        if (!empty($user->public_id)) {
            FileDeleteJob::dispatch(
                modelName: 'User',
                publicId: $user->public_id,
                resourceType: $user->resource_type
            );
        }

        foreach ($user->tests as $test) {
            if (!empty($test->images)) {
                FileDeleteJob::dispatch(
                    modelName: 'Test',
                    files: $test->images
                );
            }
        }

        $this->crudService->deleteRecord(User::class, $id);
    }

    public function getAuthenticatedUser()
    {
        return Auth::user();
    }
}