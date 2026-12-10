<?php

namespace Modules\Curriculum\Actions;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Curriculum\Models\CurriculumVersion;
use Modules\Curriculum\Models\Node;

/** A draft with at least one lesson becomes the program's version; the one before retires. */
final class PublishVersion
{
    public function handle(CurriculumVersion $version, ?string $actorId): CurriculumVersion
    {
        if ($version->status !== 'draft') {
            throw ValidationException::withMessages(['version' => __('curriculum::curriculum.errors.not_draft')]);
        }
        if (! Node::query()->where('version_id', $version->id)->where('kind', 'lesson')->exists()) {
            throw ValidationException::withMessages(['version' => __('curriculum::curriculum.errors.empty')]);
        }

        return DB::transaction(function () use ($version, $actorId) {
            CurriculumVersion::query()->where('program_id', $version->program_id)->where('status', 'published')->update(['status' => 'retired']);
            $version->fill(['status' => 'published', 'published_at' => CarbonImmutable::now(), 'published_by' => $actorId])->save();

            return $version;
        });
    }
}
