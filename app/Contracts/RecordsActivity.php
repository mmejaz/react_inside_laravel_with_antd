<?php

namespace App\Contracts;

/** A record whose changes are kept, see ActivityService. */
interface RecordsActivity
{
    /**
     * What the history shows, in readable words: ["name" => "HRM", "status" => "Active", ...].
     * The name is always there.
     * Never a password or key.
     *
     * @return array<string, string|array<int, string>|null>
     */
    public function activityValues(): array;

    /**
     * The portals the record belongs to. Super Admin's is Portal::EVERY.
     *
     * @return array<int, array{id: int|null, name: string}>
     */
    public function activityPortals(): array;

    /**
     * The branches the record belongs to: only their people see its history on
     * the Activity Logs page. Empty for what every branch shares.
     *
     * @return array<int, array{id: int, name: string}>
     */
    public function activityBranches(): array;
}
