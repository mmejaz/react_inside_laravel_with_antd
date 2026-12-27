<?php

use App\Casts\EncryptedEmail;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Emails were readable in the database: in users, in the history and in reset tokens. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });
        Schema::table('users', function (Blueprint $table) {
            // An encrypted email is longer than 255 characters can be.
            $table->text('email')->change();
            $table->char('email_hash', 64)->nullable()->after('email');
        });

        foreach (DB::table('users')->get(['id', 'email']) as $user) {
            DB::table('users')->where('id', $user->id)->update([
                'email' => Crypt::encryptString($user->email),
                'email_hash' => EncryptedEmail::hash($user->email),
            ]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->char('email_hash', 64)->nullable(false)->unique()->change();
        });

        $this->changeHistory(fn (string $email) => Crypt::encryptString($email));
        // They are kept by the hash now. The old ones are only links that were not used within the hour.
        DB::table('password_reset_tokens')->delete();
    }

    public function down(): void
    {
        $this->changeHistory(fn (string $email) => Crypt::decryptString($email));
        DB::table('password_reset_tokens')->delete();

        foreach (DB::table('users')->get(['id', 'email']) as $user) {
            DB::table('users')->where('id', $user->id)->update(['email' => Crypt::decryptString($user->email)]);
        }

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email_hash']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_hash');
            $table->string('email')->unique()->change();
        });
    }

    private function changeHistory(Closure $change): void
    {
        foreach (DB::table('activity_log')->orderBy('id')->lazy() as $entry) {
            $properties = json_decode($entry->properties ?? '{}', true);

            foreach (['old', 'attributes', 'by'] as $part) {
                if (isset($properties[$part]['email'])) {
                    $properties[$part]['email'] = $change($properties[$part]['email']);
                }
            }

            DB::table('activity_log')->where('id', $entry->id)->update([
                'properties' => json_encode($properties),
                // "Ali updated by Boss (boss@x.test)"
                'description' => preg_replace('/ \([^\s()]+@[^\s()]+\)$/', '', $entry->description),
            ]);
        }
    }
};
