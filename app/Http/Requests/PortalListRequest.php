<?php

namespace App\Http\Requests;

use App\Models\Portal;
use Illuminate\Validation\Rule;

class PortalListRequest extends ListRequest
{
    public function rules(): array
    {
        return parent::rules() + [
            'is_down' => ['nullable', 'boolean'],
            'status' => ['nullable', Rule::in([Portal::ACTIVE, Portal::INACTIVE])],
        ];
    }
}
