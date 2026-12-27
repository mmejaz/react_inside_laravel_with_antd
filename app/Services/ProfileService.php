<?php

namespace App\Services;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A user's picture, which only they change on their account page, and their
 * details, which are changed with the user on the Users page.
 */
class ProfileService
{
    /** Pictures are not public: they are sent only through picture(). */
    private const DISK = 'local';

    private const FOLDER = 'profile-pictures';

    public function __construct(private ActivityService $activities) {}

    public function savePicture(User $user, UploadedFile $file): User
    {
        return $this->changePicture($user, $file->store(self::FOLDER, self::DISK), 'Profile picture changed');
    }

    public function deletePicture(User $user): User
    {
        return $user->profile?->picture
            ? $this->changePicture($user, null, 'Profile picture removed')
            : $user;
    }

    public function picture(User $user): StreamedResponse
    {
        $path = $user->profile?->picture;
        abort_unless($path && Storage::disk(self::DISK)->exists($path), 404);

        return Storage::disk(self::DISK)->response($path, null, [
            'Cache-Control' => 'private, max-age=31536000',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Removes the file of a picture that no profile has any more. Only once that is certain: a file does not come back. */
    public function deleteFile(?string $path): void
    {
        if ($path) {
            DB::afterCommit(fn () => Storage::disk(self::DISK)->delete($path));
        }
    }

    /** The user's profile with these details, not saved yet. Null when nothing is different. */
    public function changed(User $user, array $details): ?Profile
    {
        $profile = $this->profileOf($user);
        $isNew = ! $profile->exists;
        $profile->fill($details);

        return ($isNew ? array_filter($details) : $profile->isDirty()) ? $profile : null;
    }

    private function changePicture(User $user, ?string $path, string $note): User
    {
        $profile = $this->profileOf($user);
        $old = $profile->picture;

        $this->activities->track($user, fn () => $profile->forceFill(['picture' => $path])->save(), [$note]);
        $this->deleteFile($old);

        return $user->setRelation('profile', $profile);
    }

    private function profileOf(User $user): Profile
    {
        return $user->profile()->firstOrNew();
    }
}
