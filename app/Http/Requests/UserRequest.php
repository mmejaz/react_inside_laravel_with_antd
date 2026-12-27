<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesProfile;
use App\Models\Branch;
use App\Models\Role;
use App\Models\Student;
use App\Models\Teacher;
use App\Rules\UniqueEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UserRequest extends FormRequest
{
    use ValidatesProfile;

    protected function prepareForValidation(): void
    {
        // Fortify looks the email up in lower case when signing in.
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', new UniqueEmail($user)],
            // Left empty while editing, the password stays as it is.
            'password' => [$user ? 'nullable' : 'required', 'string', Password::default(), 'confirmed'],
            'is_super_admin' => ['sometimes', 'required', 'boolean'],
            // The ids of all the user's roles; each role knows its portal. Left out, they stay as they are.
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['integer', 'distinct'],
            // Left out, they stay as they are.
            'branches' => ['sometimes', 'array'],
            'branches.*' => ['integer', 'distinct'],
            // Left out, it stays as it is.
            'profile' => ['sometimes', 'array'],
            // Nobody has to have a profile, but one that is started must be complete.
            ...$this->profileRules(
                isRequired: $this->collect('profile')->contains(fn ($value) => filled($value)),
            ),
        ];
    }

    public function attributes(): array
    {
        return $this->profileAttributes();
    }

    public function messages(): array
    {
        return $this->profileMessages();
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty()) {
                $this->checkPassword($validator);
                $this->checkSuperAdmin($validator);
                $this->checkRoles($validator);
                $this->checkBranches($validator);
            }
        }];
    }

    /** Their own page asks for the current password first; this must not be a way around it. */
    private function checkPassword(Validator $validator): void
    {
        if ($this->filled('password') && $this->route('user')?->is($this->user())) {
            $validator->errors()->add('password', 'Change your own password on the Password & MFA page.');
        }
    }

    private function checkSuperAdmin(Validator $validator): void
    {
        $user = $this->route('user');

        if (! $this->has('is_super_admin') || $this->boolean('is_super_admin') === (bool) $user?->isSuperAdmin()) {
            return;
        }

        if ($user?->is($this->user())) {
            $validator->errors()->add('is_super_admin', 'You cannot change your own access.');
        } elseif (! $this->user()->isSuperAdmin()) {
            $validator->errors()->add('is_super_admin', 'Only a Super Admin can change this.');
        }
    }

    private function checkRoles(Validator $validator): void
    {
        if (! $this->has('roles')) {
            return;
        }

        $user = $this->route('user');
        $wanted = $this->collect('roles')->map(fn ($id) => (int) $id);
        $current = $user ? $user->portalRoles->whereNotNull('portal_id')->pluck('id') : collect();
        $added = $wanted->diff($current);

        if ($added->isEmpty() && $current->diff($wanted)->isEmpty()) {
            return;
        }

        $roles = Role::with('permissions')->whereNotNull('portal_id')->findMany($wanted);

        $error = match (true) {
            (bool) $user?->is($this->user()) => 'You cannot change your own role.',
            $roles->count() !== $wanted->count() => 'One of these roles cannot be given.',
            $roles->duplicates('portal_id')->isNotEmpty() => 'Choose only one role in each portal.',
            ! $roles->only($added->all())->every(fn (Role $role) => $this->user()->covers($role)) => 'One of these roles has more access than you have in its portal, so you cannot give it.',
            default => null,
        };

        if ($error) {
            $validator->errors()->add('roles', $error);
        }
    }

    private function checkBranches(Validator $validator): void
    {
        $user = $this->route('user');
        $current = $user ? $user->branches->pluck('id') : collect();
        $wanted = $this->has('branches') ? $this->collect('branches')->map(fn ($id) => (int) $id) : $current;
        $added = $wanted->diff($current);

        if ($user && $added->isEmpty() && $current->diff($wanted)->isEmpty()) {
            return;
        }

        // A student or teacher is always in the branch of their record.
        $home = collect([$user?->student, $user?->teacher])->filter()
            ->first(fn (Student|Teacher $record) => ! $wanted->contains($record->branch_id));
        $mine = $this->user()->isSuperAdmin() ? null : $this->user()->branches->pluck('id');

        $error = match (true) {
            (bool) $user?->is($this->user()) => 'You cannot change your own branches.',
            (bool) $home => "They are in {$home->branch->name} as a ".Str::lower($home::ROLE).'. Move them on the '.$home::ROLE.'s page first.',
            (bool) $mine?->isNotEmpty() && $wanted->isEmpty() => 'Choose at least one of your branches.',
            (bool) $mine && $added->diff($mine)->isNotEmpty() => 'You can only give branches that you are in yourself.',
            Branch::where('is_active', true)->whereKey($added)->count() !== $added->count() => 'One of these branches is paused or no longer exists.',
            default => null,
        };

        if ($error) {
            $validator->errors()->add('branches', $error);
        }
    }
}
