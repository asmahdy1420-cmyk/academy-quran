<?php

namespace Modules\Scheduling\Domain\Enums;

enum SessionType: string
{
    case Regular = 'regular';
    case Makeup = 'makeup';
    case Extra = 'extra';
    case Assessment = 'assessment';
}
