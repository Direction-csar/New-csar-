<?php

namespace App\Http\Controllers\Ct;

use App\Http\Controllers\DirectionArchiveController;

class ArchiveController extends DirectionArchiveController
{
    protected function getDirection(): string
    {
        return 'CT';
    }
}
