<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PermissionModulesRequest extends FormRequest
{
    public function rules(): array
    {
        return ['portal_id' => ['required', 'integer', Rule::exists('portals', 'id')]];
    }
}
