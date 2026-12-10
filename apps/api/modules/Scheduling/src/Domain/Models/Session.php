<?php

namespace Modules\Scheduling\Domain\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Modules\Scheduling\Domain\Enums\SessionStatus;
use Modules\Scheduling\Domain\Enums\SessionType;
use Modules\SharedKernel\Tenancy\BelongsToTenant;

/**
 * A lesson on the calendar.
 *
 * @property string $id
 * @property string $academy_id
 * @property SessionType $type
 * @property SessionStatus $status
 * @property string $teacher_id
 * @property string $subject_id
 * @property ?string $enrollment_id
 * @property ?string $group_id
 * @property CarbonImmutable $starts_at
 * @property CarbonImmutable $ends_at
 */
final class Session extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $table = 'sessions';

    protected $guarded = [];

    protected $attributes = ['status' => 'scheduled', 'type' => 'regular', 'anchor_tz' => 'UTC'];

    protected function casts(): array
    {
        return [
            'type' => SessionType::class,
            'status' => SessionStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'decision' => 'array',
        ];
    }
}
