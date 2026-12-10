<?php

namespace Modules\Learning\Materials;

use Modules\Learning\Contracts\DTOs\MaterialLine;

/**
 * A lesson's materials (lite: lessons carry none yet, so every lesson has an
 * empty list; the platform signs files and links here).
 */
final class MaterialLinks
{
    /**
     * @param  list<string>  $lessonIds
     * @return array<string, list<MaterialLine>> by lesson
     */
    public function forLessons(array $lessonIds, bool $teachers): array
    {
        return [];
    }
}
