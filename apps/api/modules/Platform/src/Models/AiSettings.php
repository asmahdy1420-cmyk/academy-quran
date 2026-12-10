<?php

namespace Modules\Platform\Models;

use Illuminate\Database\Eloquent\Model;
use Modules\SharedKernel\Ai\AiFeature;
use Modules\SharedKernel\Ai\Capabilities;
use Modules\SharedKernel\Ai\Capability;
use Modules\SharedKernel\Tenancy\BelongsToTenant;

/** Which AI helpers the academy turned on (one row per academy; none yet: all off). */
final class AiSettings extends Model
{
    use BelongsToTenant;

    public $incrementing = false;

    protected $table = 'ai_settings';

    protected $primaryKey = 'academy_id';

    protected $keyType = 'string';

    protected $guarded = [];

    protected $attributes = ['recitation_check' => false, 'disabled' => '[]'];

    protected function casts(): array
    {
        return ['recitation_check' => 'boolean', 'disabled' => 'array'];
    }

    public static function current(): self
    {
        return self::query()->first() ?? new self;
    }

    public function isOn(AiFeature|string|Capability $capability): bool
    {
        $key = $capability instanceof Capability ? $capability->key : Capabilities::key($capability);
        if ($key === AiFeature::RecitationCheck->value) {
            return (bool) $this->recitation_check;
        }

        return AiFeature::tryFrom($key) === null && ! in_array($key, (array) $this->disabled, true);
    }

    public function setOn(Capability $capability, bool $on): void
    {
        if ($capability->key === AiFeature::RecitationCheck->value) {
            $this->recitation_check = $on;

            return;
        }
        $off = array_values(array_diff((array) $this->disabled, [$capability->key]));
        $this->disabled = $on ? $off : [...$off, $capability->key];
    }
}
