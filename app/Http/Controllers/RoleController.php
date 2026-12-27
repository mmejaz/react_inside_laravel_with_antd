<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\Role;
use App\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class RoleController extends Controller
{
    public function __construct(private RoleService $roles)
    {
        $this->authorizeResource(Role::class, 'role');
    }

    public function index(ListRequest $request): AnonymousResourceCollection
    {
        return RoleResource::collection($this->roles->list($request->validated()));
    }

    /** The roles the signed-in user may give to others, by portal, for the user form. */
    public function options(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->roles->assignableBy($request->user())]);
    }

    public function store(RoleRequest $request): RoleResource
    {
        return RoleResource::make($this->roles->create($request->validated()))
            ->additional(['message' => 'Role added.']);
    }

    public function show(Role $role): RoleResource
    {
        return RoleResource::make($role->loadCount('users'));
    }

    public function update(RoleRequest $request, Role $role): RoleResource
    {
        return RoleResource::make($this->roles->update($role, $request->validated()))
            ->additional(['message' => 'Role updated.']);
    }

    public function destroy(Role $role): JsonResponse
    {
        $this->roles->delete($role);

        return response()->json(['message' => 'Role deleted.']);
    }
}
