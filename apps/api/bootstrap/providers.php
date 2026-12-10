<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AcademyPanelProvider;
use App\Providers\Filament\FamilyPanelProvider;
use App\Providers\Filament\TeacherPanelProvider;
use Modules\Catalog\Providers\CatalogServiceProvider;
use Modules\Classroom\Providers\ClassroomServiceProvider;
use Modules\Communication\Providers\CommunicationServiceProvider;
use Modules\Curriculum\Providers\CurriculumServiceProvider;
use Modules\Enrollment\Providers\EnrollmentServiceProvider;
use Modules\Identity\Providers\IdentityServiceProvider;
use Modules\Learning\Providers\LearningServiceProvider;
use Modules\People\Providers\PeopleServiceProvider;
use Modules\Platform\Providers\PlatformServiceProvider;
use Modules\Quran\Providers\QuranServiceProvider;
use Modules\Scheduling\Providers\SchedulingServiceProvider;
use Modules\SharedKernel\Providers\SharedKernelServiceProvider;

// Module providers, in dependency order. Every module but Quran and SharedKernel is a lite
// stand-in for the platform module of the same name (docs/ARCHITECTURE.md).
return [
    SharedKernelServiceProvider::class,
    PlatformServiceProvider::class,
    IdentityServiceProvider::class,
    CommunicationServiceProvider::class,
    CatalogServiceProvider::class,
    PeopleServiceProvider::class,
    CurriculumServiceProvider::class,
    EnrollmentServiceProvider::class,
    SchedulingServiceProvider::class,
    LearningServiceProvider::class,
    ClassroomServiceProvider::class,
    QuranServiceProvider::class,
    AppServiceProvider::class,
    AcademyPanelProvider::class,
    TeacherPanelProvider::class,
    FamilyPanelProvider::class,
];
