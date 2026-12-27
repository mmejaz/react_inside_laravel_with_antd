<?php

namespace App\Http\Controllers;

use App\Http\Resources\LoginSessionResource;
use App\Models\User;
use App\Services\LoginSessionService;
use Illuminate\Http\JsonResponse;

/** Where a user is signed in, for those who may change the user. */
class LoginSessionController extends Controller
{
    public function __construct(private LoginSessionService $sessions) {}

    public function show(User $user): JsonResponse
    {
        $session = $this->sessions->current($user);

        return response()->json(['data' => $session ? LoginSessionResource::make($session) : null]);
    }

    public function destroy(User $user): JsonResponse
    {
        $this->sessions->signOut($user);

        return response()->json(['message' => "{$user->name} is signed out."]);
    }
}
