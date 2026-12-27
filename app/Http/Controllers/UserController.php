<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserListRequest;
use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserController extends Controller
{
    public function __construct(private UserService $users)
    {
        $this->authorizeResource(User::class, 'user');
    }

    public function index(UserListRequest $request): AnonymousResourceCollection
    {
        return UserResource::collection($this->users->list($request->validated(), $request->user()));
    }

    public function store(UserRequest $request): UserResource
    {
        return UserResource::make($this->users->create($request->validated()))
            ->additional(['message' => 'User added.']);
    }

    public function show(User $user): UserResource
    {
        return UserResource::make($user->load('profile'));
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        return UserResource::make($this->users->update($user, $request->validated()))
            ->additional(['message' => 'User updated.']);
    }

    public function destroy(User $user): JsonResponse
    {
        $this->users->delete($user);

        return response()->json(['message' => 'User deleted.']);
    }
}
