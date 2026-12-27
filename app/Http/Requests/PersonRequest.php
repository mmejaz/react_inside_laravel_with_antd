<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ValidatesProfile;
use App\Models\Student;
use App\Models\Teacher;
use App\Rules\UniqueEmail;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * What the forms of students and teachers have in common, see PersonService.
 */
abstract class PersonRequest extends FormRequest
{
    use ValidatesProfile;

    /** The one that is edited, or null for a new one. */
    abstract protected function person(): Student|Teacher|null;

    /** @return class-string<Student|Teacher> */
    abstract protected function personClass(): string;

    protected function prepareForValidation(): void
    {
        // Fortify looks the email up in lower case when signing in.
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    public function rules(): array
    {
        $model = $this->personClass();
        $person = $this->person();

        return [
            'name' => ['required', 'string', 'max:255'],
            // Later they are changed on the Users page, by those who may open the account.
            ...$person ? [] : [
                'email' => ['required', 'string', 'email', 'max:255', new UniqueEmail],
                'password' => ['required', 'string', Password::default(), 'confirmed'],
            ],
            'branch_id' => ['required', 'integer'],
            'status' => ['required', Rule::in(array_keys($model::STATUSES))],
            // Left empty, a new person gets the next one.
            $model::NUMBER => [
                $person ? 'required' : 'nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9\/-]+$/',
                Rule::unique($model)->ignore($person),
            ],
            'profile' => ['required', 'array'],
            ...$this->profileRules(isRequired: true),
        ];
    }

    public function attributes(): array
    {
        return ['branch_id' => 'branch'] + $this->profileAttributes();
    }

    public function messages(): array
    {
        return [$this->personClass()::NUMBER.'.regex' => 'Use only letters, numbers, - and /.'] + $this->profileMessages();
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && $error = $this->branchError()) {
                $validator->errors()->add('branch_id', $error);
            }
        }];
    }

    /** A paused branch keeps its people, but gets nobody new. */
    private function branchError(): ?string
    {
        $person = $this->person();

        if ($person?->branch_id === $this->integer('branch_id')) {
            return null;
        }

        $branch = $this->user()->availableBranches()->find($this->integer('branch_id'));

        return match (true) {
            (bool) $person?->user->is($this->user()) => 'You cannot change your own branch.',
            ! $branch => 'Choose one of your own branches.',
            ! $branch->is_active => 'This branch is paused.',
            default => null,
        };
    }
}
