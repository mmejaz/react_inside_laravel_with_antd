<?php

namespace App\Http\Controllers;

use App\Http\Resources\TrustedDeviceResource;
use App\Models\User;
use App\Services\TrustedDeviceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** A user's devices, for those who may change the user. */
class TrustedDeviceController extends Controller
{
    public function __construct(private TrustedDeviceService $devices) {}

    public function index(User $user): AnonymousResourceCollection
    {
        return TrustedDeviceResource::collection($this->devices->list($user));
    }

    public function destroy(User $user, int $id): JsonResponse
    {
        $this->devices->remove($user, $id);

        return response()->json(['message' => 'Device removed. The next login there asks for a code.']);
    }
}
