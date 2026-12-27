<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Paging, search and the portal filter, the same for every module's list.
 */
class ListRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'page' => ['integer', 'min:1'],
            'per_page' => ['integer', 'between:1,100'],
            'portal_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:255'],
        ];
    }
}
