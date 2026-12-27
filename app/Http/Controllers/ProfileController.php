<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfilePictureRequest;
use App\Http\Resources\ProfileResource;
use App\Services\ProfileService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Always the signed-in user's own profile, so it needs no permission. */
class ProfileController extends Controller
{
    public function __construct(private ProfileService $profiles) {}

    public function show(Request $request): ProfileResource
    {
        return ProfileResource::make($request->user());
    }

    public function picture(Request $request): StreamedResponse
    {
        return $this->profiles->picture($request->user());
    }

    public function storePicture(ProfilePictureRequest $request): ProfileResource
    {
        return ProfileResource::make($this->profiles->savePicture($request->user(), $request->file('picture')))
            ->additional(['message' => 'Profile picture saved.']);
    }

    public function destroyPicture(Request $request): ProfileResource
    {
        return ProfileResource::make($this->profiles->deletePicture($request->user()))
            ->additional(['message' => 'Profile picture removed.']);
    }
}
