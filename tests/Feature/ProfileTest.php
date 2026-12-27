<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\ModuleTestCase;

/** The My Account page. */
class ProfileTest extends ModuleTestCase
{
    private User $me;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        // Even a user without any role has this page.
        $this->me = $this->member(['name' => 'Ali', 'email' => 'ali@x.test']);
        $this->actingAs($this->me);
    }

    private function jpg(int $kilobytes = 10): UploadedFile
    {
        return UploadedFile::fake()->create('me.jpg', $kilobytes, 'image/jpeg');
    }

    public function test_guests_are_refused(): void
    {
        $this->app['auth']->guard('web')->logout();

        $this->getJson('/api/profile')->assertUnauthorized();
        $this->postJson('/api/profile/picture', ['picture' => $this->jpg()])->assertUnauthorized();
        $this->getJson('/api/profile/picture')->assertUnauthorized();
    }

    public function test_it_starts_empty(): void
    {
        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Ali')
            ->assertJsonPath('data.date_of_birth', null)
            ->assertJsonPath('data.picture_url', null);
    }

    public function test_it_shows_my_details(): void
    {
        $this->me->profile()->create(['date_of_birth' => '2000-05-17', 'city' => 'Lahore']);

        $this->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.date_of_birth', '2000-05-17')
            ->assertJsonPath('data.city', 'Lahore');
    }

    public function test_only_the_picture_can_be_changed(): void
    {
        $values = ['name' => 'Neo', 'email' => 'neo@x.test', 'city' => 'Multan'];

        $this->postJson('/api/profile', $values)->assertStatus(405);
        $this->putJson('/api/profile', $values)->assertStatus(405);
        // Fortify's own route for it is off.
        $this->putJson('/user/profile-information', $values)->assertStatus(405);
        $this->postJson('/api/profile/picture', ['picture' => $this->jpg()] + $values)->assertOk();

        $this->assertSame(['Ali', 'ali@x.test'], [$this->me->fresh()->name, $this->me->fresh()->email]);
        $this->assertNull($this->me->profile()->sole()->city);
    }

    public function test_the_picture(): void
    {
        $url = $this->postJson('/api/profile/picture', ['picture' => $this->jpg()])->assertOk()->json('data.picture_url');
        $this->getJson('/api/user')->assertJsonPath('picture_url', $url);
        $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        // Another user sees their own picture, or none.
        $this->actingAs($this->member())->get($url)->assertNotFound();

        // A new picture takes the place of the old one.
        $this->actingAs($this->me->fresh());
        $new = $this->postJson('/api/profile/picture', ['picture' => $this->jpg()])->json('data.picture_url');
        $this->assertNotSame($url, $new);
        $this->assertCount(1, Storage::disk('local')->allFiles());

        $this->deleteJson('/api/profile/picture')->assertOk()->assertJsonPath('data.picture_url', null);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_only_small_pictures_are_taken(): void
    {
        $files = [
            $this->jpg(3000),
            UploadedFile::fake()->create('me.svg', 5, 'image/svg+xml'),
            UploadedFile::fake()->create('me.php', 5, 'text/x-php'),
        ];

        foreach ($files as $file) {
            $this->postJson('/api/profile/picture', ['picture' => $file])->assertJsonValidationErrorFor('picture');
        }
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }

    public function test_deleting_a_user_deletes_their_profile_and_picture(): void
    {
        $this->postJson('/api/profile/picture', ['picture' => $this->jpg()])->assertOk();

        $this->actingAs($this->superAdmin())->deleteJson("/api/users/{$this->me->id}")->assertOk();

        $this->assertDatabaseCount('profiles', 0);
        $this->assertCount(0, Storage::disk('local')->allFiles());
    }
}
