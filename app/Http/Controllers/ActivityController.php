<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActivityListRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\ActivityResource;
use App\Services\ActivityService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\Activitylog\Models\Activity;

class ActivityController extends Controller
{
    public function __construct(private ActivityService $activities) {}

    /** What happened to every record, deleted ones too. */
    public function index(ActivityListRequest $request): AnonymousResourceCollection
    {
        return ActivityResource::collection($this->activities->list($request->validated(), $request->user()));
    }

    public function show(Request $request, Activity $activity): ActivityResource
    {
        abort_unless($this->activities->canSee($request->user(), $activity), 403);

        return ActivityResource::make($activity);
    }

    /** What happened to one record: /api/{resource}/{id}/activities. */
    public function forRecord(ListRequest $request, string $resource, int $id): AnonymousResourceCollection
    {
        $record = $this->activities->record($resource, $id);
        $this->authorize('view', $record);

        return ActivityResource::collection($this->activities->listFor($record, $request->validated()))
            ->additional(['created_by' => $this->activities->createdBy($record)]);
    }
}
