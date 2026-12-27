<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\ModuleTestCase;

/** Nobody who gets hold of the database can read the emails in it. */
class EncryptedEmailTest extends ModuleTestCase
{
    private User $me;

    protected function setUp(): void
    {
        parent::setUp();

        $this->me = $this->superAdmin(['name' => 'Me', 'email' => 'me@x.test']);
    }

    private function assertNoEmailIn(string ...$tables): void
    {
        foreach ($tables as $table) {
            $rows = DB::table($table)->get();
            $this->assertNotEmpty($rows, $table);
            $this->assertStringNotContainsString('x.test', $rows->toJson(), $table);
        }
    }

    public function test_the_database_has_no_readable_email(): void
    {
        $this->actingAs($this->me);
        $form = ['name' => 'Ali', 'email' => 'ali@x.test'] + $this->password();
        $id = $this->postJson('/api/users', $form)->assertCreated()->assertJsonPath('data.email', 'ali@x.test')->json('data.id');
        $this->putJson("/api/users/{$id}", ['name' => 'Ali', 'email' => 'khan@x.test'])->assertOk();
        $this->deleteJson("/api/users/{$id}")->assertOk();
        $this->postJson('/logout');
        $this->postJson('/forgot-password', ['email' => 'me@x.test'])->assertOk();

        $this->assertNoEmailIn('users', 'activity_log', 'password_reset_tokens');
        // The app itself still shows them.
        $this->actingAs($this->me)->getJson('/api/activity-logs')
            ->assertJsonPath('data.0.by.email', 'me@x.test')
            ->assertJsonPath('data.1.changes.0', ['field' => 'email', 'old' => 'ali@x.test', 'new' => 'khan@x.test']);
        $this->getJson('/api/users')->assertJsonMissingPath('data.0.email_hash');
    }

    public function test_signing_in_in_any_case(): void
    {
        $this->postJson('/login', ['email' => 'nobody@x.test', 'password' => 'password'])->assertStatus(422);
        $this->postJson('/login', ['email' => 'ME@x.test', 'password' => 'password'])->assertOk();
        $this->getJson('/api/user')->assertJsonPath('email', 'me@x.test');
    }

    public function test_the_reset_link_works(): void
    {
        Notification::fake();
        $this->postJson('/forgot-password', ['email' => 'me@x.test'])->assertOk();

        Notification::assertSentTo($this->me, ResetPassword::class, function (ResetPassword $mail) {
            $url = $mail->toMail($this->me)->actionUrl;
            $this->assertStringContainsString("/reset-password/{$mail->token}?email=me%40x.test", $url);

            $form = ['email' => 'me@x.test'] + $this->password();
            $this->postJson('/reset-password', ['token' => 'wrong'] + $form)->assertStatus(422);
            $this->postJson('/reset-password', ['token' => $mail->token] + $form)->assertOk();

            return true;
        });
    }

    public function test_an_email_can_be_used_once(): void
    {
        $this->actingAs($this->me);
        $form = ['name' => 'Ali', 'email' => 'ME@x.test'] + $this->password();

        $this->postJson('/api/users', $form)
            ->assertJsonValidationErrors(['email' => 'The email has already been taken.']);
        // But I can keep mine.
        $this->putJson("/api/users/{$this->me->id}", ['name' => 'Me', 'email' => 'me@x.test'])->assertOk();
    }

    public function test_saving_the_same_email_is_not_a_change(): void
    {
        $before = DB::table('users')->value('email');

        $this->me->fill(['email' => 'me@x.test']);
        $this->assertFalse($this->me->isDirty());
        $this->me->save();

        $this->assertSame($before, DB::table('users')->value('email'));
    }

    public function test_the_migration_goes_both_ways(): void
    {
        $this->actingAs($this->me)->putJson("/api/users/{$this->me->id}", ['name' => 'Me', 'email' => 'new@x.test'])->assertOk();
        $migration = require database_path('migrations/2026_12_27_140000_encrypt_emails.php');

        $migration->down();
        $this->assertSame('new@x.test', DB::table('users')->value('email'));
        $this->assertSame('me@x.test', json_decode(DB::table('activity_log')->value('properties'), true)['old']['email']);
        // As it was written before emails were encrypted.
        DB::table('activity_log')->update(['description' => 'Me updated by Me (me@x.test)']);

        $migration->up();
        $this->assertNoEmailIn('users', 'activity_log');
        $this->assertSame('Me updated by Me', DB::table('activity_log')->value('description'));
        $this->assertSame('new@x.test', $this->me->fresh()->email);
    }
}
