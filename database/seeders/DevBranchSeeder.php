<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

/**
 * Two branches for local development only. Change them here to start with others.
 */
class DevBranchSeeder extends Seeder
{
    public const BRANCHES = [
        ['code' => 'LHR', 'name' => 'Lahore Campus', 'city' => 'Lahore'],
        ['code' => 'MUX', 'name' => 'Multan Campus', 'city' => 'Multan'],
    ];

    public function run(): void
    {
        foreach (self::BRANCHES as $branch) {
            Branch::firstOrCreate(['code' => $branch['code']], $branch);
        }
    }
}
