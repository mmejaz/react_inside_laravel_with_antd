<?php

namespace App\Http\Controllers;

use App\Http\Requests\PortalListRequest;
use App\Http\Requests\PortalRequest;
use App\Http\Resources\PortalResource;
use App\Models\Portal;
use App\Services\PortalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class PortalController extends Controller
{
    public function __construct(private PortalService $portals)
    {
        $this->authorizeResource(Portal::class, 'portal');
    }

    public function index(PortalListRequest $request): AnonymousResourceCollection
    {
        return PortalResource::collection($this->portals->list($request->validated()));
    }

    /** The portals to choose from in the forms and table filters. */
    public function options(): JsonResponse
    {
        return response()->json(['data' => $this->portals->options()]);
    }

    public function store(PortalRequest $request): PortalResource
    {
        return PortalResource::make($this->portals->create($request->validated()))
            ->additional(['message' => 'Portal added.']);
    }

    public function show(Portal $portal): PortalResource
    {
        return PortalResource::make($portal);
    }

    public function update(PortalRequest $request, Portal $portal): PortalResource
    {
        return PortalResource::make($this->portals->update($portal, $request->validated()))
            ->additional(['message' => 'Portal updated.']);
    }

    public function takeDown(Portal $portal): PortalResource
    {
        return PortalResource::make($this->portals->update($portal, ['is_down' => true]))
            ->additional(['message' => "{$portal->name} is in maintenance."]);
    }

    public function bringUp(Portal $portal): PortalResource
    {
        return PortalResource::make($this->portals->update($portal, ['is_down' => false]))
            ->additional(['message' => "{$portal->name} is open again."]);
    }

    public function regenerateKey(Portal $portal): PortalResource
    {
        return PortalResource::make($this->portals->regenerateKey($portal))
            ->additional(['message' => 'New bypass key made. The old one no longer works.']);
    }

    public function destroy(Portal $portal): JsonResponse
    {
        $this->portals->delete($portal);

        return response()->json(['message' => 'Portal deleted.']);
    }
}
