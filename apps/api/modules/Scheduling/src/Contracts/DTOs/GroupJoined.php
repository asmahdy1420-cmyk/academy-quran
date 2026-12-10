<?php

namespace Modules\Scheduling\Contracts\DTOs;

/** A seat taken: the student's own course in the group and the group lessons they are seated in. */
final readonly class GroupJoined
{
    public function __construct(
        public string $enrollmentId,
        public string $memberId,
        public int $seat,
        public int $capacity,
        public int $lessons,
    ) {}
}
