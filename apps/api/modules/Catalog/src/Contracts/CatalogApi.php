<?php

namespace Modules\Catalog\Contracts;

/** The academy's subjects (lite: the platform's CatalogApi, only what this app uses). */
interface CatalogApi
{
    public function createSubject(string $nameAr, string $nameEn): string;

    /** @return array<string, string> id => name in the current locale */
    public function subjectNames(): array;

    /** @return ?array{kind: string, quran_track: ?string} */
    public function subjectKind(string $subjectId): ?array;

    /** @return list<string> */
    public function subjectsOfKind(string $kind): array;
}
