<?php

namespace App\Http\Requests;

use App\Models\Portal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PortalRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slug'))) {
            $this->merge(['slug' => Str::upper($this->input('slug'))]);
        }
    }

    public function rules(): array
    {
        $portal = $this->route('portal');

        $rules = [
            'name' => ['required', 'string', 'max:255', Rule::unique('portals')->ignore($portal)],
            'slug' => ['required', 'string', 'max:50', 'regex:/^[A-Z0-9]+$/', Rule::unique('portals')->ignore($portal)],
            'portal_link' => ['nullable', 'string', 'url:http,https', 'max:2048'],
            'description' => ['nullable', 'string', 'max:1000'],
            'maintenance_message' => ['nullable', 'string', 'max:1000'],
        ];

        // A new portal starts active and online.
        return $portal ? $rules + [
            'status' => ['sometimes', 'required', Rule::in([Portal::ACTIVE, Portal::INACTIVE])],
            'is_down' => ['sometimes', 'required', 'boolean'],
        ] : $rules;
    }

    /** This app cannot be switched off, or lose the slug it knows itself by, from its own page. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $portal = $this->route('portal');

            if (! $portal?->isThisApp()) {
                return;
            }
            if ($this->input('slug') !== $portal->slug) {
                $validator->errors()->add('slug', "This app runs on this portal, so its slug stays {$portal->slug}.");
            }
            if ($this->input('status') === Portal::INACTIVE) {
                $validator->errors()->add('status', 'This app runs on this portal, so it cannot be paused.');
            }
            if ($this->boolean('is_down')) {
                $validator->errors()->add('is_down', 'This app runs on this portal, so it cannot be taken down from here.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'slug.regex' => 'Use only letters and numbers, without spaces.',
            'portal_link.url' => 'Enter a full link that starts with http:// or https://.',
        ];
    }
}
