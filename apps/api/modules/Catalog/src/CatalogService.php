<?php

namespace Modules\Catalog;

use Modules\Catalog\Contracts\CatalogApi;
use Modules\Catalog\Models\Subject;

final class CatalogService implements CatalogApi
{
    public function createSubject(string $nameAr, string $nameEn): string
    {
        return Subject::query()->create(['name_ar' => $nameAr, 'name_en' => $nameEn])->id;
    }

    public function subjectNames(): array
    {
        $column = app()->getLocale() === 'ar' ? 'name_ar' : 'name_en';

        return Subject::query()->orderBy($column)->pluck($column, 'id')->all();
    }

    public function subjectKind(string $subjectId): ?array
    {
        $subject = Subject::query()->find($subjectId, ['id', 'kind', 'quran_track']);

        return $subject === null ? null : ['kind' => $subject->kind, 'quran_track' => $subject->quran_track];
    }

    public function subjectsOfKind(string $kind): array
    {
        return Subject::query()->where('kind', $kind)->pluck('id')->all();
    }
}
