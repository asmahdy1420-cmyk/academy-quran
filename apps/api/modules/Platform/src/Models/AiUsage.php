<?php

namespace Modules\Platform\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Modules\SharedKernel\Tenancy\BelongsToTenant;
use Modules\SharedKernel\Tenancy\TenantContext;

/** One use of an AI helper (for the academy's daily ceiling). */
final class AiUsage extends Model
{
    use BelongsToTenant;
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'ai_usage';

    protected $guarded = [];

    public static function note(string $feature, string $provider, string $model, array $counts, string $outcome): void
    {
        if (app(TenantContext::class)->id() === null) {
            return;
        }
        self::query()->create(['feature' => $feature, 'provider' => $provider, 'model' => $model,
            'audio_seconds' => (int) ($counts['audio_seconds'] ?? 0), 'outcome' => $outcome]);
    }

    public static function today(): int
    {
        return self::query()->where('created_at', '>=', CarbonImmutable::now()->subDay())->count();
    }
}
