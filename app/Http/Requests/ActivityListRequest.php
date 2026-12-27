<?php

namespace App\Http\Requests;

use App\Services\ActivityService;
use Illuminate\Validation\Rule;

class ActivityListRequest extends ListRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'branch_id' => ['nullable', 'integer'],
            'module' => ['nullable', Rule::in(array_keys(ActivityService::RECORDS))],
            'event' => ['nullable', Rule::in(['created', 'updated', 'deleted'])],
        ];
    }
}
