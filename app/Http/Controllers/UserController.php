<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateUserRequest;
use App\Http\Requests\UserRequest;
use App\Interfaces\UserInterface;
use App\Interfaces\UserServiceInterface;
use App\Jobs\SendUserPasswordSetupEmail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        protected UserServiceInterface $userService,
        protected UserInterface $userRepository,
    ) {}

    public function getAllUsers(Request $request): JsonResponse|View
    {
        if ($request->ajax()) {
            return $this->userService->getDataTable($request);
        }

        $roles = $this->userRepository->getAllRoles();
        $branches = $this->userRepository->getAllBranches();

        return view('webapps.user.user', compact('roles', 'branches'));
    }

    public function addUser(UserRequest $request): JsonResponse
    {
        try {
            $user = $this->userRepository->addUser($request->validated());

            SendUserPasswordSetupEmail::dispatch($user);

            return response()->json([
                'user' => $user,
                'status' => true,
                'message' => 'User created successfully.',
            ], 201);
        } catch (\Throwable $e) {
            Log::error('User creation failed', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => false,
                'message' => 'Something went wrong while creating the user.',
            ], 500);
        }
    }

    public function editUser(User $user): JsonResponse
    {
        return response()->json($this->userRepository->editUser($user));
    }

    public function updateUser(User $user, UpdateUserRequest $request): JsonResponse
    {
        $this->userRepository->updateUser($user, $request->validated());

        return response()->json([
            'status' => true,
            'message' => 'User updated successfully.',
        ]);
    }

    public function deleteUser(User $user): JsonResponse
    {
        $this->userRepository->deleteUser($user);

        return response()->json([
            'status' => true,
            'message' => 'User deleted successfully.',
        ]);
    }
}
