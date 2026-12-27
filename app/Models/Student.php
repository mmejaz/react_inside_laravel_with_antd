<?php

namespace App\Models;

use App\Contracts\RecordsActivity;
use App\Models\Concerns\IsPerson;
use Illuminate\Database\Eloquent\Model;

/**
 * A user who studies at a branch.
 */
class Student extends Model implements RecordsActivity
{
    use IsPerson;

    public const ROLE = 'Student';

    public const NUMBER = 'admission_no';

    public const STATUSES = ['active' => 'Active', 'suspended' => 'Suspended', 'graduated' => 'Graduated', 'left' => 'Left'];

    protected $fillable = [
        'branch_id',
        'admission_no',
        'admission_date',
        'status',
        'previous_school',
        'guardian_name',
        'guardian_relation',
        'guardian_phone',
    ];

    protected $casts = ['admission_date' => 'date:Y-m-d'];

    public function activityValues(): array
    {
        return [
            'name' => $this->name,
            'admission_no' => $this->admission_no,
            'admission_date' => $this->admission_date->format('Y-m-d'),
            'branch' => $this->branch->name,
            'status' => self::STATUSES[$this->status],
            'previous_school' => $this->previous_school,
            'guardian_name' => $this->guardian_name,
            'guardian_relation' => $this->guardian_relation,
            'guardian_phone' => $this->guardian_phone,
        ];
    }
}
