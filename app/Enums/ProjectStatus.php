<?php

namespace App\Enums;

enum ProjectStatus: string
{
    case Live = 'live';
    case InProgress = 'in_progress';
    case Archived = 'archived';
}
