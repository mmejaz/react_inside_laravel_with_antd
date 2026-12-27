<?php

namespace App\Http\Resources;

use App\Models\Student;
use Illuminate\Http\Request;

/**
 * @mixin Student
 */
class StudentResource extends PersonResource
{
    public function toArray(Request $request): array
    {
        return parent::toArray($request) + [
            'admission_no' => $this->admission_no,
            'admission_date' => $this->admission_date->format('Y-m-d'),
            'previous_school' => $this->previous_school,
            'guardian_name' => $this->guardian_name,
            'guardian_relation' => $this->guardian_relation,
            'guardian_phone' => $this->guardian_phone,
        ];
    }
}
