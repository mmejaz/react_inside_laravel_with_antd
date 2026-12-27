<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListRequest;
use App\Http\Requests\PermissionModulesRequest;
use App\Http\Resources\PermissionResource;
use App\Models\Permission;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Only reads: permissions are written in the code and saved by modules:sync. */
class PermissionController extends Controller
{
    public function __construct(private PermissionService $permissions)
    {
        $this->authorizeResource(Permission::class, 'permission');
    }

    public function index(ListRequest $request): AnonymousResourceCollection
    {
        return PermissionResource::collection($this->permissions->list($request->validated()));
    }

    /** A portal's modules with their permissions, for the role form. */
    public function modules(PermissionModulesRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->permissions->byModule($request->integer('portal_id'), $request->user())]);
    }

    public function show(Permission $permission): PermissionResource
    {
        return PermissionResource::make($this->permissions->withModules($permission)->loadCount('roles'));
    }
}
