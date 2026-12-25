<?php

namespace App\Http\Controllers\Dsar;

use App\Http\Controllers\DirectionArchiveController;

class ArchiveController extends DirectionArchiveController
{
    protected function getDirection(): string
    {
        return 'DSAR';
    }
}
