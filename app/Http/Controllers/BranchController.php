<?php

namespace App\Http\Controllers;

use App\Http\Requests\BranchListRequest;
use App\Http\Requests\BranchRequest;
use App\Http\Resources\BranchResource;
use App\Models\Branch;
use App\Services\BranchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class BranchController extends Controller
{
    public function __construct(private BranchService $branches)
    {
        $this->authorizeResource(Branch::class, 'branch');
    }

    public function index(BranchListRequest $request): AnonymousResourceCollection
    {
        return BranchResource::collection($this->branches->list($request->validated()));
    }

    /** The signed-in user's branches to choose from, for the user form and table filter. */
    public function options(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->branches->options($request->user())]);
    }

    public function store(BranchRequest $request): BranchResource
    {
        return BranchResource::make($this->branches->create($request->validated()))
            ->additional(['message' => 'Branch added.']);
    }

    public function show(Branch $branch): BranchResource
    {
        return BranchResource::make($branch->loadCount('users'));
    }

    public function update(BranchRequest $request, Branch $branch): BranchResource
    {
        return BranchResource::make($this->branches->update($branch, $request->validated()))
            ->additional(['message' => 'Branch updated.']);
    }

    public function destroy(Branch $branch): JsonResponse
    {
        $this->branches->delete($branch);

        return response()->json(['message' => 'Branch deleted.']);
    }
}
