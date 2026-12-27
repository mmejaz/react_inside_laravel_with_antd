<?php

namespace App\Models;

use App\Contracts\RecordsActivity;
use App\Models\Concerns\IsPerson;
use Illuminate\Database\Eloquent\Model;

/**
 * A user who teaches at a branch.
 */
class Teacher extends Model implements RecordsActivity
{
    use IsPerson;

    public const ROLE = 'Teacher';

    public const NUMBER = 'employee_no';

    public const STATUSES = ['active' => 'Active', 'on_leave' => 'On leave', 'left' => 'Left'];

    protected $fillable = [
        'branch_id',
        'employee_no',
        'joining_date',
        'status',
        'designation',
        'qualification',
        'specialization',
    ];

    protected $casts = ['joining_date' => 'date:Y-m-d'];

    public function activityValues(): array
    {
        return [
            'name' => $this->name,
            'employee_no' => $this->employee_no,
            'joining_date' => $this->joining_date->format('Y-m-d'),
            'branch' => $this->branch->name,
            'status' => self::STATUSES[$this->status],
            'designation' => $this->designation,
            'qualification' => $this->qualification,
            'specialization' => $this->specialization,
        ];
    }
}
