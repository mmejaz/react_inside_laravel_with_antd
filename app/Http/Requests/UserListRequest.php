<?php

namespace App\Http\Requests;

class UserListRequest extends ListRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'branch_id' => ['nullable', 'integer'],
        ];
    }
}
