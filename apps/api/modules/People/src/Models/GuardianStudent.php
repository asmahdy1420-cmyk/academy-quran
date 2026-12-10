<?php

namespace Modules\People\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\SharedKernel\Tenancy\BelongsToTenant;

/** A guardian following a student (a parent, or whoever pays and hears). */
final class GuardianStudent extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    public $incrementing = false;

    protected $table = 'guardian_student';

    protected $primaryKey = null;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean', 'receives_reports' => 'boolean'];
    }
}
