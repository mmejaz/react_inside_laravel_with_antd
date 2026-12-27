<?php

namespace App\Http\Requests;

use App\Models\Teacher;
use Illuminate\Validation\Rule;

class TeacherListRequest extends ListRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'branch_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(array_keys(Teacher::STATUSES))],
        ];
    }
}
