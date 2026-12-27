<?php

namespace App\Http\Requests;

class BranchListRequest extends ListRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
