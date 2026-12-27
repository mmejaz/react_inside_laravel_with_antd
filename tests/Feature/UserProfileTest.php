<?php

namespace Tests\Feature;

use App\Models\User;
use Spatie\Activitylog\Models\Activity;
use Tests\ModuleTestCase;

/** The Profile tab of the user form. */
class UserProfileTest extends ModuleTestCase
{
    private const PROFILE = [
        'date_of_birth' => '2000-05-17',
        'gender' => 'male',
        'father_name' => 'Khan',
        'father_phone' => '0300 1234567',
        'country' => 'Pakistan',
        'state' => 'Punjab',
        'city' => 'Lahore',
        'postal_code' => '54000',
    ];

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = $this->member(['name' => 'Ali', 'email' => 'ali@x.test']);
        $this->actingAs($this->userWhoCan('dashboard.view', 'users.view', 'users.add', 'users.edit'));
    }

    private function save(array $values)
    {
        return $this->putJson("/api/users/{$this->user->id}", $values + ['name' => 'Ali', 'email' => 'ali@x.test']);
    }

    public function test_saving_it(): void
    {
        $this->save(['profile' => self::PROFILE])->assertOk();
        $this->save(['profile' => ['city' => 'Multan'] + self::PROFILE])->assertOk();
        // Without it, it stays as it is.
        $this->save([])->assertOk();

        $this->assertDatabaseCount('profiles', 1);
        $this->getJson("/api/users/{$this->user->id}")
            ->assertJsonPath('data.profile.date_of_birth', '2000-05-17')
            ->assertJsonPath('data.profile.city', 'Multan')
            ->assertJsonPath('data.profile.github', null);
        $this->actingAs($this->user)->getJson('/api/profile')->assertJsonPath('data.city', 'Multan');
    }

    public function test_a_new_user_can_have_one(): void
    {
        $form = ['name' => 'New', 'email' => 'new@x.test', 'profile' => self::PROFILE] + $this->password();
        $id = $this->postJson('/api/users', $form)->assertCreated()->json('data.id');

        $this->assertDatabaseHas('profiles', ['user_id' => $id, 'city' => 'Lahore']);
        $this->assertSame([], Activity::sole()->properties['notes']);
    }

    public function test_it_can_stay_empty_but_not_half_filled(): void
    {
        $this->save(['profile' => array_fill_keys(array_keys(self::PROFILE), null)])->assertOk();
        $this->assertDatabaseCount('profiles', 0);

        $this->save(['profile' => ['city' => 'Lahore']])
            ->assertJsonValidationErrors([
                'profile.date_of_birth',
                'profile.postal_code',
                'profile.father_name' => 'The father name field is required.',
            ])
            ->assertJsonMissingValidationErrors(['profile.city', 'profile.address']);
    }

    public function test_wrong_values_are_refused(): void
    {
        $wrong = [
            'date_of_birth' => now()->addDay()->format('Y-m-d'),
            'gender' => 'x',
            'father_phone' => 'call me',
            'linkedin' => 'javascript:alert(1)',
            'github' => 'github.com/ali',
        ];

        $this->save(['profile' => $wrong + self::PROFILE])
            ->assertJsonValidationErrors(array_map(fn (string $field) => "profile.{$field}", array_keys($wrong)));
        $this->save(['profile' => 'x'])->assertJsonValidationErrorFor('profile');
        $this->assertDatabaseCount('profiles', 0);
    }

    public function test_the_picture_cannot_be_set_here(): void
    {
        $this->save(['profile' => ['picture' => '../.env'] + self::PROFILE])->assertOk();

        $this->assertNull($this->user->profile()->sole()->picture);
    }

    public function test_the_history_does_not_show_personal_details(): void
    {
        $this->save(['profile' => self::PROFILE])->assertOk();
        // Nothing is different, so nothing is written down.
        $this->save(['profile' => self::PROFILE])->assertOk();

        $entry = Activity::sole();
        $this->assertSame(['Profile details changed'], $entry->properties['notes']);
        $this->assertStringNotContainsString('2000-05-17', $entry->toJson());
        $this->assertStringNotContainsString('1234567', $entry->toJson());
    }

    public function test_only_those_who_may_edit_the_user_see_it(): void
    {
        $this->user->profile()->create(self::PROFILE);
        $url = "/api/users/{$this->user->id}";

        $this->getJson($url)->assertJsonPath('data.profile.city', 'Lahore');
        $this->getJson('/api/users')->assertJsonMissingPath('data.0.profile');

        $this->actingAs($this->userWhoCan('dashboard.view', 'users.view'))->getJson($url)->assertOk()->assertJsonMissingPath('data.profile');
        $this->save(['profile' => self::PROFILE])->assertForbidden();
    }
}
