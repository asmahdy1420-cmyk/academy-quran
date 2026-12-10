<?php

namespace Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Modules\SharedKernel\Tenancy\BelongsToTenant;

/**
 * What an academy teaches; a Quran subject has a track (hifz, tilawa, talqin, noorani).
 *
 * @property string $id
 * @property string $name_ar
 * @property string $name_en
 * @property string $kind
 * @property ?string $quran_track
 */
final class Subject extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $guarded = [];

    protected $attributes = ['kind' => 'general'];

    public function name(?string $locale = null): string
    {
        return ($locale ?? app()->getLocale()) === 'ar' ? $this->name_ar : $this->name_en;
    }
}
