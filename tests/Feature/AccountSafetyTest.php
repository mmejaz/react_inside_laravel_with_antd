<?php

namespace Tests\Feature;

use App\Http\Responses\ResetLinkResponse;
use App\Services\ProfileService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\ModuleTestCase;

/** What someone could try against another person's account. */
class AccountSafetyTest extends ModuleTestCase
{
    public function test_the_reset_form_does_not_tell_who_has_an_account(): void
    {
        Notification::fake();
        $user = $this->member(['email' => 'me@x.test']);

        // The second one for the same person comes too soon, which would tell it as well.
        foreach (['me@x.test', 'me@x.test', 'nobody@x.test'] as $email) {
            $this->postJson('/forgot-password', ['email' => $email])
                ->assertOk()
                ->assertExactJson(['message' => ResetLinkResponse::MESSAGE]);
        }

        Notification::assertSentTimes(ResetPassword::class, 1);
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_the_reset_link_opens_this_app_whatever_the_request_says(): void
    {
        config(['app.url' => 'https://college.test/']);
        Notification::fake();
        $user = $this->member(['email' => 'me@x.test']);

        $this->postJson('http://evil.test/forgot-password', ['email' => 'me@x.test'])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class, fn (ResetPassword $mail) => str_starts_with(
            $mail->toMail($user)->actionUrl,
            "https://college.test/reset-password/{$mail->token}?email=me%40x.test",
        ));
    }

    public function test_the_current_password_cannot_be_guessed(): void
    {
        $this->actingAs($this->member());
        $guess = fn () => $this->putJson('/user/password', ['current_password' => 'wrong'] + $this->password());

        foreach (range(1, 6) as $try) {
            $guess()->assertUnprocessable();
        }
        $guess()->assertTooManyRequests();

        // It is each user's own count.
        $this->actingAs($this->member());
        $guess()->assertUnprocessable();
    }

    public function test_a_picture_stays_when_the_change_is_undone(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('profile-pictures/me.jpg', 'x');
        $profiles = app(ProfileService::class);

        DB::beginTransaction();
        $profiles->deleteFile('profile-pictures/me.jpg');
        DB::rollBack();
        Storage::disk('local')->assertExists('profile-pictures/me.jpg');

        DB::transaction(fn () => $profiles->deleteFile('profile-pictures/me.jpg'));
        Storage::disk('local')->assertMissing('profile-pictures/me.jpg');
    }
}
