<?php

namespace Modules\Curriculum\Actions;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Curriculum\Models\CurriculumVersion;
use Modules\Curriculum\Models\Node;

/** Adds or changes a level, unit or lesson in a version that is not retired. */
final class SaveNode
{
    /** @param array<string, mixed> $data */
    public function handle(CurriculumVersion $version, ?Node $node, array $data): Node
    {
        if ($version->status === 'retired') {
            throw ValidationException::withMessages(['node' => __('curriculum::curriculum.errors.retired')]);
        }

        return DB::transaction(function () use ($version, $node, $data) {
            if ($node === null) {
                $kind = $data['kind'] ?? 'lesson';
                $parent = isset($data['parent_id']) ? Node::query()->where('version_id', $version->id)->find($data['parent_id']) : null;
                if (! in_array($kind, Node::KINDS, true) || ! in_array($parent?->kind, Node::PARENTS[$kind], true)) {
                    throw ValidationException::withMessages(['node' => __('curriculum::curriculum.errors.place')]);
                }
                $node = new Node([
                    'version_id' => $version->id, 'parent_id' => $parent?->id, 'kind' => $kind,
                    'ordinal' => (int) Node::query()->where('version_id', $version->id)->where('parent_id', $parent?->id)->max('ordinal') + 1,
                ]);
            }
            $node->fill([
                'title_ar' => trim((string) $data['title_ar']),
                'title_en' => trim((string) ($data['title_en'] ?? $data['title_ar'])),
                'objectives' => ($data['objectives'] ?? null) ?: null,
                'weight' => max(1, min(100, (int) ($data['weight'] ?? $node->weight ?? 1))),
                'est_sessions' => max(1, min(50, (int) ($data['est_sessions'] ?? $node->est_sessions ?? 1))),
                'mastery_rule' => in_array($data['mastery_rule'] ?? null, Node::MASTERY_RULES, true) ? $data['mastery_rule'] : ($node->mastery_rule ?? 'mastered_once'),
            ])->save();

            return $node;
        });
    }
}
