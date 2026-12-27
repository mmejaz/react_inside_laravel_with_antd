<?php

namespace App\Http\Controllers;

use App\Services\ModuleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurrentUserController extends Controller
{
    /** The signed-in user, with what the React app shows its pages by: their permissions in this portal and its hidden modules. */
    public function __invoke(Request $request, ModuleService $modules): JsonResponse
    {
        $user = $request->user();
        $portalId = getPermissionsTeamId() ?? 0;

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'picture_url' => $user->profile?->pictureUrl(),
            'is_super_admin' => $user->isSuperAdmin(),
            'permissions' => $user->permissionNames($portalId),
            // What the top bar offers to choose from.
            'branches' => $user->availableBranches()->map->only('id', 'name', 'is_active'),
            'hidden_modules' => $modules->hiddenIn($portalId),
        ]);
    }
}
