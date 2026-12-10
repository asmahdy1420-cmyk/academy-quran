<?php

namespace Modules\Curriculum;

use Modules\Curriculum\Contracts\CurriculumApi;
use Modules\Curriculum\Contracts\DTOs\CurriculumTree;
use Modules\Curriculum\Models\CurriculumVersion;
use Modules\Curriculum\Models\Node;
use Modules\Curriculum\Models\Program;

final class CurriculumService implements CurriculumApi
{
    public function programsFor(string $subjectId): array
    {
        $column = app()->getLocale() === 'ar' ? 'name_ar' : 'name_en';

        return Program::query()->where('subject_id', $subjectId)->where('status', 'active')->orderBy($column)->pluck($column, 'id')->all();
    }

    public function publishedVersion(string $programId): ?string
    {
        return CurriculumVersion::query()->where('program_id', $programId)->where('status', 'published')->value('id');
    }

    public function tree(string $versionId): CurriculumTree
    {
        return new CurriculumTree($versionId, Node::query()->where('version_id', $versionId)->get()->map(fn (Node $n) => $n->toData())->all());
    }

    public function lessons(string $versionId): array
    {
        $nodes = Node::query()->where('version_id', $versionId)->orderBy('ordinal')->get()->groupBy(fn (Node $n) => (string) $n->parent_id);
        $lessons = [];
        $walk = function (string $parent, array $path) use (&$walk, &$lessons, $nodes): void {
            foreach ($nodes->get($parent, collect()) as $node) {
                if ($node->kind === 'lesson') {
                    $lessons[] = ['id' => $node->id, 'title' => $node->title(), 'path' => implode(' › ', $path),
                        'objectives' => $node->objectives, 'mastery_rule' => $node->mastery_rule];
                } else {
                    $walk($node->id, [...$path, $node->title()]);
                }
            }
        };
        $walk('', []);

        return $lessons;
    }
}
