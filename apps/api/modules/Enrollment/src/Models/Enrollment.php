<?php

namespace Modules\Enrollment\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Modules\Enrollment\Contracts\DTOs\EnrollmentData;
use Modules\Enrollment\Contracts\EnrollmentStatus;
use Modules\SharedKernel\Tenancy\BelongsToTenant;

/**
 * @property string $id
 * @property string $student_id
 * @property string $subject_id
 * @property string $teacher_id
 * @property EnrollmentStatus $status
 * @property CarbonImmutable $start_date
 */
final class Enrollment extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => EnrollmentStatus::class,
            'start_date' => 'immutable_date', 'paused_from' => 'immutable_date', 'paused_until' => 'immutable_date', 'ends_on' => 'immutable_date',
            'ended_at' => 'immutable_datetime',
        ];
    }

    public function toData(): EnrollmentData
    {
        return new EnrollmentData(
            id: $this->id, studentId: $this->student_id, subjectId: $this->subject_id, teacherId: $this->teacher_id,
            status: $this->status, startDate: $this->start_date, creditAccountId: null,
            programId: $this->program_id, curriculumVersionId: $this->curriculum_version_id,
            pausedFrom: $this->paused_from, pausedUntil: $this->paused_until, endsOn: $this->ends_on,
        );
    }
}
