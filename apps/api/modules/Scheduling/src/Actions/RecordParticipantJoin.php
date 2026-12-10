<?php

namespace Modules\Scheduling\Actions;

use Carbon\CarbonImmutable;
use Modules\Scheduling\Contracts\AttendanceApi;
use Modules\Scheduling\Domain\Models\Session;

/** Someone seated in a lesson came in (through the class page): their first join, and the lesson in progress. */
final class RecordParticipantJoin
{
    public function __construct(private readonly AttendanceApi $attendance) {}

    public function handle(Session $session, string $userId, ?CarbonImmutable $at = null): void
    {
        $this->attendance->participantJoined($session->id, $userId, $at ?? CarbonImmutable::now());
    }
}
