<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TwoFactorController extends Controller
{
    public function __construct(private TwoFactorService $twoFactor) {}

    /** The signed-in user's own. */
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->twoFactor->status($request->user())]);
    }

    public function destroy(User $user): UserResource
    {
        return UserResource::make($this->twoFactor->turnOffFor($user))
            ->additional(['message' => 'MFA turned off. The user can set it up again.']);
    }
}
