<?php

namespace App\Http\Controllers\Sg;

use App\Http\Controllers\DirectionArchiveController;

class ArchiveController extends DirectionArchiveController
{
    protected function getDirection(): string
    {
        return 'SG';
    }
}
