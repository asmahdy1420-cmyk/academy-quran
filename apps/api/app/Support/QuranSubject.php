<?php

namespace App\Support;

use Modules\Catalog\Actions\SaveSubject;
use Modules\Catalog\Contracts\CatalogApi;

/** The academy's subject of the Quran (memorisation), made the first time a course needs it. */
final class QuranSubject
{
    public static function id(): string
    {
        $ids = app(CatalogApi::class)->subjectsOfKind('quran');

        return $ids[0] ?? app(SaveSubject::class)->handle(null, 'تحفيظ القرآن', 'Quran memorisation', [], [], 'quran', 'hifz')->id;
    }
}
