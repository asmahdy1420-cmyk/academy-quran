<?php

namespace Modules\Scheduling\Domain\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Modules\SharedKernel\Tenancy\BelongsToTenant;

/**
 * A halaqa: a teacher's group of students of one subject, meeting at fixed times.
 *
 * @property string $id
 * @property string $teacher_id
 * @property string $subject_id
 * @property ?string $name
 * @property int $capacity
 * @property int $session_minutes
 * @property string $status
 */
final class LessonGroup extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $guarded = [];

    protected $attributes = ['status' => 'running'];

    protected function casts(): array
    {
        return ['times' => 'array', 'started_on' => 'immutable_date', 'ended_on' => 'immutable_date'];
    }
}
