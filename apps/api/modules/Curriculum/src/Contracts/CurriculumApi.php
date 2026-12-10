<?php

namespace Modules\Curriculum\Contracts;

/** Programs and their lessons (lite: the platform's CurriculumApi, only what this app uses). */
interface CurriculumApi
{
    /** @return array<string, string> program id => name, the active programs of a subject */
    public function programsFor(string $subjectId): array;

    /** The published version of a program, if any. */
    public function publishedVersion(string $programId): ?string;

    /** A version as a tree, in teaching order. */
    public function tree(string $versionId): \Modules\Curriculum\Contracts\DTOs\CurriculumTree;

    /**
     * The lessons of a version in teaching order (depth first).
     *
     * @return list<array{id: string, title: string, path: string, objectives: ?string, mastery_rule: string}>
     */
    public function lessons(string $versionId): array;
}
