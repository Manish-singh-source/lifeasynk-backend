<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

class Goal extends Record
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['target' => 'float', 'current' => 'float'];
    }
}
