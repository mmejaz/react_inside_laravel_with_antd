<?php

namespace App\Http\Requests;

class ModuleListRequest extends ListRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'is_hidden' => ['nullable', 'boolean'],
        ];
    }
}
