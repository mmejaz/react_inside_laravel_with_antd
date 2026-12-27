<?php

namespace App\Http\Requests\Concerns;

use App\Models\Profile;
use Illuminate\Validation\Rule;

/** The personal details of a user, the same in every form that has them. */
trait ValidatesProfile
{
    protected function profileRules(bool $isRequired): array
    {
        $required = $isRequired ? 'required' : 'nullable';

        return [
            'profile.date_of_birth' => [$required, 'date_format:Y-m-d', 'after:1900-01-01', 'before:today'],
            'profile.gender' => [$required, Rule::in(Profile::GENDERS)],
            'profile.phone' => ['nullable', 'string', 'regex:/^[0-9+() -]{7,20}$/'],
            'profile.father_name' => [$required, 'string', 'max:255'],
            'profile.father_phone' => [$required, 'string', 'regex:/^[0-9+() -]{7,20}$/'],
            'profile.country' => [$required, 'string', 'max:100'],
            'profile.state' => [$required, 'string', 'max:100'],
            'profile.city' => [$required, 'string', 'max:100'],
            'profile.postal_code' => [$required, 'string', 'max:20'],
            'profile.address' => ['nullable', 'string', 'max:500'],
            'profile.linkedin' => ['nullable', 'string', 'url:http,https', 'max:255'],
            'profile.github' => ['nullable', 'string', 'url:http,https', 'max:255'],
        ];
    }

    /** "The father name field is required.", without "profile." in it. */
    protected function profileAttributes(): array
    {
        return collect((new Profile)->getFillable())
            ->mapWithKeys(fn (string $field) => ["profile.{$field}" => str_replace('_', ' ', $field)])
            ->all();
    }

    protected function profileMessages(): array
    {
        return [
            'profile.phone.regex' => 'Enter a phone number, such as 0300 1234567.',
            'profile.father_phone.regex' => 'Enter a phone number, such as 0300 1234567.',
            'profile.linkedin.url' => 'Enter a full link that starts with http:// or https://.',
            'profile.github.url' => 'Enter a full link that starts with http:// or https://.',
        ];
    }
}
