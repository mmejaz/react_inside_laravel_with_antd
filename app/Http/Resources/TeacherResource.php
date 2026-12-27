<?php

namespace App\Http\Resources;

use App\Models\Teacher;
use Illuminate\Http\Request;

/**
 * @mixin Teacher
 */
class TeacherResource extends PersonResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'employee_no' => $this->employee_no,
            'joining_date' => $this->joining_date->format('Y-m-d'),
            'designation' => $this->designation,
            'qualification' => $this->qualification,
            'specialization' => $this->specialization,
        ];
    }
}
